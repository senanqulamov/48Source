# Invoices & receipts

Invoices checked against the order and what was received, and all goods receipts.

- **Module:** Finance
- **Permission area:** Invoices & receipts

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | yes |
| Supplier | yes | yes | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Invoices & receipts

Invoices you sent and how they were checked. … Every invoice is checked against the order and what was received before it can be paid.

Invoices checked against the order and what was received, and all goods receipts.

**What you can do here**

- See match status: Matched or Does not match, with the reason
- Buyer: approve for payment, reject, mark as paid
- Supplier: follow your invoices
- Receipts tab: every goods receipt

Invoices checked against the order and what was received, and all goods receipts.

- **Address:** `/invoices`
- **Where to find it:** Administrator: Finance > Invoices & receipts; Buyer: Finance > Invoices & receipts; Supplier: Company > Invoices
- **Permission area:** Invoices & receipts (view)
- **Tabs:** "Invoices", "Goods receipts"
- **Figures at the top:** "Ready to pay", "Paid", "Deliveries awaited"
- **Table columns:** "Reference", "Order / Supplier", "Match", "Amount", "Invoice date", "Due", "Receipt", "Order", "Received on", "Recorded by", "Lines", "Note"
- **Search box:** "Search invoice, order or supplier"
- **Buttons:** "Open purchase orders"

**When there is nothing to show**

- No invoices yet: Send an invoice from a purchase order once goods are delivered. … Invoices appear here when suppliers send them on an order.
- No goods receipts yet: Receipts are recorded on a purchase order when goods arrive.

### Invoice 

- **Address:** `/invoices/{number}`
- **Where to find it:** Not in the menu: opened from another page
- **Permission area:** Invoices & receipts (view)
- **Table columns:** "Credit note", "Reason", "Credit", "Status", "Item", "Ordered", "Received", "Invoiced before", "This invoice", "Order price", "Invoice price", "Line total", "Check"
- **Buttons:** "PDF", "Request credit note / Send credit note", "Match again", "Reject", "Approve for payment", "Mark as paid", "Open …", "Not yet", "Keep it", "Reject invoice"
- **Sections on the page:** "Credit notes - To pay:", "Three-way match - Order, receipt and invoice side by side"
- **Fields:** "Note", "Reason"

**Windows and side panels**

- Window "Approve for payment?" - Opened with: "Approve for payment" - Fields: "Note" - Buttons: "Not yet", "Approve for payment"
- Window "Reject this invoice?" - Opened with: "Reject" - Fields: "Reason" - Buttons: "Keep it", "Reject invoice"

**Questions the page asks before an action**

- Mark invoice … as paid?

**Notes on the page**

- Rejected by … on …. …
- Differences found by the three-way match ($inv->issues as $issue)…
- Approval note: …
- This invoice does not match. Approving it anyway needs a reason, which is recorded.

## How to

### From an invoice to payment

An invoice is checked automatically against the order and against what was received. This is the three-way match.

1. **Supplier:** Open the delivered order and choose to invoice it. Enter your invoice number, the date, and the quantity and price for each line.
2. **System:** The invoice is compared with the order price and with the received quantity. If everything agrees the status is Matched. If not, it is Does not match and the differing lines are listed.
3. **Buyer:** Open the invoice. Approve it for payment, or reject it with a reason so the supplier can send a corrected one.
4. **Buyer:** When the money has been sent, choose Mark as paid.
5. **Administrator:** Export approved invoices and orders for your accounting system from Accounting export.

**Good to know**

- Approved invoices can be paid together in a payment run.
- The tax on an invoice line comes from the order line. The supplier does not type it.
- An approved invoice is flagged 3 days before it is due.
- Invoices and receipts are on the same page, in two tabs.

### Approve for payment?

1. Open Invoice .
2. Choose "Approve for payment".
3. Fill in: Note.
4. Choose "Approve for payment" to finish.

### Reject this invoice?

1. Open Invoice .
2. Choose "Reject".
3. Fill in: Reason.
4. Choose "Reject invoice" to finish.

## Statuses

**Invoice**

- **Submitted**: Received, being checked.
- **Matched**: Agrees with the order and the receipt.
- **Does not match**: Price or quantity differs.
- **Approved for payment**: Accepted by the buyer.
- **Paid**: Payment recorded.
- **Rejected**: Refused, with a reason.

Code in the system: `approved`, `paid`, `requested`

## Rules the system enforces

- Only the supplier of this order can send an invoice for it.
- An invoice can be sent once the order is acknowledged.
- Enter your invoice number.
- Invoice number … was already sent. Each invoice number can be used once.
- The invoice date must be today or earlier.
- The due date cannot be before the invoice date.
- The quantity or price for "…" is not a number.
- "…" needs a quantity and a unit price above zero.
- Invoice at least one item.
- Only an invoice that is still being checked can be matched again.
- This invoice was already decided.
- This invoice does not match. To approve it anyway, explain why in at least 15 characters.
- Tell the supplier why, in at least 10 characters.
- Only an approved invoice can be marked as paid.
- Only the buyer of this order can decide on its invoices.
- Only the buyer or the supplier of this invoice can raise a credit note.
- Your role cannot raise a credit note.
- A rejected invoice is not paid, so there is nothing to credit.
- Say what the credit note is for, in at least 10 characters.
- Give the number of your credit note.
- A quantity or price for "…" is not a number.
- "…": credit between 0 and
- "…": the price to credit is above zero and not above
- "…": together with earlier credit notes this is more than the line was invoiced for.
- Enter a quantity to credit on at least one line.
- Only the supplier can send its credit note.
- This credit note was already sent.
- The date of the credit note cannot be in the future.
- Only the buyer of this order can apply a credit note.
- You cannot cancel this credit note.
- This credit note was already decided.
- Give a short reason for cancelling.

## FAQ

Q: Where do I find Invoices & receipts?
A: Administrator: menu Finance > Invoices & receipts. Buyer: menu Finance > Invoices & receipts. Supplier: menu Company > Invoices.

Q: Who has the "view" permission in Invoices & receipts?
A: Administrator, Buyer, Supplier.

Q: Who has the "create" permission in Invoices & receipts?
A: Administrator, Buyer, Supplier.

Q: Who has the "edit" permission in Invoices & receipts?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Invoices & receipts?
A: Administrator, Buyer.

Q: What can I do on the Invoices & receipts page?
A: You can use these buttons: "Open purchase orders".

Q: What does the Invoices & receipts list show?
A: Its columns are: "Reference", "Order / Supplier", "Match", "Amount", "Invoice date", "Due", "Receipt", "Order", "Received on", "Recorded by", "Lines", "Note".

Q: What can I do on the Invoice  page?
A: You can use these buttons: "PDF", "Request credit note / Send credit note", "Match again", "Reject", "Approve for payment", "Mark as paid", "Open …", "Not yet", "Keep it", "Reject invoice".

Q: What does the Invoice  list show?
A: Its columns are: "Credit note", "Reason", "Credit", "Status", "Item", "Ordered", "Received", "Invoiced before", "This invoice", "Order price", "Invoice price", "Line total", "Check".

Q: How do I use "Approve for payment?"?
A: 1) Open Invoice . 2) Choose "Approve for payment". 3) Fill in: Note. 4) Choose "Approve for payment" to finish.

Q: How do I use "Reject this invoice?"?
A: 1) Open Invoice . 2) Choose "Reject". 3) Fill in: Reason. 4) Choose "Reject invoice" to finish.

Q: What does the status "Submitted" mean for a invoice?
A: Received, being checked.

Q: What does the status "Matched" mean for a invoice?
A: Agrees with the order and the receipt.

Q: What does the status "Does not match" mean for a invoice?
A: Price or quantity differs.

Q: What does the status "Approved for payment" mean for a invoice?
A: Accepted by the buyer.

Q: What does the status "Paid" mean for a invoice?
A: Payment recorded.

Q: What does the status "Rejected" mean for a invoice?
A: Refused, with a reason.

Q: The invoice says "Does not match".
A: The invoice price differs from the order price, or the invoiced quantity is more than was received. The invoice page lists the lines. The buyer can reject it so the supplier sends a corrected invoice.

Q: Why does the system refuse an action in Invoices & receipts?
A: It refuses when a rule is broken. The messages are: Only the supplier of this order can send an invoice for it. | An invoice can be sent once the order is acknowledged. | Enter your invoice number. | Invoice number … was already sent. Each invoice number can be used once. | The invoice date must be today or earlier. | The due date cannot be before the invoice date. | The quantity or price for "…" is not a number. | "…" needs a quantity and a unit price above zero. | Invoice at least one item. | Only an invoice that is still being checked can be matched again. | This invoice was already decided. | This invoice does not match. To approve it anyway, explain why in at least 15 characters.
