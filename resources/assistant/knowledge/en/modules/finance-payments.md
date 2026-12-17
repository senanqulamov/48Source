# Payment runs

Approved invoices paid together on one day.

- **Module:** Finance
- **Permission area:** Invoices & receipts

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | yes | yes | yes |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Payment runs

Approved invoices paid together on one day.

**What you can do here**

- Put a run together from approved invoices that are due
- Approve a run created by someone else
- Export the bank file and mark the run as paid
- Keep the bank account and early-payment discount of each supplier

**Tip:** The bank file is a CSV with supplier, account, amount and reference.

- **Address:** `/payment-runs`
- **Where to find it:** Administrator: Finance > Payment runs; Buyer: Finance > Payment runs
- **Permission area:** Invoices & receipts (view)
- **Tabs:** "Runs", "Payment details and discounts"
- **Table columns:** "Run", "Pay on", "Invoices", "Invoices total", "Discount", "To pay", "Status", "Created by", "Supplier", "Bank account", "Early-payment discount", "Supplier and invoice", "Amount", "Invoice", "Due", "Discount on this day"
- **Buttons:** "New payment run", "Edit", "Approve", "Bank file", "Mark as paid", "Cancel", "Create the run", "Save"
- **Sections on the page:** "Bank account and early-payment terms of each supplier - A discount is taken when the run is paid within the given number of days after the invoice date."
- **Fields:** "Pay on", "Invoices due by", "Currency", "Bank account", "Early-payment discount, %", "When paid within, days"

**Windows and side panels**

- Window "New payment run" - Fields: "Pay on", "Invoices due by", "Currency" - Buttons: "Cancel", "Create the run"
- Window "Payment details" - Fields: "Bank account", "Early-payment discount, %", "When paid within, days" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No payment run yet: A payment run collects approved invoices that are due, so they are paid in one go.
- No approved invoice is due: Change the date or the currency, or approve invoices first.

**Questions the page asks before an action**

- Mark … as paid? Every invoice in it becomes Paid.
- Cancel …? Its invoices can go into another run.

## How to

### Paying invoices in a payment run

Approved invoices are collected into one run, a second person approves it, and one bank file pays them together.

1. **Buyer:** Open Payment runs and choose New payment run. Pick the day of payment and the currency. The list shows the approved invoices that are due.
2. **Buyer:** Tick the invoices to pay and choose Create the run. An early-payment discount is taken off when the supplier offers one and the payment day is inside its term.
3. **Approver:** Open the run and choose Approve. The person who created a run cannot approve it.
4. **Buyer:** Choose Bank file and upload the file to your bank. Then choose Mark as paid: every invoice in the run becomes Paid.

**Good to know**

- A run can be cancelled while it is not paid. Its invoices can then go into another run.
- Bank accounts and early-payment terms of suppliers are kept on the second tab of Payment runs.

### New payment run

1. Open Payment runs (Finance > Payment runs).
2. Fill in: Pay on, Invoices due by, Currency.
3. Choose "Create the run" to finish.

### Payment details

1. Open Payment runs (Finance > Payment runs).
2. Fill in: Bank account, Early-payment discount, %, When paid within, days.
3. Choose "Save" to finish.

## Statuses

**Payment run**

- **Draft**: Put together and waiting for a second person to approve.
- **Approved**: Approved. Export the bank file and pay.
- **Paid**: Paid. Every invoice in it is Paid.
- **Cancelled**: Stopped. Its invoices are free for another run.

Code in the system: `approved`, `draft`, `paid`

## Rules the system enforces

- You cannot work with payment runs.
- Choose the day the run is paid.
- The payment day cannot be in the past.
- Choose at least one approved invoice.
- Only a draft run can be approved.
- A payment run is approved by someone other than the person who created it.
- A paid run cannot be cancelled.
- Approve the run before exporting the bank file.
- Only an approved run can be marked as paid.
- Give both the discount and the number of days, or neither.
- The discount is a percentage above 0 and up to 20, for example 2.
- The number of days is between 1 and 120.
- Choose an active currency as the base currency.
- The base currency needs no rate: it is always 1.
- Choose an active currency.
- Enter the rate as a number above zero with up to six decimals, for example 1.7.

## FAQ

Q: Where do I find Payment runs?
A: Administrator: menu Finance > Payment runs. Buyer: menu Finance > Payment runs.

Q: Who has the "view" permission in Payment runs?
A: Administrator, Buyer.

Q: Who has the "create" permission in Payment runs?
A: Administrator, Buyer.

Q: Who has the "edit" permission in Payment runs?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Payment runs?
A: Administrator, Buyer.

Q: What can I do on the Payment runs page?
A: You can use these buttons: "New payment run", "Edit", "Approve", "Bank file", "Mark as paid", "Cancel", "Create the run", "Save".

Q: What does the Payment runs list show?
A: Its columns are: "Run", "Pay on", "Invoices", "Invoices total", "Discount", "To pay", "Status", "Created by", "Supplier", "Bank account", "Early-payment discount", "Supplier and invoice", "Amount", "Invoice", "Due", "Discount on this day".

Q: How do I use "New payment run"?
A: 1) Open Payment runs (Finance > Payment runs). 2) Fill in: Pay on, Invoices due by, Currency. 3) Choose "Create the run" to finish.

Q: How do I use "Payment details"?
A: 1) Open Payment runs (Finance > Payment runs). 2) Fill in: Bank account, Early-payment discount, %, When paid within, days. 3) Choose "Save" to finish.

Q: What does the status "Draft" mean for a payment run?
A: Put together and waiting for a second person to approve.

Q: What does the status "Approved" mean for a payment run?
A: Approved. Export the bank file and pay.

Q: What does the status "Paid" mean for a payment run?
A: Paid. Every invoice in it is Paid.

Q: What does the status "Cancelled" mean for a payment run?
A: Stopped. Its invoices are free for another run.

Q: How do I pay several invoices at once?
A: Open Payment runs, choose New payment run, tick the approved invoices and create the run. A colleague approves it, then you export the bank file and mark the run as paid.

Q: Why does the system refuse an action in Payment runs?
A: It refuses when a rule is broken. The messages are: You cannot work with payment runs. | Choose the day the run is paid. | The payment day cannot be in the past. | Choose at least one approved invoice. | Only a draft run can be approved. | A payment run is approved by someone other than the person who created it. | A paid run cannot be cancelled. | Approve the run before exporting the bank file. | Only an approved run can be marked as paid. | Give both the discount and the number of days, or neither. | The discount is a percentage above 0 and up to 20, for example 2. | The number of days is between 1 and 120.
