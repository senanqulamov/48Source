# Requests & information requests

The list of all requests for quotation with status, deadline and number of quotations.

- **Module:** Sourcing
- **Permission area:** RFQs

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | no |
| Supplier | yes | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Requests for quotation … My RFQs

Every request in the organisation, from draft to award. … Requests you own, from draft to award.

**RFQs (requests for quotation).** The list of all requests for quotation with status, deadline and number of quotations.

**What you can do here**

- Create a request with New RFQ
- Filter by status and category, sort and export
- Bulk actions: export, send reminder, close quoting

**Tip:** Buyers see their own requests under My RFQs.

**Request page.** One request with everything about it, in tabs.

**What you can do here**

- Overview: details, important dates, field assessments, sourcing tools, latest activity
- Items: quantities, units and estimated value, with export to Excel
- Suppliers: who was invited, who answered, Remind per supplier, Invite supplier
- Quotations: every quotation received, and Accept leading to the comparison
- Questions: supplier questions and your answers
- Files: documents attached to the request, with Upload
- Audit pack: everything about the request in one file
- Cancel request (draft, open or closed): give a reason; invited suppliers are told, and it cannot be undone

**Tip:** Administrators also get admin controls: change status or type, and a price adjustment tool for quotations.

Requests for quotation. Create one, invite suppliers and follow it to the award.

- **Address:** `/rfqs`
- **Where to find it:** Administrator: Source > RFQs; Buyer: Sourcing > My RFQs
- **Permission area:** RFQs (view)
- **Table columns:** "Reference", "Title", "Buyer", "Type", "Status", "Deadline", "Items", "Quotes", "Created"
- **Search box:** "Search reference, title, buyer or category"
- **Buttons:** "New RFQ", "Export", "Send reminder", "Close quoting"

**When there is nothing to show**

- No requests yet: Create a request to start collecting quotations.

**Questions the page asks before an action**

- Close the selected open requests to quotations?

### Edit  … Create RFQ

Describe what you need, list the items and choose who can quote. You can save a draft at any step.

- **Address:** `/rfqs/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (view), RFQs (create)
- **Table columns:** "#", "Item", "Quantity", "Unit", "Target unit price", "Target price"
- **Buttons:** "Discard", "($step > $n) … …", "Add item", "Remove item …", "Back", "Save draft", "Continue", "Publish and notify suppliers"
- **Sections on the page:** "Request information", "Items - One line per thing you want priced", "Suppliers to invite", "Review", "Items", "Invited suppliers"
- **Fields:** "Title", "Category", "Quotation deadline", "Delivery location", "Delivery needed by", "Budget", "Currency", "Payment terms", "How quotations are scored", "Description", "Requirements for suppliers"
- **Choices offered in lists:** "No category", "… - price …%, quality …%, delivery …%, terms …%"

**When there is nothing to show**

- No active suppliers found: Approve a pending supplier or add one under Suppliers.

**Notes on the page**

- Fix these before publishing: ($errors->all() as $e)…

**What each field must hold**

- `f.title: required|string|min:4|max:160`
- `f.type: required|in:invited,public`
- `f.category_id: nullable|exists:categories,id`
- `f.currency: required|in:`
- `f.budget: nullable`
- `f.deadline_at: required|date|after:now`
- `f.required_by: nullable|date|after_or_equal:`
- `f.delivery_location: nullable|string|max:190`
- `f.payment_terms: nullable|string|max:60`
- `f.scoring_preset: required|in:`
- `items: required|array|min:1`
- `items.*.name: required|string|min:2|max:190`
- `items.*.quantity: required`
- `items.*.unit: required|string|max:20`
- `items.*.target_price: nullable`
- `suppliers: required|array|min:1`

### Rfqs Show

- **Address:** `/rfqs/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (view)
- **Tabs:** "Overview", "Items", "Suppliers", "Quotations", "Questions", "Files", "Activity"
- **Table columns:** "#", "Item", "Quantity", "Unit", "Target unit price", "Estimated total", "Supplier", "Contact", "Invitation", "Rating", "On-time", "Qty", "Unit price", "Total"
- **Buttons:** "PDF", "Discuss", "Edit", "Close quoting", "Audit pack", "Compare and award / View comparison", "Summarise", "Cancel request", "More actions", "Duplicate as draft", "Assign to another buyer", "Open again", "Adjust a quotation", "Remind suppliers", "Publish", "Compare quotations", "Open …", "Request", "Questions & answers ($openQuestions)… open", "Live auction / Auction result", "Start reverse auction", "Ask for best and final offers", "Award scenarios", "Sealed bids: on / Seal bids until deadline", "Summarise quotations", "View all", "Excel", "Invite supplier", "Remind", "Compare side by side", "Accept", "Apply adjusted prices", "Answer", "Upload", "Download", "Remove …", "Keep it open", "Keep the request", "Cancel", "Request assessment", "Invite", "Assign", "Adjust total"
- **Sections on the page:** "Field assessments - Site checks asked from invited suppliers … Open one to approve or reject it", "Admin controls - Only administrators see this", "Details", "Description", "Requirements for suppliers", "Sourcing tools - Clarify, negotiate and compare before you award", "Important dates", "Buyer", "Latest activity", "Requested items - Budget  … No budget set", "Supplier invitations", "Questions from suppliers - Your answers are shown to every invited supplier, without saying who asked", "Related files - Specifications, drawings and terms. Every invited supplier can download them."
- **Fields:** "Change status", "Request type", "Buyer", "Reason", "Supplier", "Title", "Due", "New deadline", "Quotation", "Agreed total"
- **Choices offered in lists:** "status === $k)>…", "type === $k)>…", "Choose an invited supplier", "Choose a supplier", "Choose a buyer", "Choose a quotation", "… - …"

**Windows and side panels**

- Window "Close quoting?" - Opened with: "Close quoting" - Buttons: "Keep it open", "Close quoting"
- Window "Cancel this request?" - Opened with: "Cancel request" - Fields: "Reason" - Buttons: "Keep the request", "Cancel request"
- Window "Request a field assessment" - Opened with: "Request" - Fields: "Supplier", "Title", "Due" - Buttons: "Cancel", "Request assessment"
- Window "Invite a supplier" - Opened with: "Invite supplier" - Fields: "Supplier" - Buttons: "Cancel", "Invite"
- Window "Open this request again?" - Opened with: "Open again" - Fields: "New deadline", "Reason" - Buttons: "Cancel", "Open again"
- Window "Assign to another buyer" - Opened with: "Assign to another buyer" - Fields: "Buyer" - Buttons: "Cancel", "Assign"
- Window "Adjust a quotation total" - Opened with: "Adjust a quotation" - Fields: "Quotation", "Agreed total", "Reason" - Buttons: "Cancel", "Adjust total"

**When there is nothing to show**

- No suppliers invited: This is a public tender. Suppliers appear here when they join. … Invite the suppliers that should quote on this request.
- Sealed until the deadline
- No quotations yet: Suppliers have until  … No supplier sent a quotation.
- No questions yet: Suppliers ask on their quotation page while the request is open. You answer here, and every invited supplier sees the answer.
- No files yet: Add the specification or drawings suppliers need to price the request. … Nothing was attached to this request.

**Questions the page asks before an action**

- Remove …?

**Notes on the page**

- Round … - best and final offers.
- Records a total agreed with the supplier outside the system. Every line price is reduced in the same proportion, the original total is kept and shown to the buyer, and the supplier is told.
- The supplier's field worker answers a five-point site checklist and writes the findings. You then approve it or return it.
- The request is open, so the supplier is told at once and can quote until ….
- Cancelled on …. …
- Total adjusted by an administrator on … from … to …. Reason: …

### Edit  … Create RFQ

Describe what you need, list the items and choose who can quote. You can save a draft at any step.

- **Address:** `/rfqs/{number}/edit`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (view), RFQs (edit)
- **Table columns:** "#", "Item", "Quantity", "Unit", "Target unit price", "Target price"
- **Buttons:** "Discard", "($step > $n) … …", "Add item", "Remove item …", "Back", "Save draft", "Continue", "Publish and notify suppliers"
- **Sections on the page:** "Request information", "Items - One line per thing you want priced", "Suppliers to invite", "Review", "Items", "Invited suppliers"
- **Fields:** "Title", "Category", "Quotation deadline", "Delivery location", "Delivery needed by", "Budget", "Currency", "Payment terms", "How quotations are scored", "Description", "Requirements for suppliers"
- **Choices offered in lists:** "No category", "… - price …%, quality …%, delivery …%, terms …%"

**When there is nothing to show**

- No active suppliers found: Approve a pending supplier or add one under Suppliers.

**Notes on the page**

- Fix these before publishing: ($errors->all() as $e)…

**What each field must hold**

- `f.title: required|string|min:4|max:160`
- `f.type: required|in:invited,public`
- `f.category_id: nullable|exists:categories,id`
- `f.currency: required|in:`
- `f.budget: nullable`
- `f.deadline_at: required|date|after:now`
- `f.required_by: nullable|date|after_or_equal:`
- `f.delivery_location: nullable|string|max:190`
- `f.payment_terms: nullable|string|max:60`
- `f.scoring_preset: required|in:`
- `items: required|array|min:1`
- `items.*.name: required|string|min:2|max:190`
- `items.*.quantity: required`
- `items.*.unit: required|string|max:20`
- `items.*.target_price: nullable`
- `suppliers: required|array|min:1`

### Compare quotations

- **Address:** `/rfqs/{number}/compare`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Quotations (view)
- **Table columns:** "… item… · … supplier…Weighting: …", "($r['rank'] === 1)Best value ($lowest && $lowest->id === $q->id)Lowest price (in_array($q->status, ['won', 'lost'])) ($r['complete'])Partial · …/… …No city · quoted … … ($canAward) ($r['complete'] && ! $q->isExpired())Selected / Select for award Expired, cannot be awarded / Incomplete, cannot be awarded alone", "…… …", "Total excl. tax", "Against budget", "Delivery", "Payment terms", "Currency", "Valid until", "Supplier rating", "Weighted scoreprice · quality · delivery · terms"
- **Buttons:** "Close round …", "Best and final", "Reverse auction", "Watch auction / Auction result", "Scenarios", "Open RFQ", "Back to the request", "($shown) …", "Selected / Select for award", "Award item by item", "Not yet", "Award and create order", "Award and create orders", "Cancel", "Open the round", "Start now"
- **Sections on the page:** "Or award item by item - Each item to its cheapest supplier ·"
- **Fields:** "Why this supplier", "Note", "Deadline", "Message to suppliers", "Length in minutes", "Smallest step, %"
- **Choices offered in lists:** "All suppliers (scroll sideways)"

**Windows and side panels**

- Window "Award this request?" - Fields: "Why this supplier", "Note" - Buttons: "Not yet", "Award and create order"
- Window "Award item by item?" - Opened with: "Award item by item" - Buttons: "Not yet", "Award and create orders"
- Window "Ask for best and final offers" - Opened with: "Best and final" - Fields: "Deadline", "Message to suppliers" - Buttons: "Cancel", "Open the round"
- Window "Start a reverse auction" - Opened with: "Reverse auction" - Fields: "Length in minutes", "Smallest step, %" - Buttons: "Cancel", "Start now"

**When there is nothing to show**

- No quotations to compare: Quotations appear here once suppliers submit them.

**Questions the page asks before an action**

- Close the best-and-final round now?

**Notes on the page**

- Best-and-final round … is open until …. Suppliers may still lower their prices; awarding waits until it ends.
- … best-and-final round… held. The prices below are the final ones.
- This request is awarded. The comparison is shown as it stood.
- Not ready to award: …
- This is not the lowest complete quotation (…: …). Explain the choice.

### Requests for information

Ask suppliers questions before you write a request for quotation: capability, lead times, certificates. … Questions from the buyer. Your answers help them decide who to invite to quote.

**Information requests.** Questions to suppliers before prices are asked.

**What you can do here**

- Buyer: create a request with questions and choose suppliers
- Supplier: answer
- Buyer: compare the answers

Questions to suppliers before prices are asked.

- **Address:** `/rfis`
- **Where to find it:** Administrator: Source > Information requests; Buyer: Sourcing > Information requests; Supplier: Company > Information requests
- **Permission area:** RFQs (view)
- **Table columns:** "Reference", "Title", "Status", "Deadline", "Answers / Your answer"
- **Search box:** "Search reference or title"
- **Buttons:** "New information request"

**When there is nothing to show**

- No information requests yet: Use one to learn about the market before asking for prices. … When a buyer asks your company a question, it appears here.

### Edit  … New information request

Write the questions, choose who to ask and set a deadline.

- **Address:** `/rfis/create`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (create)
- **Buttons:** "Discard", "Add question", "Remove question …", "Save draft", "Send to suppliers"
- **Sections on the page:** "Request", "Questions - Every supplier answers all of them", "Suppliers to ask"
- **Fields:** "Title", "Answer by", "Background"

**When there is nothing to show**

- No active suppliers: Approve a supplier first.

### Information request

- **Address:** `/rfis/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (view)
- **Table columns:** "Question", "…answered …"
- **Buttons:** "Edit", "Send to suppliers", "Close now", "Open …", "Create RFQ from answers", "Send changed answers / Send answers"
- **Sections on the page:** "Background", "Questions", "Your answers - Sent  … Answer every question"

**Questions the page asks before an action**

- Close this information request? Suppliers can no longer answer.

**Notes on the page**

- This information request is closed.

### Edit  … New information request

Write the questions, choose who to ask and set a deadline.

- **Address:** `/rfis/{number}/edit`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** RFQs (edit)
- **Buttons:** "Discard", "Add question", "Remove question …", "Save draft", "Send to suppliers"
- **Sections on the page:** "Request", "Questions - Every supplier answers all of them", "Suppliers to ask"
- **Fields:** "Title", "Answer by", "Background"

**When there is nothing to show**

- No active suppliers: Approve a supplier first.

### Reverse auction

- **Address:** `/rfqs/{number}/auction`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Quotations (view)
- **Table columns:** "Rank", "Supplier", "Opening", "Current", "Change", "Bids"
- **Buttons:** "End now", "Compare quotations", "Place bid"
- **Sections on the page:** "Standing - Best total first", "Lower your total - You see your own rank, never the other prices … The auction has ended", "Latest bids … Your bids"
- **Fields:** "New total for the whole quotation"

**Questions the page asks before an action**

- End the auction now? The current totals become final.

**Notes on the page**

- Your final total of … is recorded on your quotation. You finished in position … of …. The buyer decides the award.
- Your company did not take part in this auction.

### Award scenarios

- **Address:** `/rfqs/{number}/scenarios`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Quotations (view)
- **Table columns:** "Item", "Quantity", "Cheapest supplier", "Unit price", "Line total"
- **Buttons:** "Open comparison"
- **Sections on the page:** "Cheapest supplier for each item"

**When there is nothing to show**

- Nothing to compare yet: Scenarios need at least one complete, valid quotation.

**Notes on the page**

- Item-by-item award is not possible here: …

## How to

### From a request for quotation to an award

The buyer asks several suppliers for prices, compares the answers on equal terms and awards the request.

1. **Buyer:** Create the request with New RFQ: title, category, deadline, items with quantities and units. Add the suppliers to invite. The category suggests suitable suppliers.
2. **Buyer:** Publish the request. Status changes from Draft to Open and every invited supplier gets a notification and an email.
3. **Supplier:** Open Invitations & quotes, open the request, enter a unit price for each item, delivery time and notes, and submit the quotation. A submitted quotation can be changed or withdrawn until the deadline.
4. **Supplier:** Ask a question on the request if something is unclear. The buyer answers on the Questions tab.
5. **System:** Suppliers who have not answered are reminded before the deadline. At the deadline the request closes.
6. **Buyer:** Open Compare quotations. Every quotation is shown side by side, item by item, with the lowest price marked and a weighted score.
7. **Buyer:** Optionally run a best-and-final-offer round or a reverse auction to improve prices, or look at award scenarios (one supplier, or the cheapest split by item).
8. **Buyer:** Award the request to one supplier, or split it by item. The winning quotation becomes Won, the others Not selected, and a draft purchase order is created for each winner.

**Good to know**

- Sealed quotations: when sealing is on, prices stay hidden from the buyer until quoting has closed.
- A request with fewer than two quotations is flagged as a risk in RFQ monitoring.
- The time allowed between closing and award is tracked in the SLA tracker.
- The Audit pack button on a request downloads everything about it in one file: the need, invited suppliers, quotations, the award, orders, receipts and invoices.

### Asking suppliers for information first

Before asking for prices you can ask suppliers questions: what they can supply, lead times, certificates.

1. **Buyer:** Open Information requests and create one with your questions and the suppliers to ask.
2. **Supplier:** Open the information request and answer the questions.
3. **Buyer:** Read the answers side by side and decide who to invite to the request for quotation.

### Cancel this request?

1. Open Rfqs Show.
2. Choose "Cancel request".
3. Fill in: Reason.
4. Choose "Cancel request" to finish.

### Request a field assessment

1. Open Rfqs Show.
2. Choose "Request".
3. Fill in: Supplier, Title, Due.
4. Choose "Request assessment" to finish.

### Invite a supplier

1. Open Rfqs Show.
2. Choose "Invite supplier".
3. Fill in: Supplier.
4. Choose "Invite" to finish.

### Open this request again?

1. Open Rfqs Show.
2. Choose "Open again".
3. Fill in: New deadline, Reason.
4. Choose "Open again" to finish.

### Assign to another buyer

1. Open Rfqs Show.
2. Choose "Assign to another buyer".
3. Fill in: Buyer.
4. Choose "Assign" to finish.

### Adjust a quotation total

1. Open Rfqs Show.
2. Choose "Adjust a quotation".
3. Fill in: Quotation, Agreed total, Reason.
4. Choose "Adjust total" to finish.

### Award this request?

1. Open Compare quotations.
2. Fill in: Why this supplier, Note.
3. Choose "Award and create order" to finish.

### Ask for best and final offers

1. Open Compare quotations.
2. Choose "Best and final".
3. Fill in: Deadline, Message to suppliers.
4. Choose "Open the round" to finish.

### Start a reverse auction

1. Open Compare quotations.
2. Choose "Reverse auction".
3. Fill in: Length in minutes, Smallest step, %.
4. Choose "Start now" to finish.

## Statuses

**Request for quotation**

- **Draft**: Being prepared. Suppliers cannot see it.
- **Open**: Published. Suppliers can quote until the deadline.
- **Closed**: Quoting has ended. Ready to compare and award.
- **Awarded**: A supplier was chosen and an order created.
- **Cancelled**: Stopped. No award.

Code in the system: `accepted`, `answered`, `awarded`, `cancelled`, `closed`, `draft`, `open`, `pending`

## Rules the system enforces

- Only a draft request can be edited.
- Only a draft request can be published.
- Only an open request can be closed to quotations.
- This request can no longer be cancelled.
- Give a short reason for cancelling.
- Only a draft can be edited.
- Give the information request a title.
- This information request was already sent.
- Add at least one question.
- Choose at least one active supplier.
- Set a deadline in the future.
- Your company was not asked.
- This information request is closed.
- Your supplier account is not active.
- Answer every question. Question
- Only an open information request can be closed.
- Send the information request first.
- A request for quotation was already created from this information request.
- No supplier has answered yet.
- Reminders can only be sent while the request is open.
- Suppliers were reminded
- Every invited supplier has already quoted or declined.
- This supplier is not invited to the request.
- This supplier declined the invitation.
- This supplier has already quoted.
- This supplier was reminded less than 12 hours ago.
- Only the buyer of this request can invite suppliers.
- Suppliers can be invited while the request is a draft or open.
- Choose an active supplier.
- … is already invited.
- Only an administrator can change the request type.
- Choose a request type.
- The type can be changed while the request is a draft or open.
- Only an administrator can change this.
- This request is finished.
- Only a closed request that is not awarded can be opened again.
- This request already had a best-and-final round or an auction and cannot be opened again.
- The new deadline must be in the future.
- Choose an active buyer.
- … already owns this request.
- Prices can only be adjusted on a submitted quotation of a closed request that is not yet awarded.
- The target total is not a valid amount.
- Enter the target total.
- The target is the same as the current total.
- The target is less than half of the original quotation. Ask the supplier to send a revised quotation instead.
- Only an administrator can do this.
- Give a reason of at least 10 characters. It is stored in the activity log.
- Only an active supplier can ask a question.
- Questions can only be asked while the request is open.
- Your company is not taking part in this request.
- Write the question in at least 10 characters.
- Only the buyer of this request can answer.
- Write an answer.
- Only the buyer of this request can add files to it.
- Files can be added while the request is a draft or open.
- Only the supplier that owns this quotation can add files to it.
- Files can be added until the quotation deadline.
- There are already
- This file can no longer be removed by you.

## Messages you may see

- Reminder sent to … supplier(s).
- Choose a quotation.
- Field assessment … requested.
- Reminder sent to ….
- … invited.
- This change is not possible from

## FAQ

Q: Where do I find Requests & information requests?
A: Administrator: menu Source > RFQs. Buyer: menu Sourcing > My RFQs. Administrator: menu Source > Information requests. Buyer: menu Sourcing > Information requests. Supplier: menu Company > Information requests.

Q: Who has the "view" permission in Requests & information requests?
A: Administrator, Buyer, Supplier.

Q: Who has the "create" permission in Requests & information requests?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Requests & information requests?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Requests & information requests?
A: Administrator.

Q: What can I do on the Requests for quotation … My RFQs page?
A: You can use these buttons: "New RFQ", "Export", "Send reminder", "Close quoting".

Q: What does the Requests for quotation … My RFQs list show?
A: Its columns are: "Reference", "Title", "Buyer", "Type", "Status", "Deadline", "Items", "Quotes", "Created".

Q: What can I do on the Edit  … Create RFQ page?
A: You can use these buttons: "Discard", "($step > $n) … …", "Add item", "Remove item …", "Back", "Save draft", "Continue", "Publish and notify suppliers".

Q: What does the Edit  … Create RFQ list show?
A: Its columns are: "#", "Item", "Quantity", "Unit", "Target unit price", "Target price".

Q: What can I do on the Rfqs Show page?
A: You can use these buttons: "PDF", "Discuss", "Edit", "Close quoting", "Audit pack", "Compare and award / View comparison", "Summarise", "Cancel request", "More actions", "Duplicate as draft", "Assign to another buyer", "Open again", "Adjust a quotation", "Remind suppliers", "Publish", "Compare quotations", "Open …", "Request", "Questions & answers ($openQuestions)… open", "Live auction / Auction result", "Start reverse auction", "Ask for best and final offers", "Award scenarios", "Sealed bids: on / Seal bids until deadline", "Summarise quotations", "View all", "Excel", "Invite supplier", "Remind", "Compare side by side", "Accept", "Apply adjusted prices", "Answer", "Upload", "Download", "Remove …", "Keep it open", "Keep the request", "Cancel", "Request assessment", "Invite", "Assign", "Adjust total".

Q: What does the Rfqs Show list show?
A: Its columns are: "#", "Item", "Quantity", "Unit", "Target unit price", "Estimated total", "Supplier", "Contact", "Invitation", "Rating", "On-time", "Qty", "Unit price", "Total".

Q: How do I use "Cancel this request?"?
A: 1) Open Rfqs Show. 2) Choose "Cancel request". 3) Fill in: Reason. 4) Choose "Cancel request" to finish.

Q: How do I use "Request a field assessment"?
A: 1) Open Rfqs Show. 2) Choose "Request". 3) Fill in: Supplier, Title, Due. 4) Choose "Request assessment" to finish.

Q: How do I use "Invite a supplier"?
A: 1) Open Rfqs Show. 2) Choose "Invite supplier". 3) Fill in: Supplier. 4) Choose "Invite" to finish.

Q: How do I use "Open this request again?"?
A: 1) Open Rfqs Show. 2) Choose "Open again". 3) Fill in: New deadline, Reason. 4) Choose "Open again" to finish.

Q: How do I use "Assign to another buyer"?
A: 1) Open Rfqs Show. 2) Choose "Assign to another buyer". 3) Fill in: Buyer. 4) Choose "Assign" to finish.

Q: How do I use "Adjust a quotation total"?
A: 1) Open Rfqs Show. 2) Choose "Adjust a quotation". 3) Fill in: Quotation, Agreed total, Reason. 4) Choose "Adjust total" to finish.

Q: What can I do on the Edit  … Create RFQ page?
A: You can use these buttons: "Discard", "($step > $n) … …", "Add item", "Remove item …", "Back", "Save draft", "Continue", "Publish and notify suppliers".

Q: What does the Edit  … Create RFQ list show?
A: Its columns are: "#", "Item", "Quantity", "Unit", "Target unit price", "Target price".

Q: What can I do on the Compare quotations page?
A: You can use these buttons: "Close round …", "Best and final", "Reverse auction", "Watch auction / Auction result", "Scenarios", "Open RFQ", "Back to the request", "($shown) …", "Selected / Select for award", "Award item by item", "Not yet", "Award and create order", "Award and create orders", "Cancel", "Open the round", "Start now".

Q: What does the Compare quotations list show?
A: Its columns are: "… item… · … supplier…Weighting: …", "($r['rank'] === 1)Best value ($lowest && $lowest->id === $q->id)Lowest price (in_array($q->status, ['won', 'lost'])) ($r['complete'])Partial · …/… …No city · quoted … … ($canAward) ($r['complete'] && ! $q->isExpired())Selected / Select for award Expired, cannot be awarded / Incomplete, cannot be awarded alone", "…… …", "Total excl. tax", "Against budget", "Delivery", "Payment terms", "Currency", "Valid until", "Supplier rating", "Weighted scoreprice · quality · delivery · terms".

Q: How do I use "Award this request?"?
A: 1) Open Compare quotations. 2) Fill in: Why this supplier, Note. 3) Choose "Award and create order" to finish.

Q: How do I use "Ask for best and final offers"?
A: 1) Open Compare quotations. 2) Choose "Best and final". 3) Fill in: Deadline, Message to suppliers. 4) Choose "Open the round" to finish.

Q: How do I use "Start a reverse auction"?
A: 1) Open Compare quotations. 2) Choose "Reverse auction". 3) Fill in: Length in minutes, Smallest step, %. 4) Choose "Start now" to finish.

Q: What can I do on the Requests for information page?
A: You can use these buttons: "New information request".

Q: What does the Requests for information list show?
A: Its columns are: "Reference", "Title", "Status", "Deadline", "Answers / Your answer".

Q: What can I do on the Edit  … New information request page?
A: You can use these buttons: "Discard", "Add question", "Remove question …", "Save draft", "Send to suppliers".

Q: What can I do on the Information request page?
A: You can use these buttons: "Edit", "Send to suppliers", "Close now", "Open …", "Create RFQ from answers", "Send changed answers / Send answers".

Q: What does the Information request list show?
A: Its columns are: "Question", "…answered …".

Q: What can I do on the Edit  … New information request page?
A: You can use these buttons: "Discard", "Add question", "Remove question …", "Save draft", "Send to suppliers".

Q: What can I do on the Reverse auction page?
A: You can use these buttons: "End now", "Compare quotations", "Place bid".

Q: What does the Reverse auction list show?
A: Its columns are: "Rank", "Supplier", "Opening", "Current", "Change", "Bids".

Q: What can I do on the Award scenarios page?
A: You can use these buttons: "Open comparison".

Q: What does the Award scenarios list show?
A: Its columns are: "Item", "Quantity", "Cheapest supplier", "Unit price", "Line total".

Q: What does the status "Draft" mean for a request for quotation?
A: Being prepared. Suppliers cannot see it.

Q: What does the status "Open" mean for a request for quotation?
A: Published. Suppliers can quote until the deadline.

Q: What does the status "Closed" mean for a request for quotation?
A: Quoting has ended. Ready to compare and award.

Q: What does the status "Awarded" mean for a request for quotation?
A: A supplier was chosen and an order created.

Q: What does the status "Cancelled" mean for a request for quotation?
A: Stopped. No award.

Q: I cannot award the request.
A: Award becomes possible after quoting has closed. Wait for the deadline or close quoting, then open Compare quotations.

Q: I changed my quotation by mistake.
A: You can change or withdraw a quotation until the deadline. After the deadline, write to the buyer in Messages.

Q: Why does the system refuse an action in Requests & information requests?
A: It refuses when a rule is broken. The messages are: Only a draft request can be edited. | Only a draft request can be published. | Only an open request can be closed to quotations. | This request can no longer be cancelled. | Give a short reason for cancelling. | Only a draft can be edited. | Give the information request a title. | This information request was already sent. | Add at least one question. | Choose at least one active supplier. | Set a deadline in the future. | Your company was not asked.
