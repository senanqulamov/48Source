# Contracts

Framework contracts with fixed prices.

- **Module:** Contracts
- **Permission area:** Contracts

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | no |
| Supplier | yes | no | yes | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Contracts

Framework agreements with fixed prices. Place release orders against them instead of running a new request each time. … Agreements your company holds, and the release orders placed on them.

Framework contracts with fixed prices.

**What you can do here**

- Create and activate a contract
- Place release orders against it
- Open a contract to the catalogue, with a limit per order
- See how much of the contract has been used and when it ends

Framework contracts with fixed prices. Place release orders against them.

- **Address:** `/contracts`
- **Where to find it:** Administrator: Contracts > Contracts; Buyer: Sourcing > Contracts; Supplier: Company > Contracts
- **Permission area:** Contracts (view)
- **Figures at the top:** "Active contracts", "Expiring soon (end within 60 days)", "Expired (renew or close)", "Released so far (on active contracts)"
- **Table columns:** "Reference", "Contract", "Status", "Period", "Used"
- **Search box:** "Search reference, title or supplier"
- **Buttons:** "New contract"

**When there is nothing to show**

- No contracts yet: Create a contract to agree prices once and order many times. … Contracts appear here when a buyer activates one with your company.

### Edit  … New contract

Agree the price list, the period and an optional value ceiling. The contract starts as a draft.

- **Address:** `/contracts/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Contracts (view), Contracts (create)
- **Table columns:** "#", "Item", "Unit", "Unit price"
- **Buttons:** "Discard", "Add item", "Remove item …", "Save draft"
- **Sections on the page:** "Agreement", "Price list - Fixed unit prices for the whole period"
- **Fields:** "Title", "Supplier", "Value ceiling", "Starts on", "Ends on", "Currency", "Payment terms", "Terms and notes"
- **Choices offered in lists:** "Choose a supplier"

### Contract

- **Address:** `/contracts/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Contracts (view)
- **Tabs:** "Overview", "Process", "Price list", "Release orders", "Documents", "Amendments", "Terms", "History"
- **Table columns:** "Item", "Unit", "Unit price", "Quantity", "Total", "Document", "Kind", "Version", "Uploaded", "Size", "What changes", "Before / Now", "Since / New", "Price now", "New price"
- **Buttons:** "Edit", "Activate", "In the catalogue / Open to the catalogue", "Terminate", "Release order", "Order …", "Accept", "Cancel", "Confirm delivery", "Upload document", "Download", "Confirm", "New version", "Remove version", "Amend contract", "Cancel amendment", "Put in force", "Use a template", "Save", "Send release order", "Upload", "Save as draft", "Open templates", "Use this text", "Keep it"
- **Fields:** "Most a person can order at a time", "Needed by", "Note to the supplier", "File", "Title", "Kind", "Note", "Why the contract is amended", "End date", "Payment terms", "Ceiling", "Template", "Your password", "Reason"
- **Choices offered in lists:** "Choose a template"

**Windows and side panels**

- Window "Catalogue" - Fields: "Most a person can order at a time" - Buttons: "Cancel", "Save"
- Window "New release order" - Opened with: "Release order" - Fields: "Needed by", "Note to the supplier" - Buttons: "Cancel", "Send release order"
- Window "Upload a new version … Upload document" - Fields: "File", "Title", "Kind", "Note" - Buttons: "Cancel", "Upload"
- Window "Edit amendment … Amend contract" - Fields: "Why the contract is amended", "End date", "Payment terms", "Ceiling" - Buttons: "Cancel", "Save as draft", "Put in force"
- Window "Use a template" - Fields: "Template" - Buttons: "Open templates", "Cancel", "Use this text"
- Window "Confirm this document" - Fields: "Your password" - Buttons: "Cancel", "Confirm"
- Window "Terminate this contract?" - Opened with: "Terminate" - Fields: "Reason" - Buttons: "Keep it", "Terminate"

**When there is nothing to show**

- No release orders yet: A release order calls off quantities at the contract prices.
- No documents yet: Upload the draft, the signed copy and annexes. Every new version is kept. … The buyer has not shared a signed copy or an annex yet.
- No amendments: An amendment changes the end date, the ceiling, the payment terms or prices of a contract in force, and keeps what it said before.
- No templates yet: Templates are built from clauses on the Contract documents page.

**Questions the page asks before an action**

- Activate this contract? The supplier is told and the price list is fixed.
- Cancel …? Its value goes back to the contract.
- Remove this version of the document?
- Cancel this amendment? The contract stays as it is.
- Put this amendment in force? The supplier is told and release orders use the new values.

**Notes on the page**

- At this pace the ceiling is used up before the contract ends. Raise the ceiling with an amendment, or plan a new request.
- The contract is used much less than planned. Check whether orders are placed outside it.
- Terminated. …
- Ends …. Start the renewal or a new request in time.
- The supplier sees signed copies and annexes. Drafts and other documents stay with you.
- Both sides can confirm a signed copy or an annex here with their password. The confirmation records the name, the time and the fingerprint of the file. It is not a qualified electronic signature.
- This is a confirmation inside 48Source. It is not a qualified electronic signature. Keep the paper or the qualified signed copy where the law asks for one.

**What each field must hold**

- `file: required|file|mimes:`

### Edit  … New contract

Agree the price list, the period and an optional value ceiling. The contract starts as a draft.

- **Address:** `/contracts/{number}/edit`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Contracts (view), Contracts (edit)
- **Table columns:** "#", "Item", "Unit", "Unit price"
- **Buttons:** "Discard", "Add item", "Remove item …", "Save draft"
- **Sections on the page:** "Agreement", "Price list - Fixed unit prices for the whole period"
- **Fields:** "Title", "Supplier", "Value ceiling", "Starts on", "Ends on", "Currency", "Payment terms", "Terms and notes"
- **Choices offered in lists:** "Choose a supplier"

## How to

### Contracts and release orders

A contract fixes prices with one supplier for a period. You then order against it without a new request each time.

1. **Buyer:** Open Contracts and create a contract: supplier, start and end date, and the items with their agreed prices.
2. **Buyer:** Activate the contract. The supplier can now see it.
3. **Buyer:** When you need goods, place a release order on the contract page: choose items and quantities. Prices come from the contract.
4. **Supplier:** Accept the release order on the contract page. It becomes a purchase order, which you ship and invoice like any other order.
5. **Buyer:** Record the goods receipt on that purchase order. When everything has arrived the release order shows Delivered, and the invoice is checked and paid as usual.

**Good to know**

- A contract that reaches its end date becomes Expired. It can also be terminated early.
- A contract opened to the catalogue lets colleagues order its items themselves, at the contract prices.

### Catalogue

1. Open Contract.
2. Fill in: Most a person can order at a time.
3. Choose "Save" to finish.

### New release order

1. Open Contract.
2. Choose "Release order".
3. Fill in: Needed by, Note to the supplier.
4. Choose "Send release order" to finish.

### Upload a new version … Upload document

1. Open Contract.
2. Fill in: File, Title, Kind, Note.
3. Choose "Upload" to finish.

### Edit amendment … Amend contract

1. Open Contract.
2. Fill in: Why the contract is amended, End date, Payment terms, Ceiling.
3. Choose "Put in force" to finish.

### Use a template

1. Open Contract.
2. Fill in: Template.
3. Choose "Use this text" to finish.

### Confirm this document

1. Open Contract.
2. Fill in: Your password.
3. Choose "Confirm" to finish.

### Terminate this contract?

1. Open Contract.
2. Choose "Terminate".
3. Fill in: Reason.
4. Choose "Terminate" to finish.

## Statuses

**Contract**

- **Draft**: Being prepared.
- **Active**: In force. Release orders can be placed.
- **Expired**: The end date has passed.
- **Terminated**: Ended early.

Code in the system: `active`, `delivered`, `draft`, `expired`

## Rules the system enforces

- Only a draft contract can be edited.
- Choose a supplier.
- Only an active supplier can hold a contract.
- Give the contract a title.
- The end date must be on or after the start date.
- The value ceiling is not a valid amount.
- The value ceiling must be above zero, or left empty for no ceiling.
- The price of item … is not a valid amount.
- Item … needs a name and a price above zero.
- Add at least one priced item.
- Only a draft contract can be activated.
- The end date is already in the past.
- Only an active contract can be terminated.
- Give a reason of at least 10 characters.
- Release orders can only be placed on an active contract.
- Today is outside the contract period.
- The quantity for "…" is not a number.
- The quantity for "…" cannot be negative.
- Enter a quantity for at least one item.
- This release of
- This release order cannot be moved to that step by you.
- This order already belongs to a contract.
- A contract can be started from an order once it is delivered.
- The supplier of this order is not active.

## Messages you may see

- Release order … sent to the supplier.
- Choose a template.

## FAQ

Q: Where do I find Contracts?
A: Administrator: menu Contracts > Contracts. Buyer: menu Sourcing > Contracts. Supplier: menu Company > Contracts.

Q: Who has the "view" permission in Contracts?
A: Administrator, Buyer, Supplier.

Q: Who has the "create" permission in Contracts?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Contracts?
A: Administrator, Buyer, Supplier.

Q: Who has the "approve" permission in Contracts?
A: Administrator.

Q: What can I do on the Contracts page?
A: You can use these buttons: "New contract".

Q: What does the Contracts list show?
A: Its columns are: "Reference", "Contract", "Status", "Period", "Used".

Q: What can I do on the Edit  … New contract page?
A: You can use these buttons: "Discard", "Add item", "Remove item …", "Save draft".

Q: What does the Edit  … New contract list show?
A: Its columns are: "#", "Item", "Unit", "Unit price".

Q: What can I do on the Contract page?
A: You can use these buttons: "Edit", "Activate", "In the catalogue / Open to the catalogue", "Terminate", "Release order", "Order …", "Accept", "Cancel", "Confirm delivery", "Upload document", "Download", "Confirm", "New version", "Remove version", "Amend contract", "Cancel amendment", "Put in force", "Use a template", "Save", "Send release order", "Upload", "Save as draft", "Open templates", "Use this text", "Keep it".

Q: What does the Contract list show?
A: Its columns are: "Item", "Unit", "Unit price", "Quantity", "Total", "Document", "Kind", "Version", "Uploaded", "Size", "What changes", "Before / Now", "Since / New", "Price now", "New price".

Q: How do I use "Catalogue"?
A: 1) Open Contract. 2) Fill in: Most a person can order at a time. 3) Choose "Save" to finish.

Q: How do I use "New release order"?
A: 1) Open Contract. 2) Choose "Release order". 3) Fill in: Needed by, Note to the supplier. 4) Choose "Send release order" to finish.

Q: How do I use "Upload a new version … Upload document"?
A: 1) Open Contract. 2) Fill in: File, Title, Kind, Note. 3) Choose "Upload" to finish.

Q: How do I use "Edit amendment … Amend contract"?
A: 1) Open Contract. 2) Fill in: Why the contract is amended, End date, Payment terms, Ceiling. 3) Choose "Put in force" to finish.

Q: How do I use "Use a template"?
A: 1) Open Contract. 2) Fill in: Template. 3) Choose "Use this text" to finish.

Q: How do I use "Confirm this document"?
A: 1) Open Contract. 2) Fill in: Your password. 3) Choose "Confirm" to finish.

Q: How do I use "Terminate this contract?"?
A: 1) Open Contract. 2) Choose "Terminate". 3) Fill in: Reason. 4) Choose "Terminate" to finish.

Q: What can I do on the Edit  … New contract page?
A: You can use these buttons: "Discard", "Add item", "Remove item …", "Save draft".

Q: What does the Edit  … New contract list show?
A: Its columns are: "#", "Item", "Unit", "Unit price".

Q: What does the status "Draft" mean for a contract?
A: Being prepared.

Q: What does the status "Active" mean for a contract?
A: In force. Release orders can be placed.

Q: What does the status "Expired" mean for a contract?
A: The end date has passed.

Q: What does the status "Terminated" mean for a contract?
A: Ended early.

Q: Why does the system refuse an action in Contracts?
A: It refuses when a rule is broken. The messages are: Only a draft contract can be edited. | Choose a supplier. | Only an active supplier can hold a contract. | Give the contract a title. | The end date must be on or after the start date. | The value ceiling is not a valid amount. | The value ceiling must be above zero, or left empty for no ceiling. | The price of item … is not a valid amount. | Item … needs a name and a price above zero. | Add at least one priced item. | Only a draft contract can be activated. | The end date is already in the past.
