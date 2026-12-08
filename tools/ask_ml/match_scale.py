"""
Puts the similarities of the 8-bit model on the scale of the full model.

The 8-bit BGE-M3 ranks as well as the full one (tools/ask_ml/bench_models.py), but its cosines are a little lower, most
at the top (a score of 0.92 or more: 4.1% of the training questions with the full model, 2.6% with the 8-bit one). The
limits in Ask (App\\Services\\AskService::ML: 0.6, 0.85, 0.92) were set on the full model, so they would become stricter.

This matches the two distributions by quantile: for the training examples (storage/app/ask-ml/examples.jsonl, the
training splits only), the 20 highest cosines of each against the handbook texts, with each model. The knots are written
to storage/app/ask-ml/scale.json; the service maps every cosine through them (numpy.interp), so a score means the same
with either model. Needs the vectors of both models from bench_models.py (storage/app/ask-ml/bench/).

    tools/ask_ml/.venv/Scripts/python tools/ask_ml/match_scale.py
"""
import json
import os
import sys

import numpy as np

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import askml  # noqa: E402


def main():
    entries = json.load(open(os.path.join(askml.STORE, "entries.json"), encoding="utf-8"))
    full = np.load(os.path.join(askml.STORE, "bench", "bge-m3.npy")).astype(np.float32)
    small = np.load(os.path.join(askml.STORE, "bench", "bge-m3-int8.npy")).astype(np.float32)
    texts = json.load(open(os.path.join(askml.STORE, "texts.json"), encoding="utf-8"))
    if not (len(full) == len(small) == len(texts)):
        sys.exit("the bench vectors are of another index: run bench_models.py bge-m3 bge-m3-int8 first")
    q = sorted({e["t"] for e in entries if e["src"] == "example"})
    d = sorted({e["t"] for e in entries if e["src"] != "example"})
    top = lambda v: np.sort(v[q] @ v[d].T, axis=1)[:, -20:].ravel()  # noqa: E731
    a, b = np.sort(top(full)), np.sort(top(small))
    probs = np.linspace(0, 1, 101)
    knots = {"from": [round(float(x), 5) for x in np.quantile(b, probs)], "to": [round(float(x), 5) for x in np.quantile(a, probs)],
             "model": askml.MODEL_NAME, "quant": "int8", "pairs": int(len(a))}
    json.dump(knots, open(os.path.join(askml.STORE, "scale.json"), "w"), indent=0)
    mapped = np.interp(b, knots["from"], knots["to"])
    for t in (0.6, 0.85, 0.92):
        print(f"share >= {t}: full {np.mean(a >= t):.3f}, 8-bit {np.mean(b >= t):.3f}, 8-bit mapped {np.mean(mapped >= t):.3f}")
    print("written", os.path.join(askml.STORE, "scale.json"))


if __name__ == "__main__":
    main()
