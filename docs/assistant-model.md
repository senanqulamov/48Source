# Ask 48Source with a language model

Ask 48Source works in two ways.

- Without a model (default): the built-in helper answers from prepared answers, the handbook and the records. Nothing leaves the application.
- With a model: a language model holds the conversation in English, Azerbaijani and Russian. Every figure still comes from the application.

## What the model knows

- The handbook of the role of the person asking is part of its instructions, so it explains pages, steps, statuses and terms in its own words, and names the pages to open (they become buttons under the answer). A buyer's model never sees administrator pages.
- Figures and lists come from read-only tools, never from the model itself.

## What is sent to the provider

- The question, the last few questions and answers of the same person, the name and role of the person, and the handbook text of that role.
- The results of the tools the model calls: figures and rows the person is allowed to see.

Nothing else is sent. The model cannot change anything: all tools only read, and each one runs with the permissions of the person asking.

## Set it up

Any provider with an OpenAI-compatible `chat/completions` API and tool calling (function calling) works. Set three values:

```
ASSISTANT_URL=https://provider.example/v1
ASSISTANT_KEY=the-secret-key
ASSISTANT_MODEL=the-model-name
```

`ASSISTANT_MODEL` may list several models separated by commas. A busy model is asked once more; when it is still busy or over its limit, the next one is asked.

`ASSISTANT_URL` is the base address; the application adds `/chat/completions`.

On Heroku:

```
heroku config:set ASSISTANT_URL=https://provider.example/v1 ASSISTANT_KEY=the-secret-key ASSISTANT_MODEL=the-model-name
```

Locally, put the three lines into `.env` and run `php artisan config:clear`.

Optional:

- `ASSISTANT_TIMEOUT` - seconds to wait for one reply (default 12).
- `ASSISTANT_EFFORT` - `low`, `medium` or `high` for models that think before answering. `low` answers faster. Leave it out for providers that do not accept it.
- `ASSISTANT_MAX_TOKENS` - the most the model may write and think in one reply (default 2000).
- `ASSISTANT_HOURLY` - questions per person per hour that go to the model (default 60). Above it the built-in helper answers.

## When the model does not answer

When the model was meant to answer and could not, the answer of the built-in helper says so in its first line.

If the key is missing, the provider is down, the reply is too slow or the hourly limit is reached, the built-in helper answers instead. The reason is written to the log without the key.

## Turn it off

Remove `ASSISTANT_KEY`. The chat goes back to the built-in helper at once.
