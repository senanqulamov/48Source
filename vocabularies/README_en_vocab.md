# English synonym vocabulary (en_vocab.tsv)

4,165 rows, 4,028 unique headwords. The file is UTF-8 TSV (262 KB). It has the same 8-column layout as `az_vocab.tsv`, so one loader pattern works for both files.

## Columns
| col | name | meaning |
|---|---|---|
| 1 | `id` | stable id `en00001` |
| 2 | `type` | `w` word · `c` collocation · `e` idiom/expression · `s` sentence (daily + chatbot intents) · `g` grammar word · `p` proverb · `d` slang/texting headword |
| 3 | `cat` | topic or intent tag (same tags as the AZ file, plus `phrasal`, `slang`) |
| 4 | `head` | standard form |
| 5 | `az` | Azerbaijani equivalent. This is the link into `az_vocab.tsv`; `EnVocab.to_az()` uses it. |
| 6 | `syn` | synonyms and paraphrases, separated by `\|` |
| 7 | `var` | spelling, register and texting variants with a tag: `@us` `@uk` `@informal` `@slang` `@text` `@formal` `@rude` |
| 8 | `sense` | meanings of polysemous words and homonyms (`homonym=…\|verb=…`). For idioms this holds the literal meaning, and for proverbs the meaning. |

## Coverage
- Greetings, farewells, politeness formulas and answers (yes/no/maybe/I don't know).
- 407 grammar words: pronouns, determiners, question words, conjunctions, prepositions, auxiliaries/modals with their negative contractions, and numbers.
- Daily nouns, verbs and adjectives, plus about 85 phrasal verbs (*give up, find out, run out of, put off …*).
- About 65 polysemous words such as *bank, right, light, miss, run, charge, fine, spring*. Homonyms get separate rows.
- 146 idioms, 37 proverbs (each with its Azerbaijani equivalent where one exists), 639 collocations and 328 sentences, including chatbot intents (forgot password, order status, refund, opening hours, talk to a human …).
- 108 slang and texting headwords (*idk, brb, gonna, ngl, no cap …*). Variant forms are listed on 885 rows.

## Lookup (en_lookup.py)
**Load the file once.** Startup builds a dictionary of about 8,400 surface forms in about 50 ms on CPU.
```python
from en_lookup import EnVocab
from az_lookup import AzVocab
en, az = EnVocab("en_vocab.tsv"), AzVocab("az_vocab.tsv")
en.find("hi, i forgot my password")        # -> intent row 'i forgot my password' + 'hi'
en.find("it costs an arm and a leg")       # -> idiom, even though the verb is inflected
en.synonyms("bought")                      # -> buy, purchase, get, pick up
en.to_az(en.find("headache")[0][0], az)    # -> AZ row 'baş ağrısı'
```
**Inflected input.** English inflection is light, so a rule-based lemmatizer plus about 120 irregular forms covers most daily input (`tickets → ticket`, `running → run`, `bought → buy`, `gave up → give up`).

## Please confirm
- **Missing synonyms.** 530 rows (about 13%) have no synonyms. These are concrete words with no real synonym: body parts, colours, tools, some fruit. They still match through their head form and the `az` link.
- **The `az` column.** It is a short equivalent, not a full definition. Where a word has several meanings, they are separated by ` / `.
- **UK/US tags.** They follow common usage. Spot-check any that matter for your users.
