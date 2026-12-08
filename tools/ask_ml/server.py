"""
The semantic service of Ask 48Source: hybrid search of the handbook and the choice of a fitting saying.

    tools/ask_ml/.venv/Scripts/python -m uvicorn server:app --app-dir tools/ask_ml --host 127.0.0.1 --port 8765

Listens on this computer only. Laravel asks it only when its own search is unsure (App\\Services\\AskSemantic), with
a short timeout; when it is not running, Ask works exactly as before.

POST /search  {role, lang, q, k}            the topics nearest to a question: BGE-M3 cosine, TF-IDF cosine, fused by RRF;
                                            with ensemble.joblib, also "ensemble": the topics ranked by P(right) from the
                                            ensemble of classifiers (tools/ask_ml/ensemble.py), apart from the hits
POST /route   {q, lang}                     which way to answer (talk, waiting, data, handbook, oos, clarify), from train_router.py
POST /saying  {text, lang, hour, mood, ...} one saying of resources/assistant/sayings.json that fits the moment
GET  /health
"""
import json
import os
import random
import sys
import time

import joblib
import numpy as np
from fastapi import FastAPI
from pydantic import BaseModel

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import askml  # noqa: E402

app = FastAPI(title="Ask 48Source semantic service", docs_url=None, redoc_url=None)
S = {}
RRF_K = 60


def load():
    entries = json.load(open(os.path.join(askml.STORE, "entries.json"), encoding="utf-8"))
    dense = np.load(os.path.join(askml.STORE, "dense.npy")).astype(np.float32)
    tf = joblib.load(os.path.join(askml.STORE, "tfidf.joblib"))
    texts = json.load(open(os.path.join(askml.STORE, "texts.json"), encoding="utf-8"))
    by_role, titles = {}, {}
    for n, e in enumerate(entries):
        by_role.setdefault(e["role"], []).append(n)
        if e["src"] == "title":
            titles[(e["role"], e["id"], e["lang"])] = texts[e["t"]]
    S.update(titles=titles, entries=entries, dense=dense, vec=tf["vectorizer"], tfm=tf["matrix"], by_role={r: np.array(v) for r, v in by_role.items()})
    # The 8-bit model's cosines on the full model's scale (match_scale.py), so Ask's limits mean the same with either.
    scale = os.path.join(askml.STORE, "scale.json")
    S["scale"] = None
    if askml.QUANT == "int8" and os.path.exists(scale):
        k = json.load(open(scale, encoding="utf-8"))
        if k.get("model") == askml.MODEL_NAME:
            S["scale"] = (np.array(k["from"]), np.array(k["to"]))
    load_sayings()
    askml.embed(["warm up"])


def load_sayings():
    path = os.path.join(askml.ROOT, "resources", "assistant", "sayings.json")
    if not os.path.exists(path):
        S["sayings"] = []
        return
    items = json.load(open(path, encoding="utf-8"))["items"]
    texts = [i["text"] + " " + i.get("meaning", {}).get("en", "") for i in items]
    vec = askml.tfidf()
    S.update(sayings=items, say_dense=askml.embed(texts), say_vec=vec, say_tfm=vec.fit_transform(texts), say_stamp=os.path.getmtime(path))


@app.on_event("startup")
def startup():
    load()
    path = os.path.join(askml.STORE, "router.joblib")
    S["router"] = joblib.load(path) if os.path.exists(path) else None
    load_ensemble()


def load_ensemble():
    """The ensemble of question classifiers (ensemble.py), unless ASK_ML_ENSEMBLE=false or not built."""
    S["ens"] = None
    path = os.path.join(askml.STORE, "ensemble.joblib")
    if os.environ.get("ASK_ML_ENSEMBLE", "true").lower() in ("false", "0", "off") or not os.path.exists(path):
        return
    import __main__
    import ensemble
    # Classes pickled by "python ensemble.py" are named __main__.X: point them at the module.
    for name in ("Base", "Combiner", "Handbook"):
        setattr(__main__, name, getattr(ensemble, name))
    e = joblib.load(path)
    e["kinds"] = [e["kind"][k] for k in e["keys"]]
    e["mod"] = ensemble
    S["ens"] = e


def ens_rank(role, lang, q, qv):
    """P(right) of the ensemble's candidate topics, by the role's own topic ids, and P of each chapter."""
    e = S["ens"]
    mod = e["mod"]
    sc, _ = e["base"].scores(q, qv, role, lang)
    c = mod.candidates(sc)
    p = e["comb"].predict(mod.features(sc, c, e["kinds"], lang, len(q.split())))
    out, chap = {}, {}
    for i, pi in zip(c, p):
        key = e["keys"][i]
        tid = e["tid_of"].get((role, key))
        if tid:
            out[tid] = (float(pi), e["chapter"][key])
            chap[e["chapter"][key]] = chap.get(e["chapter"][key], 0.0) + float(pi)
    return out, chap


def rescale(x):
    """Cosines of the 8-bit model mapped onto the full model's scale; outside the knots shifted by the end offsets,
    so the order of every score is kept."""
    lo, hi = S["scale"]
    y = np.interp(x, lo, hi)
    y = np.where(x < lo[0], x + (hi[0] - lo[0]), y)
    return np.where(x > lo[-1], x + (hi[-1] - lo[-1]), y)


_vectors = {}


def vector(q):
    """The embedding of a question, kept for the last 256 questions: /route and /search often get the same one."""
    v = _vectors.get(q)
    if v is None:
        v = askml.embed([q])[0]
        if len(_vectors) >= 256:
            _vectors.pop(next(iter(_vectors)))
        _vectors[q] = v
    return v


class SearchIn(BaseModel):
    role: str
    lang: str = "en"
    q: str
    k: int = 5
    # Calibration runs only: leave out the training examples of this group, so a question is not found by itself.
    exclude_group: str = ""


@app.post("/search")
def search(body: SearchIn):
    t0 = time.time()
    rows = S["by_role"].get(body.role)
    if rows is None or not body.q.strip():
        return {"hits": [], "ms": 0}
    entries = S["entries"]
    qv = vector(body.q)
    texts = np.array([entries[i]["t"] for i in rows])
    dense = S["dense"][texts] @ qv
    if S.get("scale"):
        dense = rescale(dense)
    tfidf = (S["tfm"][texts] @ S["vec"].transform([body.q]).T).toarray().ravel()
    # One score per topic: its best text (title, full text or a training question), in any language.
    best = {}
    for n, i in enumerate(rows):
        e = entries[i]
        if body.exclude_group and e.get("group") == body.exclude_group:
            continue
        b = best.setdefault(e["id"], {"id": e["id"], "kind": e["kind"], "chapter": e.get("chapter", ""), "dense": -1.0, "tfidf": 0.0, "via": ""})
        same = 0.02 if e["lang"] == body.lang else 0.0  # the language of the question wins a near tie
        if dense[n] + same > b["dense"]:
            b["dense"], b["via"] = float(dense[n]) + same, e["src"] + ":" + e["lang"]
        b["tfidf"] = max(b["tfidf"], float(tfidf[n]))
    hits = list(best.values())
    for key in ("dense", "tfidf"):
        for rank, h in enumerate(sorted(hits, key=lambda h: -h[key]), 1):
            h[key + "_rank"] = rank
    for h in hits:
        h["rrf"] = 1 / (RRF_K + h["dense_rank"]) + 1 / (RRF_K + h["tfidf_rank"])
    hits.sort(key=lambda h: -h["rrf"])
    for h in hits:
        h["dense"], h["tfidf"], h["rrf"] = round(h["dense"], 4), round(h["tfidf"], 4), round(h["rrf"] * 1000, 3)
        # The title in the language asked, so the caller can check that the topic is the same in that person's handbook.
        h["title"] = S["titles"].get((body.role, h["id"], body.lang), "")
    res = {"hits": hits[: max(1, min(body.k, 20))], "ms": 0}
    if S.get("ens"):
        # The ensemble's own ranking, apart from the hits: the hits (and the confidence calibrated on them) stay as they were.
        ens, chap = ens_rank(body.role, body.lang, body.q, qv)
        top = max(chap.items(), key=lambda x: x[1]) if chap else ("", 0.0)
        ranked = sorted(ens.items(), key=lambda x: -x[1][0])[:6]
        res["ensemble"] = {"limit": S["ens"]["limits"].get(body.lang, 0.5), "chapter": top[0], "chapter_p": round(min(1.0, top[1]), 4), "variant": S["ens"]["variant"],
                           "hits": [{"id": tid, "p": round(pc[0], 4), "chapter": pc[1], "title": S["titles"].get((body.role, tid, body.lang), "")} for tid, pc in ranked]}
    res["ms"] = round((time.time() - t0) * 1000)
    return res


class SayingIn(BaseModel):
    text: str = ""
    lang: str = "az"
    hour: int = 12
    mood: str = ""            # frustrated, thankful, hurried, returning, leaving, formal, informal
    occasion: str = ""        # greet, return, bye, wait, thanks
    exclude: list[str] = []   # ids shown to this person lately
    k: int = 6
    seed: int | None = None


def part_of_day(hour):
    return "morning" if 5 <= hour < 12 else "day" if hour < 17 else "evening" if hour < 22 else "night"


class RouteIn(BaseModel):
    q: str
    lang: str = "en"


@app.post("/route")
def route(body: RouteIn):
    """Which way to answer: talk, waiting, data, handbook, oos or clarify, with its probability and whether that
    probability passes the limit set for the language by cross-validation (train_router.py)."""
    t0 = time.time()
    r = S.get("router")
    if not r or not body.q.strip():
        return {"route": None, "p": 0.0, "sure": False, "ms": 0}
    qv = vector(body.q)
    p = r["clf"].predict_proba(qv.reshape(1, -1))[0]
    i = int(p.argmax())
    name = str(r["clf"].classes_[i])
    limit = r.get("limits", {}).get(body.lang, {}).get(name, 1.01)
    probs = {str(c): round(float(x), 4) for c, x in zip(r["clf"].classes_, p)}
    return {"route": name, "p": round(float(p[i]), 4), "sure": bool(p[i] >= limit), "limit": limit, "probs": probs, "ms": round((time.time() - t0) * 1000)}


@app.post("/saying")
def saying(body: SayingIn):
    path = os.path.join(askml.ROOT, "resources", "assistant", "sayings.json")
    if os.path.exists(path) and os.path.getmtime(path) != S.get("say_stamp"):
        load_sayings()
    items = S.get("sayings") or []
    if not items:
        return {"item": None}
    tod = part_of_day(body.hour)
    if body.text.strip():
        dense = S["say_dense"] @ askml.embed([body.text])[0]
        tfidf = (S["say_tfm"] @ S["say_vec"].transform([body.text]).T).toarray().ravel()
    else:
        dense = np.zeros(len(items))
        tfidf = np.zeros(len(items))
    scores = []
    for n, it in enumerate(items):
        if it["id"] in body.exclude:
            continue
        s = 0.55 * float(dense[n]) + 0.25 * float(tfidf[n])
        s += 0.25 if body.occasion and body.occasion in it.get("occasions", []) else 0.0
        s += 0.15 if body.mood and body.mood in it.get("moods", []) else 0.0
        times = it.get("time_of_day", ["any"])
        s += 0.12 if tod in times else (0.0 if "any" in times else -0.5)
        scores.append((s, it))
    scores.sort(key=lambda x: -x[0])
    top = scores[: max(1, body.k)]
    # A random one of the best few, the better ones more often, so the same moment does not always bring the same saying.
    rng = random.Random(body.seed)
    w = np.exp(np.array([s for s, _ in top]) * 8)
    pick = rng.choices(top, weights=w / w.sum())[0]
    return {"item": pick[1], "score": round(pick[0], 3), "candidates": [i["id"] for _, i in top], "part_of_day": tod}


@app.get("/health")
def health():
    return {"ok": True, "ensemble": bool(S.get("ens")), "roles": sorted(S.get("by_role", {})), "entries": len(S.get("entries", [])), "sayings": len(S.get("sayings") or []), "model": askml.MODEL_NAME,
            "quant": askml.QUANT, "scaled": bool(S.get("scale"))}
