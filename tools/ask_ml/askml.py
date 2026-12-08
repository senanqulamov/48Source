"""
Shared parts of the semantic layer of Ask 48Source: text folding, the BGE-M3 encoder and the TF-IDF vectoriser.

Everything runs locally on the CPU; nothing is sent anywhere. The model (BAAI/bge-m3) is downloaded once into the
Hugging Face cache by the first run.
"""
import os
import re
import unicodedata

import numpy as np

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, "..", ".."))
STORE = os.path.join(ROOT, "storage", "app", "ask-ml")
MODEL_NAME = os.environ.get("ASK_ML_MODEL", "BAAI/bge-m3")

# Azerbaijani and Turkish letters written without their marks, as people type them on a phone.
FOLD = str.maketrans({"ə": "e", "ı": "i", "ö": "o", "ü": "u", "ş": "s", "ç": "c", "ğ": "g", "ё": "е", "İ": "i", "Ə": "e"})


def fold(text: str) -> str:
    """Lower case, Azerbaijani letters folded, other marks removed, punctuation to spaces."""
    t = (text or "").lower().translate(FOLD)
    t = "".join(c for c in unicodedata.normalize("NFKD", t) if not unicodedata.combining(c))
    t = unicodedata.normalize("NFC", t.replace("й", "и"))
    return " " + re.sub(r"[^\w]+", " ", t).strip() + " "


_model = None
# "int8" (default): 8-bit weights, made once from the model and kept in storage/app/ask-ml/models; "none": full precision.
QUANT = os.environ.get("ASK_ML_QUANT", "int8")


def quantise(model):
    """8-bit weights: every linear layer (dynamic int8) and the large word table (8-bit per row). Same results within
    noise (tools/ask_ml/bench_models.py), a third of the memory and faster on the CPU."""
    import torch
    from torch.ao.quantization import convert, float_qparams_weight_only_qconfig, prepare, quantize_dynamic

    for mod in model.modules():
        if isinstance(mod, torch.nn.Embedding) and mod.num_embeddings > 10000:
            mod.qconfig = float_qparams_weight_only_qconfig
    prepare(model, inplace=True)
    convert(model, inplace=True)
    quantize_dynamic(model, {torch.nn.Linear}, dtype=torch.qint8, inplace=True)
    return model


def quantised_path(name=None):
    return os.path.join(STORE, "models", (name or MODEL_NAME).replace("/", "--") + "-int8.pt")


def build_quantised(name=None):
    """Makes the 8-bit model file. Run in its own process (python askml.py quantise), so the full model it starts from
    does not stay in the memory of the service."""
    import torch
    from sentence_transformers import SentenceTransformer

    m = SentenceTransformer(name or MODEL_NAME, device="cpu")
    m.max_seq_length = 256
    quantise(m)
    os.makedirs(os.path.dirname(quantised_path(name)), exist_ok=True)
    torch.save(m, quantised_path(name))


def encoder():
    """The sentence encoder (BGE-M3), loaded once: about 0.8 GB of memory with 8-bit weights, 2.3 GB without."""
    global _model
    if _model is None:
        os.environ.setdefault("HF_HUB_DISABLE_SYMLINKS_WARNING", "1")
        if QUANT == "int8":
            import subprocess
            import sys

            import torch

            if not os.path.exists(quantised_path()):
                subprocess.run([sys.executable, os.path.abspath(__file__), "quantise"], check=True)
            # Our own file, written by build_quantised(): the whole model object is stored, so it is loaded as such.
            _model = torch.load(quantised_path(), weights_only=False)
        else:
            from sentence_transformers import SentenceTransformer

            _model = SentenceTransformer(MODEL_NAME, device="cpu")
            _model.max_seq_length = 256
    return _model


def embed(texts, batch_size=32) -> np.ndarray:
    """Unit-length dense vectors (cosine similarity is a dot product)."""
    v = encoder().encode(list(texts), batch_size=batch_size, normalize_embeddings=True, convert_to_numpy=True, show_progress_bar=False)
    return v.astype(np.float32)


def tfidf():
    """Character n-grams inside word boundaries: robust to typos, missing letters and the endings of az and ru words."""
    from sklearn.feature_extraction.text import TfidfVectorizer

    return TfidfVectorizer(analyzer="char_wb", ngram_range=(2, 5), sublinear_tf=True, min_df=1, preprocessor=fold, dtype=np.float32)


if __name__ == "__main__":
    import sys

    if sys.argv[1:] == ["quantise"]:
        build_quantised()
        print("written", quantised_path())
