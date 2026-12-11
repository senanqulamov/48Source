# Azerbaijani synonym vocabulary (az_vocab.tsv)

5,111 rows, 5,048 unique headwords. The file is UTF-8 TSV (444 KB, about 155 KB gzipped). It is built for a rules + RAG chatbot that runs on CPU only, with no LLM and no GPU.

## Why TSV
- It is the lightest format to parse. There are no repeated JSON keys, so it is about 40% smaller than JSONL.
- It loads in about 0.15 s with plain Python and needs no dependencies.
- You can open it in Excel or Power BI, and it diffs cleanly in git.

## Columns
| col | name | meaning |
|---|---|---|
| 1 | `id` | stable id `az00001`. Use it as the RAG document id and the intent key. |
| 2 | `type` | `w` word · `c` word combination / collocation · `e` expression / idiom · `s` daily sentence · `g` grammar word (pronoun, case form, postposition, conjunction, particle, number) · `p` proverb / saying · `d` dialect / slang headword |
| 3 | `cat` | topic or intent tag: `greet`, `bye`, `polite`, `answer`, `smalltalk`, `bot`, `health`, `food`, `shop`, `money`, `time`, `travel`, `dir`, `work`, `tech`, `edu`, `feel`, `act`, `qual`, `poly`, `idiom`, `saying`, `dial`, … |
| 4 | `head` | the literary (standard) form |
| 5 | `en` | short English gloss. This is the cross-language join key for the EN and RU files. |
| 6 | `syn` | synonyms and paraphrases, separated by `\|` |
| 7 | `dial` | dialect, colloquial and spoken forms, separated by `\|`. An optional `@tag` marks where a form is used (see below). |
| 8 | `sense` | meanings of polysemous words and metaphors: `lit=…\|fig=…\|homonym=…`. For idioms this column holds the literal meaning, and for proverbs it holds the meaning. |

**Dialect tags:** `@bakı` Baku speech · `@bakı(rus)` Russian loan used in Baku speech · `@qərb` western (Gəncə/Qazax/Qarabağ) · `@naxç` Nakhchivan · `@cənub` southern/Tabriz · `@danışıq` general colloquial · `@slanq` slang · `@yazı` texting/chat form.

**Homonyms** get separate rows with the same head. For example, `çay` has one row for tea and one for river, each with its own synonyms. The `sense` column lists every meaning.

## Coverage
- Greetings, farewells, politeness and condolence/congratulation formulas.
- Pronouns in every case, question words, conjunctions, postpositions, particles and numbers.
- Daily nouns, verbs and adjectives: family, body, food, home, city, transport, money, health/hospital, work, tech, school, clothes and weather.
- About 60 polysemous words with their literal and figurative senses, for example *ürək, baş, göz, qol, çəkmək, vurmaq, tutmaq, getmək*.
- 331 idioms, 75 proverbs and 534 daily-conversation sentences. These include chatbot intents such as forgotten password, talking to an operator, order status, working hours and booking a doctor.
- Dialect, Baku-speech and Russian-loan variants on more than 3,000 rows.

## How to use it (az_lookup.py)
**Normalize and build the index once at startup.** Users write in many ways (`necesen`, `nətərsən`, `necəsən ə`), so every form has to collapse to one key.
```python
from az_lookup import AzVocab
v = AzVocab("az_vocab.tsv")            # builds a dict of ~13.5k surface forms -> ids
v.find("Salam, necəsən? başım ağrıyır")  # -> salam, necəsən?, başım ağrıyır (+ ids)
v.synonyms("maşınlarımızda")           # -> maşın, avtomobil, ...
```
**Match by longest phrase first, then use the suffix stripper.** Azerbaijani is agglutinative, so the vocabulary can't list every form. The stripper maps `evlərimizdə → ev`, `gedirəm → getmək`, `yazacağam → yazmaq`, `işləyirəm → işləmək`.

**Use the ids in your RAG step.** Expand the user query with the `syn` and `dial` values of every matched id before you run the BM25/TF-IDF search. Your documents then match even when the user's wording differs. Route on `cat` (intent) and `type` (for example, `s/bot` rows are ready-made intents).

## Please confirm (not verified by a native-speaker review)
- **Regional tags.** The `@qərb`, `@naxç` and `@cənub` labels come from general knowledge. The words are real spoken forms, but please check which region each one belongs to.
- **Russian loans.** These are written in Latin script the way people text them, for example `zaryadka` and `davay`. The spelling varies in real use.
- **English glosses.** They are short labels for joining the files, not dictionary definitions.
- **Paraphrases.** Some synonyms are near-synonyms or paraphrases rather than strict synonyms. This is on purpose, to improve matching.
