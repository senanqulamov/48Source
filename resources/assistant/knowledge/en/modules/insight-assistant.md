# Assistant & Ask 48Source

Rule-based helpers that save typing and reading. They follow fixed rules; they do not guess.

- **Module:** Insight
- **Permission area:** RFQs

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Ask 48Source

The built-in helper. Review its answers, see what it could not answer and teach it.

- **Address:** `/ask`
- **Where to find it:** Administrator: Insight > Ask 48Source

**What each field must hold**

- `r.score: nullable|in:1,2,3,4,5`
- `r.helpful: nullable|in:0,1`
- `r.comment: nullable|string|max:2000`
- `r.corrected_answer: nullable|string|max:4000`

### Assistant

Two helpers for everyday sourcing work. You stay in control: nothing is created, sent or awarded until you confirm it.

Rule-based helpers that save typing and reading. They follow fixed rules; they do not guess.

**What you can do here**

- Draft a request from one sentence
- Summarise the quotations of a request
- Point out unusual prices
- Suggest suppliers for a category

**Tip:** Always check a suggested request before publishing it.

Rule-based helpers: draft a request from a sentence, read quotations, suggest suppliers.

- **Address:** `/assistant`
- **Where to find it:** Administrator: Insight > Assistant; Buyer: Insight > Assistant
- **Permission area:** RFQs (view)
- **Table columns:** "Supplier", "Item", "Price", "Median", "Difference", "What to check"
- **Buttons:** "Draft the request", "Summarise quotations", "Find unusual prices", "Open in the RFQ wizard", "Open comparison", "Award scenarios"
- **Sections on the page:** "Draft an RFQ from a sentence - Write quantities, units and items the way you would say them", "Review quotations - A plain reading of the quotations on one request", "Suggested request - Check it before you use it", "Summary -  - Based on the quotations as they stand now", "Unusual prices -  - More than 20% away from the median of all quotations"
- **Fields:** "Describe what you need", "Request"
- **Choices offered in lists:** "Choose a request with quotations", "… - …"

**When there is nothing to show**

- No unusual prices: Every unit price is within 20% of the median, or fewer than three quotations price an item.
- Results appear here: Pick one of the helpers on the left.

**Notes on the page**

- These helpers follow fixed rules over your own data. They are not an AI model and they do not send anything outside 48Source.
- Bids on this request are sealed until the deadline.

## Messages you may see

- The conversation is cleared.
- Describe what you need in a sentence first.
- There are no items to put in the RFQ wizard yet.

## FAQ

Q: Where do I find Assistant & Ask 48Source?
A: Administrator: menu Insight > Ask 48Source. Administrator: menu Insight > Assistant. Buyer: menu Insight > Assistant.

Q: Who has the "view" permission in Assistant & Ask 48Source?
A: Administrator, Buyer.

Q: Who has the "create" permission in Assistant & Ask 48Source?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Assistant & Ask 48Source?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Assistant & Ask 48Source?
A: Administrator.

Q: What can I do on the Assistant page?
A: You can use these buttons: "Draft the request", "Summarise quotations", "Find unusual prices", "Open in the RFQ wizard", "Open comparison", "Award scenarios".

Q: What does the Assistant list show?
A: Its columns are: "Supplier", "Item", "Price", "Median", "Difference", "What to check".
