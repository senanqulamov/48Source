# Purchase orders

All purchase orders with status and delivery date.

- **Module:** Orders & delivery
- **Permission area:** Purchase orders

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

### Purchase orders

Orders you have won. Acknowledge them, dispatch, then invoice. … An award becomes a purchase order. Issue it, then follow it to delivery and invoice.

All purchase orders with status and delivery date.

**What you can do here**

- Filter by status and supplier, sort and export
- Open an order to move it to its next step

**Tip:** Suppliers see only orders that were issued to them.

**Order page.** One order: items, totals, the progress line, receipts, invoices and history.

**What you can do here**

- Buyer: issue, record goods receipts, confirm delivery, cancel with a reason
- Supplier: acknowledge, mark as in transit, invoice
- Buyer: set tax code, cost centre, project and account per line with Tax and accounts
- Buyer: split a line into several delivery dates
- Print or save as PDF

**Tip:** Totals show net, tax and total payable when a tax code is set.

Purchase orders from awards. Follow each one from issue to delivery, record receipts and invoices.

- **Address:** `/orders`
- **Where to find it:** Administrator: Buy > Purchase orders; Buyer: Sourcing > Purchase orders; Supplier: Sourcing > Purchase orders
- **Permission area:** Purchase orders (view)
- **Table columns:** "Order", "Buyer / Supplier", "Related RFQ", "Contact / Buyer", "Amount", "Issued", "Delivery due", "Status"
- **Search box:** "Search order, request or …"
- **Buttons:** "Export"

**When there is nothing to show**

- No purchase orders yet: When you win a request, the order appears here. … Award a request to create the first order.

### Orders Show

- **Address:** `/orders/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Purchase orders (view)
- **Table columns:** "Item", "Quantity", "Received and invoiced", "Unit price", "Tax", "Net / Line total", "Due", "Arrived", "State", "Ordered", "Received", "Still to come", "Progress", "Accepted", "Rejected", "Tax code", "Cost centre", "Project", "Ledger account"
- **Buttons:** "PDF", "Message", "Discuss", "Make contract", "Cancel order", "Open …", "Tax and accounts", "Change delivery site", "Change / Split into deliveries", "Remove this delivery", "Add a delivery", "Remove the schedule", "Cancel", "Save schedule", "Record acceptance / Report work done", "Record receipt", "Send invoice", "Send", "Keep the order", "Copy to every line", "Save"
- **Sections on the page:** "Items", "Terms", "History", "Delivery schedule - One delivery on the delivery date", "Receipts and invoices - Goods received and the invoices checked against them"
- **Fields:** "Received on", "Note", "Your invoice number", "Invoice date", "Due date", "To  … To the buyer", "Reason"
- **Choices offered in lists:** "Keep", "… - …", "None"

**Windows and side panels**

- Window "Delivery schedule" - Buttons: "Remove this delivery", "Add a delivery", "Remove the schedule", "Cancel", "Save schedule"
- Window "Record a goods receipt" - Fields: "Received on", "Note" - Buttons: "Cancel", "Record receipt"
- Window "Send an invoice" - Fields: "Your invoice number", "Invoice date", "Due date" - Buttons: "Cancel", "Send invoice"
- Window "Message about …" - Opened with: "Message" - Fields: "To  … To the buyer" - Buttons: "Cancel", "Send"
- Window "Cancel this order?" - Opened with: "Cancel order" - Fields: "Reason" - Buttons: "Keep the order", "Cancel order"
- Window "Tax and account assignment" - Buttons: "Copy to every line", "Cancel", "Save"
- Window "Company and delivery site" - Buttons: "Cancel", "Save"

**Questions the page asks before an action**

- Start a draft framework contract with … from this order's items and prices?
- Remove the delivery schedule of this order?

**Notes on the page**

- The invoice is checked against the order prices and the quantities received. Differences are shown to the buyer.
- Nothing to choose from yet. An administrator adds tax codes, cost centres, projects and accounts under Finance, Tax & accounts.
- Cancelled. …
- A cost centre is required before this order can be issued. Missing on … line(s). Use "Tax and accounts" on the items card.
- An invoice was received for this order, so the tax code can no longer change. Cost centre, project and account can.

## How to

### From a purchase order to delivery

A purchase order moves through fixed steps. Each step belongs to one side.

1. **Buyer:** Open the draft order. Check items, delivery date and payment terms. Set tax and account assignment with the Tax and accounts button if your company uses them.
2. **Buyer:** Choose Issue to supplier. Until then the supplier cannot see the order.
3. **Supplier:** Choose Acknowledge order to confirm you accept it. The supplier is reminded if this takes too long.
4. **Supplier:** Choose Mark as in transit when the goods leave.
5. **Buyer:** Record a goods receipt for what actually arrived, line by line. Part deliveries are allowed. Then choose Confirm delivery.
6. **Supplier:** Send the invoice from the order, then the order becomes Invoiced.

**Good to know**

- An order can be cancelled with a reason while it is not yet delivered.
- The order can be printed or saved as a PDF from its page.
- When the delivery date has passed, the buyer and the supplier are told at once.
- A line can be split into several delivery dates with Split into deliveries. The supplier is reminded three days before each date, and the buyer is told when a date is missed.

### Record a goods receipt

1. Open Orders Show.
2. Fill in: Received on, Note.
3. Choose "Record receipt" to finish.

### Send an invoice

1. Open Orders Show.
2. Fill in: Your invoice number, Invoice date, Due date.
3. Choose "Send invoice" to finish.

### Message about …

1. Open Orders Show.
2. Choose "Message".
3. Fill in: To  … To the buyer.
4. Choose "Send" to finish.

### Cancel this order?

1. Open Orders Show.
2. Choose "Cancel order".
3. Fill in: Reason.
4. Choose "Cancel order" to finish.

## Statuses

**Purchase order**

- **Draft**: Created at award. Only the buyer sees it.
- **Issued**: Sent to the supplier.
- **Acknowledged**: Accepted by the supplier.
- **In transit**: Goods are on the way.
- **Delivered**: Delivery confirmed by the buyer.
- **Invoiced**: The supplier has invoiced it.
- **Cancelled**: Stopped, with a reason.

Code in the system: `acknowledged`, `delivered`, `draft`, `in_transit`, `invoiced`, `issued`

## Rules the system enforces

- You cannot move this order to its next step.
- Choose a cost centre before issuing the order. Missing on:
- You cannot cancel this order.
- An order can be cancelled only before the supplier acknowledges it.
- Give a short reason for cancelling.
- Goods can be received once the supplier has acknowledged the order and before it is invoiced.
- Only the buyer of this order or the keeper of its site can record a receipt.
- The receipt date cannot be in the future.
- A quantity for "…" is not a number.
- Quantities for "…" cannot be negative.
- "…" is a service. It is accepted with an acceptance act, not received as goods.
- "…": only
- Enter a received or rejected quantity for at least one item.
- You cannot change the delivery schedule of this order.
- Give every delivery of "…" a date and a quantity.
- Give every delivery of "…" a quantity above zero.
- The deliveries of "…" add up to

## Messages you may see

- Receipt … recorded.

## FAQ

Q: Where do I find Purchase orders?
A: Administrator: menu Buy > Purchase orders. Buyer: menu Sourcing > Purchase orders. Supplier: menu Sourcing > Purchase orders.

Q: Who has the "view" permission in Purchase orders?
A: Administrator, Buyer, Supplier.

Q: Who has the "create" permission in Purchase orders?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Purchase orders?
A: Administrator, Buyer, Supplier.

Q: Who has the "approve" permission in Purchase orders?
A: Administrator.

Q: What can I do on the Purchase orders page?
A: You can use these buttons: "Export".

Q: What does the Purchase orders list show?
A: Its columns are: "Order", "Buyer / Supplier", "Related RFQ", "Contact / Buyer", "Amount", "Issued", "Delivery due", "Status".

Q: What can I do on the Orders Show page?
A: You can use these buttons: "PDF", "Message", "Discuss", "Make contract", "Cancel order", "Open …", "Tax and accounts", "Change delivery site", "Change / Split into deliveries", "Remove this delivery", "Add a delivery", "Remove the schedule", "Cancel", "Save schedule", "Record acceptance / Report work done", "Record receipt", "Send invoice", "Send", "Keep the order", "Copy to every line", "Save".

Q: What does the Orders Show list show?
A: Its columns are: "Item", "Quantity", "Received and invoiced", "Unit price", "Tax", "Net / Line total", "Due", "Arrived", "State", "Ordered", "Received", "Still to come", "Progress", "Accepted", "Rejected", "Tax code", "Cost centre", "Project", "Ledger account".

Q: How do I use "Record a goods receipt"?
A: 1) Open Orders Show. 2) Fill in: Received on, Note. 3) Choose "Record receipt" to finish.

Q: How do I use "Send an invoice"?
A: 1) Open Orders Show. 2) Fill in: Your invoice number, Invoice date, Due date. 3) Choose "Send invoice" to finish.

Q: How do I use "Message about …"?
A: 1) Open Orders Show. 2) Choose "Message". 3) Fill in: To  … To the buyer. 4) Choose "Send" to finish.

Q: How do I use "Cancel this order?"?
A: 1) Open Orders Show. 2) Choose "Cancel order". 3) Fill in: Reason. 4) Choose "Cancel order" to finish.

Q: What does the status "Draft" mean for a purchase order?
A: Created at award. Only the buyer sees it.

Q: What does the status "Issued" mean for a purchase order?
A: Sent to the supplier.

Q: What does the status "Acknowledged" mean for a purchase order?
A: Accepted by the supplier.

Q: What does the status "In transit" mean for a purchase order?
A: Goods are on the way.

Q: What does the status "Delivered" mean for a purchase order?
A: Delivery confirmed by the buyer.

Q: What does the status "Invoiced" mean for a purchase order?
A: The supplier has invoiced it.

Q: What does the status "Cancelled" mean for a purchase order?
A: Stopped, with a reason.

Q: The supplier says they cannot see the order.
A: A draft order is visible only to the buyer. Open it and choose Issue to supplier.

Q: I cannot change the tax code on an order.
A: Once an invoice has arrived for the order the tax code is locked. Cost centre, project and account can still be changed.

Q: The order cannot be issued: a cost centre is missing.
A: Your company requires a cost centre on every line. Open the order, choose Tax and accounts and set it. "Apply to all lines" fills every line at once.

Q: How do I ship an order with a carrier?
A: Open Transportation, choose Create shipment, pick the inbound orders and a carrier, then Mark in transit and Mark delivered as the goods move. Record the freight cost on the shipment. On-time delivery and freight spend are shown at the top.

Q: Why does the system refuse an action in Purchase orders?
A: It refuses when a rule is broken. The messages are: You cannot move this order to its next step. | Choose a cost centre before issuing the order. Missing on: | You cannot cancel this order. | An order can be cancelled only before the supplier acknowledges it. | Give a short reason for cancelling. | Goods can be received once the supplier has acknowledged the order and before it is invoiced. | Only the buyer of this order or the keeper of its site can record a receipt. | The receipt date cannot be in the future. | A quantity for "…" is not a number. | Quantities for "…" cannot be negative. | "…" is a service. It is accepted with an acceptance act, not received as goods. | "…": only

Q: What happens to the goods after they are received?
A: They wait at the site they were delivered to. Two steps follow the receipt: Hand-over, where the keeper of the site gives the goods to the person who asked, and Confirmation, where that person confirms what they got. Both run beside the invoice, so finance does not wait for them. An order bought without a requisition, or an order of services only, has no hand-over.

Q: How do I hand goods over to the person who asked?
A: Open the order and press Hand over: next to your name in the Document flow, on the step Hand-over in the tab Process, or in the tab Receipts, hand-overs, invoices. Choose the person who asked or a colleague of the same department, type how much of each item you give now, and save. The rest stays at the site. The keeper of the site, the buyer and an administrator can do this.

Q: How do I confirm goods that were handed over to me?
A: You are told, and the step Confirm receipt comes to My work. Open it and press Confirm. If something is missing or damaged, write it in the note and choose Not right, send back: the goods count as being at the site again and the keeper is told why.

Q: Where do I see everything that waits at my site?
A: Open Purchase orders and choose At the site. The list shows every order with goods that are received and not handed over yet, or handed over and not confirmed: for whom, at which site, how much is handed over and whether the hand-over is late. Filter by Site to see one site only.

Q: What is the row of facts on a requisition, a request for quotation and an order?
A: It is the purchase at a glance, the same on every page of it: for whom, for what, who buys, the supplier, where it is delivered and the total. Press any part to open a drawer with the details and a button to the exact page. It shows only what exists at that stage: before the award there is no supplier and no order total, so it shows the sourcing and the budget instead.
