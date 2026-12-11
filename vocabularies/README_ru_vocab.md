# Russian synonym vocabulary (ru_vocab.tsv)

3,117 rows, 3,096 unique headwords. The file is UTF-8 TSV (233 KB) and uses the same 8-column layout as the AZ and EN files.

## Columns
| col | name | meaning |
|---|---|---|
| 1 | `id` | stable id `ru00001` |
| 2 | `type` | `w` word · `c` collocation · `e` idiom · `s` sentence (daily + chatbot intents) · `g` grammar word · `p` proverb · `d` slang/texting headword |
| 3 | `cat` | topic or intent tag (same tags as AZ/EN) |
| 4 | `head` | standard form. Verbs are given in the imperfective infinitive. |
| 5 | `az` | Azerbaijani equivalent. This is the link into `az_vocab.tsv`; `RuVocab.to_az()` uses it. |
| 6 | `syn` | synonyms and paraphrases, separated by `\|` |
| 7 | `var` | variants with a tag: `@razg` colloquial · `@slang` · `@text` texting (спс, пжл, хз, щас, чё) · `@сов`/`@несов` aspect pair (делать → сделать@сов) · `@f` feminine form (устала, готова) · `@pl` plural · `@short` short adjective |
| 8 | `sense` | meanings of polysemous words and homonyms (`ключ` = key / spring, `мир` = world / peace, `идти` = walk / suit / rain falls). For idioms this holds the literal meaning, and for proverbs the meaning. |

## Coverage
- Greetings, farewells, politeness and answers.
- 263 grammar words: pronouns in their case forms, question words, conjunctions, prepositions, particles and numbers.
- Daily nouns, adjectives and about 290 verbs. 300 rows list their perfective pair, so `купить`, `заказать` and `сделать` are covered.
- About 45 polysemous words and homonyms.
- 105 idioms (*водить за нос, раз плюнуть, на всякий случай …*) and 35 proverbs. Each one has its Azerbaijani equivalent.
- 377 collocations and 268 sentences, including the same chatbot intents as the AZ and EN files (забыл пароль, где мой заказ, позовите оператора, график работы …).
- 92 slang and texting headwords (спс, норм, хз, кринж, скинуть …). Variant forms are listed on 721 rows.

## Lookup (ru_lookup.py)
**Why a stemmer.** Russian changes word endings for case, gender and number, so the vocabulary can't list every form. A light suffix stemmer maps `заказа / заказом / купила / работаете` to their rows.

**Why a Latin skeleton.** Many users in Azerbaijan type Russian in Latin letters: `spasibo`, `gde moy zakaz`, `u menya bolit golova`, `xoroşo`. The lookup turns both scripts into the same Latin key. Azerbaijani-Latin habits work too, such as `ş`, `ç` and `x` for х.
```python
from ru_lookup import RuVocab
from az_lookup import AzVocab
ru, az = RuVocab("ru_vocab.tsv"), AzVocab("az_vocab.tsv")
ru.find("Здравствуйте, я забыла пароль")   # -> intent 'я забыл пароль' + greeting
ru.find("u menya bolit golova")            # -> 'у меня болит голова'
ru.synonyms("купила")                      # -> купить, приобрести, взять, покупать ...
ru.to_az(ru.find("головная боль")[0][0], az)  # -> AZ 'baş ağrısı'
```
Startup takes about 0.13 s on CPU and builds about 5,800 surface forms, each with four keys.

## Please confirm
- **Missing synonyms.** 1,200 rows (39%) have no synonyms: body parts, animals, food, colours, months, numbers and most grammar words, which have no real synonyms in Russian. They still match through the head form, the stemmer and the `az` link. This share is higher than in AZ and EN, which is a fair weakness of this file.
- **The Latin skeleton.** It merges similar sounds (ш/щ → s, ч/ц → c), so a rare Latin-typed word can match a neighbour. Exact Cyrillic matches always rank first.
- **Slang and texting forms.** They reflect common usage and should be spot-checked for your audience.
