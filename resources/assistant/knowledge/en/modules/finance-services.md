# Service acceptance

Acceptance acts for service lines of orders, and credit notes that reduce invoices.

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

### Service acceptance and credit notes

Services are not counted at a gate. The supplier reports the work done, the buyer accepts all or part of it, and only the accepted work can be invoiced. Credit notes correct invoices that were too high.

**Services & credit notes.** Acceptance acts for service lines of orders, and credit notes that reduce invoices.

**What you can do here**

- Supplier: submit an acceptance act for work done
- Buyer: accept or reject an act
- Record a credit note against an invoice
- Export both lists

**Tip:** An accepted act counts as received, like a goods receipt.

Work done on service orders, accepted in full or in part, and credit notes that correct invoices.

- **Address:** `/services`
- **Where to find it:** Administrator: Finance > Service acceptance; Buyer: Finance > Service acceptance; Supplier: Company > Service acceptance
- **Permission area:** Invoices & receipts (view)
- **Tabs:** "Acceptance acts"
- **Figures at the top:** "Waiting for acceptance", "Accepted this month", "Open credit notes (not yet applied)", "Credited this year (taken off invoices)"
- **Table columns:** "Act", "Service", "Order", "Period", "Reported", "Accepted", "Status", "Credit note", "Reason", "Corrects invoice", "Amount", "Date", "Ordered", "Accepted so far", "Waiting", "Done now / Accept now", "Line", "Invoiced", "Price", "Quantity to credit", "Price to credit", "Quantity", "Credit"
- **Search box:** "Search act, order or supplier", "Search note, invoice or supplier"
- **Buttons:** "Send credit note / Request credit note", "Report work done / Record acceptance", "Cancel", "Report / Record as accepted", "Reject", "Accept", "Send to the buyer / Request from the supplier", "Send to the buyer", "Cancel credit note", "Apply to the invoice"
- **Fields:** "Order", "Period from", "Period to", "What was done", "Signed act or timesheet", "Note for the supplier", "Invoice to correct", "Reason", "Number of your credit note", "Date", "Reason, when you cancel"
- **Choices offered in lists:** "Choose an order", "… - …", "Choose an invoice", "… - … (…)"

**Windows and side panels**

- Window "Report work done … Record acceptance" - Fields: "Order", "Period from", "Period to", "What was done", "Signed act or timesheet" - Buttons: "Cancel", "Report / Record as accepted"
- Window "Send credit note … Request credit note" - Fields: "Invoice to correct", "Reason", "Number of your credit note", "Date" - Buttons: "Cancel", "Send to the buyer / Request from the supplier"

**When there is nothing to show**

- No acceptance acts yet: An order line marked as a service is accepted here instead of being received as goods.
- No credit notes yet: A credit note corrects an invoice that was too high and reduces what is paid.

**Notes on the page**

- To take back goods, credit the quantity at the invoiced price. To correct a price, credit the whole quantity at the difference. A credit note reduces what is paid; it does not reopen the order.

**What each field must hold**

- `file: nullable|file|mimes:`

## How to

### Report work done … Record acceptance

1. Open Service acceptance and credit notes (Finance > Service acceptance).
2. Fill in: Order, Period from, Period to, What was done, Signed act or timesheet.
3. Choose "Report / Record as accepted" to finish.

### Send credit note … Request credit note

1. Open Service acceptance and credit notes (Finance > Service acceptance).
2. Fill in: Invoice to correct, Reason, Number of your credit note, Date.
3. Choose "Send to the buyer / Request from the supplier" to finish.

## Statuses

Code in the system: `partly`, `submitted`

## Rules the system enforces

- Only the supplier or the buyer of this order can report work done.
- Your role cannot report work done.
- Work can be reported once the supplier has acknowledged the order and before it is fully invoiced.
- The period ends before it starts.
- The period cannot end in the future: report work that is done.
- Attach a PDF, JPG or PNG file of up to
- The quantity for "…" is not a number.
- The quantity for "…" cannot be negative.
- "…": only
- Enter the work done for at least one service line.
- Only the buyer of this order can accept the work.
- This act was already decided.
- The accepted quantity for "…" is not a number.
- "…": accept between 0 and
- Nothing is accepted. Reject the act instead and say why.
- Tell the supplier why not everything is accepted, in at least 10 characters.
- Only the buyer of this order can decide on the work.
- Tell the supplier why, in at least 10 characters.

## Messages you may see

- Choose the order the work belongs to.
- Choose the invoice to correct.

## FAQ

Q: Where do I find Service acceptance?
A: Administrator: menu Finance > Service acceptance. Buyer: menu Finance > Service acceptance. Supplier: menu Company > Service acceptance.

Q: Who has the "view" permission in Service acceptance?
A: Administrator, Buyer, Supplier.

Q: Who has the "create" permission in Service acceptance?
A: Administrator, Buyer, Supplier.

Q: Who has the "edit" permission in Service acceptance?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Service acceptance?
A: Administrator, Buyer.

Q: What can I do on the Service acceptance and credit notes page?
A: You can use these buttons: "Send credit note / Request credit note", "Report work done / Record acceptance", "Cancel", "Report / Record as accepted", "Reject", "Accept", "Send to the buyer / Request from the supplier", "Send to the buyer", "Cancel credit note", "Apply to the invoice".

Q: What does the Service acceptance and credit notes list show?
A: Its columns are: "Act", "Service", "Order", "Period", "Reported", "Accepted", "Status", "Credit note", "Reason", "Corrects invoice", "Amount", "Date", "Ordered", "Accepted so far", "Waiting", "Done now / Accept now", "Line", "Invoiced", "Price", "Quantity to credit", "Price to credit", "Quantity", "Credit".

Q: How do I use "Report work done … Record acceptance"?
A: 1) Open Service acceptance and credit notes (Finance > Service acceptance). 2) Fill in: Order, Period from, Period to, What was done, Signed act or timesheet. 3) Choose "Report / Record as accepted" to finish.

Q: How do I use "Send credit note … Request credit note"?
A: 1) Open Service acceptance and credit notes (Finance > Service acceptance). 2) Fill in: Invoice to correct, Reason, Number of your credit note, Date. 3) Choose "Send to the buyer / Request from the supplier" to finish.

Q: Why does the system refuse an action in Service acceptance?
A: It refuses when a rule is broken. The messages are: Only the supplier or the buyer of this order can report work done. | Your role cannot report work done. | Work can be reported once the supplier has acknowledged the order and before it is fully invoiced. | The period ends before it starts. | The period cannot end in the future: report work that is done. | Attach a PDF, JPG or PNG file of up to | The quantity for "…" is not a number. | The quantity for "…" cannot be negative. | "…": only | Enter the work done for at least one service line. | Only the buyer of this order can accept the work. | This act was already decided.
