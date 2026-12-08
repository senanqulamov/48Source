# Ask 48Source: local semantic search

A small service that runs on the same machine as 48Source and finds handbook topics by meaning. Nothing leaves the
machine: the model runs locally on the CPU.

- **BGE-M3** (BAAI/bge-m3, 1024 dimensions) embeds the handbook topics, the training questions and the question asked.
  It runs with 8-bit weights (`ASK_ML_QUANT=int8`, the default; `none` for full precision): the same results on
  Azerbaijani within noise, 1.7 GB of memory instead of 2.0 GB, and twice as fast. The 8-bit model is made once
  (`python tools/ask_ml/askml.py quantise`, or by itself at the first start) and saved in storage/app/ask-ml/models/.
  Why this model: tests/Assistant/baseline/step5-models.md (BGE-M3, Qwen3-Embedding-0.6B and multilingual-e5-small,
  full and 8-bit, on the Azerbaijani handbook questions; `python tools/ask_ml/bench_models.py` repeats it).
  The 8-bit model's cosines are a little lower at the top, so the service maps them onto the full model's scale
  (`python tools/ask_ml/match_scale.py`, quantiles of the training examples' 20 best cosines, storage/app/ask-ml/
  scale.json): the limits in Ask (0.6, 0.85, 0.92) mean the same with either model. `/health` says `"scaled": true`.
- **TF-IDF** over character n-grams (2 to 5, within words) catches spelling slips, missing Azerbaijani letters and
  word endings.
- The two rankings are fused with reciprocal rank fusion (k = 60), within the topics of the person's role only (the
  index is filtered by role first). `ASK_ML_FUSE_BM25=true` fuses the word search (BM25) in as a third
  ranking. It is off: tried in Step 5, it counts the word search twice (the fused first topic then "agrees" with the
  word search) and lost Azerbaijani answers (tests/Assistant/baseline/step5.md).
- The handbook is indexed as handbook > chapter (a process or a page) > section (the kind of piece: step, note,
  question, status, term) > piece, each with its role, language and source line. The vectors are stored once
  (dense.npy) and reused until the model or the text changes.
- The same index chooses a saying (resources/assistant/sayings.json) for the moment: greeting after a long absence,
  goodbye, thanks, frustration, a long session.

48Source works without it. When the service is not running, or does not answer within 2.5 seconds, Ask answers by words
alone and stops calling the service for a minute.

## How Ask uses it

1. Words first (BM25 over the handbook, the lexicon of actions and objects, regex intents for figures). About 30 ms.
2. Only when the words are not sure, or two topics tie exactly, the service is asked. A topic is taken only when the
   meaning is clear (similarity at least 0.6 and a margin of 0.02, or 0.85 and 0.1 alone). About 100 to 300 ms.
3. When the words are sure, the service can still overrule them for a near paraphrase of another topic (similarity
   at least 0.92 and a margin of 0.12). Switch this off with `ASK_ML_OVERRIDE=false`.
4. Honest confidence: every handbook answer carries the facts it rests on (cover, lead over the next topic, by words
   and by meaning). A logistic model per search route (resources/assistant/confidence.php) turns them into P(right);
   below the limit of the language the topic is offered as a choice in a question, not given as the answer. The model
   is calibrated with the service on, so without the service it is not applied.
5. Otherwise Ask says it is not sure and offers the closest topics. Then the route classifier (`POST /route`) may
   say what kind of message it was: small talk gets a friendly reply, a question for figures gets figures to choose
   from, a subject outside 48Source is said to be outside, a vague one becomes a question with the nearest topics.
   A sure answer is never changed by the router.

## Route classifier and confidence (Step 3)

```bash
HF_HUB_OFFLINE=1 tools/ask_ml/.venv/Scripts/python tools/ask_ml/train_router.py    # storage/app/ask-ml/router.joblib
```

Compares TF-IDF + logistic regression with BGE-M3 embeddings + logistic regression by 5-fold cross-validation that
keeps each group of wordings together, on the training questions and the lexicon; keeps the better (now BGE-M3,
macro-F1 0.72 against 0.54) and sets, per language and route, the lowest probability at which the route is right 90%
of the time (`sure`). Restart the service afterwards.

```bash
ASK_ML_MIN_P=0 EVAL_SET=eval EVAL_SPLIT=train EVAL_ML=1 EVAL_HOLDOUT=1 EVAL_RUN=cal-eval php -d memory_limit=1G artisan test tests/Assistant/EvalHarnessTest.php
ASK_ML_MIN_P=0 EVAL_SET=bank EVAL_SPLIT=train EVAL_ML=1 EVAL_HOLDOUT=1 EVAL_RUN=cal-bank php -d memory_limit=1G artisan test tests/Assistant/EvalHarnessTest.php
python tools/assistant/calibrate.py tests/Assistant/eval/runs/cal-eval.jsonl tests/Assistant/eval/runs/cal-bank.jsonl
```

`ASK_ML_MIN_P=0` switches the limit off for these runs: the model must also see the answers it would doubt
(calibrate.py leaves out answers already turned into a question). `EVAL_HOLDOUT=1` makes the service leave out the examples of the question's own group (`exclude_group`), so the
calibration sees answers to wordings it has not memorised. calibrate.py fits P(right) per route with group-kept
cross-validation and picks each language's limit by the Step 6 reward (right +1, wrong -2, a question with the right
choice +0.3). Only training splits are read.

## Install (once)

```bash
python -m venv tools/ask_ml/.venv
tools/ask_ml/.venv/Scripts/python -m pip install torch --index-url https://download.pytorch.org/whl/cpu
tools/ask_ml/.venv/Scripts/python -m pip install -r tools/ask_ml/requirements.txt
```

The first build downloads BGE-M3 (about 2.3 GB) to the Hugging Face cache; run it once without `HF_HUB_OFFLINE=1`.
After that, `HF_HUB_OFFLINE=1` keeps every run off the network (no update checks).

## Build the index

Whenever the handbook, its translations, the eval questions or the question bank change:

```bash
php artisan assistant:export-handbook                       # storage/app/ask-ml/handbook.json, examples.jsonl
HF_HUB_OFFLINE=1 tools/ask_ml/.venv/Scripts/python tools/ask_ml/build_index.py   # dense.npy, tfidf.joblib (reuses unchanged vectors)
```

Only training questions become examples; test questions never do, so the evaluation stays honest.

## Run

```bash
HF_HUB_OFFLINE=1 HF_HUB_DISABLE_SYMLINKS_WARNING=1 tools/ask_ml/.venv/Scripts/python.exe -m uvicorn server:app \
    --app-dir tools/ask_ml --host 127.0.0.1 --port 8765 --log-level warning
```

Check it: `curl http://127.0.0.1:8765/health`. Settings in `.env`:

```
ASK_ML_URL=http://127.0.0.1:8765   # empty switches it off
ASK_ML_TIMEOUT=2.5
ASK_ML_OVERRIDE=true
```

Restart the service after rebuilding the index or changing sayings.json.

## Measure

```bash
EVAL_ML=1 EVAL_SPLIT=test EVAL_RUN=name php -d memory_limit=1G artisan test tests/Assistant/EvalHarnessTest.php
EVAL_ML=1 EVAL_SET=bank EVAL_SPLIT=test EVAL_RUN=name php -d memory_limit=1G artisan test tests/Assistant/EvalHarnessTest.php
```

Results go to tests/Assistant/eval/runs/.

## Ensemble of question classifiers (after Step 6)

```bash
HF_HUB_OFFLINE=1 tools/ask_ml/.venv/Scripts/python -u tools/ask_ml/ensemble.py fit   # storage/app/ask-ml/ensemble.joblib, about 25 min
```

Seven small models score every topic of the person's role; a combiner merges them into P(right) per topic and per chapter:

| Model | Kind | What it sees |
|---|---|---|
| dense | search | BGE-M3 cosine to the topic's best text (as /search) |
| chars | search | TF-IDF of character 2-5-grams (as /search) |
| lr_emb | supervised | logistic regression on BGE-M3 vectors |
| lr_chr | supervised | logistic regression on character TF-IDF, with noisy copies (no Azerbaijani letters, a dropped or swapped letter, joined words) |
| centroid | prototype | cosine to the mean vector of the topic |
| chapter | supervised, coarse | logistic regression to the chapter (a process or a page): "at least the title" |
| cluster | unsupervised | k-means (160 clusters) of all texts; P(topic given the nearest clusters) |

Self-supervised data: each handbook text is labelled by its own section, in three languages (no human labels), and the
noisy copies keep the label of their source. The training questions are the train splits of the eval and bank sets.

The combiner (logistic regression over the candidates' scores, ranks and agreement, with a softmax over one question's
candidates) is trained only on out-of-fold scores: 5 folds by group, every base model refitted without the fold. The
variant and each language's limit are chosen by cross-validation on the training questions only (report:
storage/app/ask-ml/bench/ensemble-report.md); the test sets are only scored. The service loads it at start (switch off
with `ASK_ML_ENSEMBLE=false`) and adds an `ensemble` block to /search: the topics by P, the limit of the language and the
likeliest chapter. Its hits are left as they were, so the calibrated confidence is unchanged.

In Ask (AskService::semantic): only when the words are unsure and the rules of the meaning take nothing, the ensemble's
best topic is taken at the language's limit, unless the route classifier is sure the message is small talk, outside
48Source or for figures. Below the limit, a question back offers its three likeliest topics and their chapter
(`ASK_ML_ENSEMBLE_ASK`, the least P for that).

### Training questions made from the handbook (Part B, Step 7)

139 of the 382 handbook sections had no training question, so the supervised models had seen them only as handbook
sentences. `synth.py` writes question-shaped wordings of every section from its kind and its own words, in three
languages (status: "what does Draft mean for a contract?", "Müqavilə statusu Qaralama nə deməkdir?"; term, FAQ, page,
process, "can" line, step and tip have frames of their own): 4,289 wordings for 381 sections, plus two noisy copies
each for the character model. They train lr_emb, lr_chr, chapter and centroid at half weight (`ASK_ML_SYNTH_WEIGHT`,
0.5), never the search models (their generic frames would add noise to /search) and never the combiner, which is
still trained on out-of-fold scores of real questions only. `ASK_ML_SYNTH=0` leaves them out.

A question with more than one right section (an accepted list in the eval or bank file) is a training row for each of
them, each weighted 1/number of sections (multi-label, model version `base-3`). Trained on its first section only, the
ensemble had learnt that the other right sections were wrong, and disagreed with right answers of the word search.

Search-only top-1 of the ensemble, Step 6 -> Step 7: eval test 71.0% -> 77.0%, bank test 77.1% -> 82.9%, unseen
68.8% -> 80.2% (az 58.3% -> 75.0%), coverage dev 61.0% -> 76.0% (top-3 82% -> 93%). The combiner picked is now `hgb`
(gradient-boosted trees, limits az 0.80, en 0.85, ru 0.85). Full tables: docs/assistant-work/ensemble-report.md.
Memory of the service: about 1.75 GB.

### When the words and the ensemble disagree (Part B, Step 7)

A topic the word search is sure of used to be answered without asking the ensemble. AskService::disagrees() now asks
it. The ensemble's topic is answered instead when all of these hold:

- its P is at least `ASK_ML_GUARD_TAKE` (0.85);
- the words' topic has P at most `ASK_ML_GUARD_TAKE_LOW` (0.3);
- no other section of the words' chapter has P above that low limit either (when the ensemble puts sections of the
  words' chapter close behind, it backs the words: "send a request for information" stays the RFI step even though the
  RFQ step comes first);
- the question is not "what happens after <a step>", which answers with the next step (AskService::besideStep).

Asking back with both topics (`ASK_ML_GUARD`, `ASK_ML_GUARD_LOW`, different chapters only) is built and tested but
off (1.01): on writing fold B it turned more right answers into questions back than it stopped wrong ones.

### Figures or handbook

A figures answer is dropped for the handbook when the route classifier gives the handbook P at least
`ASK_ML_FIGURES_VETO` (0.70), except when the question names a period with a number ("in the next 60 days",
"son 30 gündə", "за 3 месяца"): that is a filter set for figures, never needed by the handbook.

The other way round, the ensemble gives no handbook topic when the route classifier gives small talk, a subject
outside 48Source or figures a P of at least `ASK_ML_ENSEMBLE_ROUTE_VETO` (0.90), even where the classifier's own
limit for that language is off ("bu həftə neçə sifariş gəlib", a seller, got the Worker tasks page at 0.84 after the
new training: now a question back, as before). On the development and training sets it changed no other answer.

## Map of questions (unsupervised analysis)

```bash
tools/ask_ml/.venv/Scripts/python -m pip install -r tools/ask_ml/requirements-analysis.txt   # once: UMAP
HF_HUB_OFFLINE=1 tools/ask_ml/.venv/Scripts/python tools/ask_ml/clusters.py
```

PCA and UMAP (2-D for the picture, 10-D for clustering), k-means and HDBSCAN compared with the handbook's chapters (NMI,
ARI, silhouette), clusters that mix chapters, topics of different chapters with nearly the same meaning, and where the
new questions of tests/Assistant/handbook-check fall. Report: storage/app/ask-ml/bench/clusters-report.md; page:
docs/assistant-work/ask-map.html (local only: it holds handbook text).
