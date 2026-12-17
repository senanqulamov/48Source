# Ask 48Source with a language model

Ask 48Source works in two ways.

- Without a model (default): the built-in helper answers from prepared answers, the handbook and the records. Nothing leaves the application.
- With a model: the question is first looked up in the knowledge library, and a language model writes the answer from what was found, in English, Azerbaijani or Russian. Every figure still comes from the application.

## How an answer is made

1. Search. The words of the question are looked up in the knowledge library (`resources/assistant/knowledge`): every module and page, the processes, the role guides, the everyday situations ("what do I do next"), statuses, terms, questions and answers, and what the application does not do. Only passages the person asking may read are searched.
2. Write. The six best passages travel to the model with the question. The model writes the answer from them in its own words and names the pages to open (they become buttons under the answer).
3. Search again. When the passages do not answer the question, the model may search the library again with other words, at most twice. When the library does not hold the answer, it says so instead of guessing.
4. Figures. Counts, lists and documents come from read-only tools of the application, never from the model itself.

A buyer's question never finds administrator pages, a supplier's never finds the buyer's guides, and how the services work inside is for administrators only.

## What is sent to the provider

- The question, the last few questions and answers of the same person, the name and role of the person, and the names of the pages of that role.
- The passages found in the knowledge library for the question.
- The results of the tools the model calls: figures and rows the person is allowed to see.

Nothing else is sent. All tools are read-only and run with the permissions of the person asking.

## Set it up with Claude

Make a key in the Claude Console, then set three values:

```
ASSISTANT_URL=https://api.anthropic.com/v1
ASSISTANT_KEY=the-secret-key
ASSISTANT_MODEL=claude-haiku-5-5
```

With this address the application talks to the Messages API of Claude. The model answers without thinking first, which is the fastest and cheapest setting; set `ASSISTANT_EFFORT=low` (or `medium`, `high`) to let it think before answering.

## Set it up with another provider

Any provider with an OpenAI-compatible `chat/completions` API and tool calling (function calling) works:

```
ASSISTANT_URL=https://provider.example/v1
ASSISTANT_KEY=the-secret-key
ASSISTANT_MODEL=the-model-name
```

`ASSISTANT_URL` is the base address; the application adds `/chat/completions`. Set `ASSISTANT_PROVIDER=anthropic` or `openai` only when the address does not say which one it is.

## In both cases

`ASSISTANT_MODEL` may list several models separated by commas. A busy model is asked once more; when it is still busy or over its limit, the next one is asked.

On Heroku:

```
heroku config:set ASSISTANT_URL=https://api.anthropic.com/v1 ASSISTANT_KEY=the-secret-key ASSISTANT_MODEL=claude-haiku-5-5
```

Locally, put the three lines into `.env` and run `php artisan config:clear`.

Optional:

- `ASSISTANT_TIMEOUT` - seconds to wait for one reply (default 12).
- `ASSISTANT_EFFORT` - `low`, `medium` or `high` for models that think before answering. Leave it out for providers that do not accept it.
- `ASSISTANT_MAX_TOKENS` - the most the model may write and think in one reply (default 2000).
- `ASSISTANT_HOURLY` - questions per person per hour that go to the model (default 60). Above it the built-in helper answers.
- `ASSISTANT_LIBRARY` - `false` sends the whole handbook of the role with every question instead of the passages found. It costs several times more per question.

## Check it

```
php artisan assistant:library
php artisan assistant:library --ask="How do I pay several invoices at once?" --as=buyer
php artisan assistant:try
php artisan assistant:try --lang=az
php artisan assistant:try --ask="RFQ yaratdım, heç kim təklif vermədi, nə edim?" --as=buyer
```

- `assistant:library` builds the search index and prints its size. With `--ask` it prints the passages a question finds, for a role (`--as=buyer`) or an account (`--as=name@company.com`), in a language (`--lang=az`). No model is called.
- `assistant:try` sends thirty everyday questions (ten each in English, Azerbaijani and Russian) to the connected model and prints every answer, the passages it read, the time, the tokens and the cost. Nothing is saved to the conversation history. `--raw` also prints what the model wrote before the answer was laid out. `--in` and `--out` set the price of the model per million tokens for the cost line.

## The knowledge library

The files are plain Markdown under `resources/assistant/knowledge/{en,az,ru}`:

- `overview.md`, `modules/`, `processes/`, `roles/`, `reference/` describe the application as it is.
- `situations/` holds the everyday situations of a buyer, a supplier and a seller with the next step for each. Add a situation there when people ask something the assistant answers badly: a heading with the question, a line with other ways of asking it, then the steps.
- `access.json` says who may read each file.

A file that exists only in English is read in every language. After a change the index rebuilds itself on the next question; `php artisan assistant:library` builds it ahead of time.

## When the model does not answer

When the model was meant to answer and could not, the answer of the built-in helper says so in its first line.

If the key is missing, the provider is down, the reply is too slow or the hourly limit is reached, the built-in helper answers instead. The reason is written to the log without the key.

## Turn it off

Remove `ASSISTANT_KEY`. The chat goes back to the built-in helper at once.
