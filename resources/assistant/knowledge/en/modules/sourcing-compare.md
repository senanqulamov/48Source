# Quotation comparison

Quotations of one request side by side, item by item.

- **Module:** Sourcing
- **Permission area:** Quotations

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | no | no | yes |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Quotation comparison

Pick a request to compare its quotations side by side. Closed requests are ready for an award decision.

**Compare quotations.** Quotations of one request side by side, item by item.

**What you can do here**

- See the lowest price per item and a weighted score per supplier
- Open award scenarios: single supplier or cheapest split
- Start a best-and-final-offer round or a reverse auction
- Award to one supplier or split by item

**Tip:** Award is possible once quoting has closed.

Closed requests with quotations. Compare them side by side, run a best-and-final round or an auction, then award.

- **Address:** `/compare`
- **Where to find it:** Administrator: Source > Compare quotations; Buyer: Sourcing > Compare quotations
- **Permission area:** Quotations (view)
- **Table columns:** "RFQ", "Status", "Quotes", "Lowest total", "Price spread", "Award due"
- **Search box:** "Search request or RFQ number"
- **Buttons:** "Compare"

**When there is nothing to show**

- Nothing to compare yet: Closed requests with quotations will appear here. They can then be compared side by side.

## Statuses

**Quotation**

- **Draft**: Started by the supplier, not yet sent.
- **Submitted**: Sent to the buyer.
- **Withdrawn**: Taken back by the supplier.
- **Won**: Chosen at award.
- **Not selected**: Another quotation was chosen.

Code in the system: `closed`, `ended`, `lost`, `submitted`, `won`

## Rules the system enforces

- This quotation cannot be awarded.
- This quotation does not price every item, so it cannot be awarded the whole request.
- This quotation expired on
- The supplier is not active and cannot be awarded.
- This is not the lowest complete quotation. Explain the choice in at least
- No valid quotation prices "…". The request cannot be split.
- Split awards are switched off.
- Your company is not invited to this request.
- Withdraw your quotation before declining the invitation.
- You declined this invitation. Rejoin it before quoting.
- Choose a currency.
- Enter the delivery time in days, between 1 and 365.
- The quotation must be valid until today or later.
- The price for "…" is not a valid amount.
- The price for "…" must be above zero.
- Enter a price for at least one item.
- Only a submitted quotation can be withdrawn.
- The request is closed. The quotation can no longer be withdrawn.
- Your supplier account is
- This request is not open for quotations.
- The quotation deadline has passed.
- An auction can only run on a request that is closed and not yet awarded.
- This request already had an auction.
- A best-and-final round is still open on this request.
- The auction lasts between 5 and 240 minutes.
- The smallest step is between 0.01% and 10%.
- An auction needs at least two complete, valid quotations.
- The quotations are in different currencies and cannot be auctioned against each other.
- Only suppliers can bid.
- The bid is not a valid amount.
- Enter your new total.
- The auction has ended.
- Your company does not take part in this auction.
- Your new total must be
- This auction has already ended.
- A best-and-final round can only be opened on a closed request that is not yet awarded.
- A round is already open.
- An auction is running on this request.
- The deadline must be in the future.
- No supplier has a quotation to improve.
- This round is already closed.

## FAQ

Q: Where do I find Quotation comparison?
A: Administrator: menu Source > Compare quotations. Buyer: menu Sourcing > Compare quotations.

Q: Who has the "view" permission in Quotation comparison?
A: Administrator, Buyer.

Q: Who has the "create" permission in Quotation comparison?
A: Administrator.

Q: Who has the "edit" permission in Quotation comparison?
A: Administrator.

Q: Who has the "approve" permission in Quotation comparison?
A: Administrator, Buyer.

Q: What can I do on the Quotation comparison page?
A: You can use these buttons: "Compare".

Q: What does the Quotation comparison list show?
A: Its columns are: "RFQ", "Status", "Quotes", "Lowest total", "Price spread", "Award due".

Q: What does the status "Draft" mean for a quotation?
A: Started by the supplier, not yet sent.

Q: What does the status "Submitted" mean for a quotation?
A: Sent to the buyer.

Q: What does the status "Withdrawn" mean for a quotation?
A: Taken back by the supplier.

Q: What does the status "Won" mean for a quotation?
A: Chosen at award.

Q: What does the status "Not selected" mean for a quotation?
A: Another quotation was chosen.

Q: Why does the system refuse an action in Quotation comparison?
A: It refuses when a rule is broken. The messages are: This quotation cannot be awarded. | This quotation does not price every item, so it cannot be awarded the whole request. | This quotation expired on | The supplier is not active and cannot be awarded. | This is not the lowest complete quotation. Explain the choice in at least | No valid quotation prices "…". The request cannot be split. | Split awards are switched off. | Your company is not invited to this request. | Withdraw your quotation before declining the invitation. | You declined this invitation. Rejoin it before quoting. | Choose a currency. | Enter the delivery time in days, between 1 and 365.
