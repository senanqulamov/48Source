"""
Builds the semantic index of the handbook for Ask 48Source.

    php artisan assistant:export-handbook
    tools/ask_ml/.venv/Scripts/python tools/ask_ml/build_index.py

Reads storage/app/ask-ml/handbook.json and examples.jsonl and writes, in the same folder:
  entries.json     one row per searchable text: role, topic id, language, source (title / full / example), text number,
                   kind of piece and chapter (handbook > chapter > section > piece)
  texts.json       the unique texts
  dense.npy        BGE-M3 vectors of the texts (float16)
  tfidf.joblib     the fitted TF-IDF vectoriser and the matrix of the texts

Vectors of texts already in a previous index are reused, so a rebuild after a small handbook change takes seconds.
"""
import json
import os
import sys
import time

import joblib
import numpy as np

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import askml  # noqa: E402


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    hb = json.load(open(os.path.join(askml.STORE, "handbook.json"), encoding="utf-8"))
    texts, where, entries = [], {}, []

    def text_no(t):
        t = " ".join(t.split())[:600]
        if t not in where:
            where[t] = len(texts)
            texts.append(t)
        return where[t]

    for role, langs in hb.items():
        for lang, docs in langs.items():
            for tid, d in docs.items():
                title = d["title"].strip()
                if not title:
                    continue
                meta = {"kind": d["kind"], "chapter": d.get("chapter", "")}
                entries.append({"role": role, "id": tid, "lang": lang, "src": "title", "t": text_no(title), **meta})
                full = title + ". " + (d["show"] + ". " if d["show"] != title else "") + d["body"]
                entries.append({"role": role, "id": tid, "lang": lang, "src": "full", "t": text_no(full), **meta})
    ex = os.path.join(askml.STORE, "examples.jsonl")
    n_ex = 0
    if os.path.exists(ex):
        for line in open(ex, encoding="utf-8"):
            if line.strip():
                r = json.loads(line)
                kind = hb.get(r["role"], {}).get("en", {}).get(r["id"], {}).get("kind")
                if kind:
                    entries.append({"role": r["role"], "id": r["id"], "lang": r["lang"], "src": "example", "t": text_no(r["text"]), "kind": kind, "group": r.get("group", "")})
                    n_ex += 1

    # Reuse the vectors of texts that were already encoded.
    old = {}
    # Vectors are kept only for the same model and precision; another one encodes everything again, once.
    meta_path = os.path.join(askml.STORE, "index-meta.json")
    meta = {"model": askml.MODEL_NAME, "quant": askml.QUANT}
    same = os.path.exists(meta_path) and json.load(open(meta_path, encoding="utf-8")) == meta
    if same and os.path.exists(os.path.join(askml.STORE, "dense.npy")) and os.path.exists(os.path.join(askml.STORE, "texts.json")):
        old_texts = json.load(open(os.path.join(askml.STORE, "texts.json"), encoding="utf-8"))
        old_vec = np.load(os.path.join(askml.STORE, "dense.npy"))
        if len(old_texts) == len(old_vec):
            old = {t: old_vec[i] for i, t in enumerate(old_texts)}
    todo = [i for i, t in enumerate(texts) if t not in old]
    print(f"{len(entries)} entries ({n_ex} examples), {len(texts)} texts, {len(todo)} to encode")
    dense = np.zeros((len(texts), 1024), dtype=np.float32)
    for i, t in enumerate(texts):
        if t in old:
            dense[i] = old[t]
    t0 = time.time()
    for s in range(0, len(todo), 256):
        part = todo[s:s + 256]
        dense[part] = askml.embed([texts[i] for i in part])
        print(f"  encoded {min(s + 256, len(todo))}/{len(todo)}  {time.time() - t0:.0f}s", flush=True)

    vec = askml.tfidf()
    matrix = vec.fit_transform(texts)
    json.dump(entries, open(os.path.join(askml.STORE, "entries.json"), "w", encoding="utf-8"), ensure_ascii=False)
    json.dump(texts, open(os.path.join(askml.STORE, "texts.json"), "w", encoding="utf-8"), ensure_ascii=False)
    np.save(os.path.join(askml.STORE, "dense.npy"), dense.astype(np.float16))
    joblib.dump({"vectorizer": vec, "matrix": matrix}, os.path.join(askml.STORE, "tfidf.joblib"))
    json.dump(meta, open(meta_path, "w", encoding="utf-8"))
    print("written to", askml.STORE)


if __name__ == "__main__":
    main()
