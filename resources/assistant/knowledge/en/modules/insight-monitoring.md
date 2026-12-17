# Monitoring, SLA & KPI

Service figures: response rate, on-time delivery, invoices matching first time, supplier comparison.

- **Module:** Insight
- **Permission area:** Reports

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | no | no | no | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Spend & reports

**KPI reports.** Service figures: response rate, on-time delivery, invoices matching first time, supplier comparison.

**What you can do here**

- Choose the period the figures cover

Service figures: response rate, on-time delivery, invoices matching first time.

- **Address:** `/kpi-reports`
- **Where to find it:** Administrator: Insight > KPI reports
- **Permission area:** Reports (view)
- **Tabs:** "Analysis", "Budgets by category", "Cost centres and projects", "Exchange rates"
- **Table columns:** "Record", "Type", "Supplier", "Category", "Department", "Date", "Amount", "Budget", "Committed", "Left", "Used", "Request", "Quotations", "Average quote", "Awarded", "Against budget", "Against average", "Invited", "Quoted", "Win rate", "Awarded value", "Code", "Name", "Currency", "Rate", "In force from"
- **Buttons:** "… months", "Excel", "Set a budget", "Set a rate", "Make base", "Cancel", "Save rate", "Save budget", "Close"
- **Sections on the page:** "Spend by month", "Spend by category", "Top suppliers - No supplier above 30% of spend", "Spend by department", "Spend records", "Budgets by category", "Awarded requests", "RFQ trends - Published and awarded per month", "Quotation participation - Share of invitations that became a quotation, %", "Purchasing activity - $ thousand awarded per month", "Supplier comparison - Invitations, quotations and awards in the period", "Exchange rates - One unit of each currency in"
- **Fields:** "Currency", "Rate", "In force from", "Project … Cost centre", "Yearly budget", "Category"
- **Choices offered in lists:** "Choose", "… - …", "Choose a category"

**Windows and side panels**

- Window "Set an exchange rate" - Opened with: "Set a rate" - Fields: "Currency", "Rate", "In force from" - Buttons: "Cancel", "Save rate"
- Window "Set a budget for " - Fields: "Project … Cost centre", "Yearly budget" - Buttons: "Cancel", "Save budget"
- Window "Set a budget for …" - Opened with: "Set a budget" - Fields: "Category", "Yearly budget", "Currency" - Buttons: "Cancel", "Save budget"

**When there is nothing to show**

- No spend in …: Issued purchase orders appear here.
- No budgets for …: Set a yearly budget for a category to see how much of it is committed.
- No awards in …: Savings are measured when a request is awarded.
- No supplier activity: Suppliers appear here once they are invited to a published request.
- Set a budget to see how much of it the order lines have used.

**Questions the page asks before an action**

- Make … the base currency? The rates of the other currencies must then be entered against it.

**Notes on the page**

- A currency without a rate is left out of totals in another currency, and the page says which. Amounts on documents are never changed: rates are only used to add things up.

### RFQ monitoring

Every active request against its quotation deadline and the 

Active requests against their deadlines, and everything that is overdue.

**What you can do here**

- See which requests are at risk and why
- Open a request to act

Active requests against their deadlines, and everything that is overdue.

- **Address:** `/monitoring`
- **Where to find it:** Administrator: Insight > RFQ monitoring
- **Permission area:** Reports (view)
- **Tabs:** "Active requests", "Actions required"
- **Figures at the top:** "Tracked requests", "Overdue (past the deadline or award target)", "At risk (need action before the deadline)", "Reminders sent (in the last 7 days)", "Active RFQs", "Overdue or breached (past the deadline or the award target)", "Due within 7 days"
- **Table columns:** "RFQ", "Stage", "Owner", "Due", "SLA progress", "Status", "Quotes", "Request", "Time used", "Supplier reminder"
- **Search box:** "Search request or owner"
- **Buttons:** "Export", "Run check now", "Show all", "Save rules"
- **Sections on the page:** "What needs attention", "Reminder history - Each reminder is sent once", "SLA rules - Used by the hourly check"
- **Choices offered in lists:** "All reminders", "Quotation deadline", "Purchase orders", "Invoices", "Requisitions", "Supplier documents"

**When there is nothing to show**

- No active requests: Open and closed requests that are not yet awarded appear here.
- Nothing is overdue: Late orders, unmatched invoices and waiting approvals appear here.
- Nothing to track: Open and closed requests that are not yet awarded appear here.
- Nothing needs action: Every tracked request is on track.

**Notes on the page**

- Also fixed: a passed delivery date is reported at once, an approved invoice is flagged 3 days before it is due, and a supplier document 14 days before it expires.

### RFQ monitoring

Every active request against its quotation deadline and the 

**SLA tracker.** Deadlines, the reminders the system has sent, and the rules behind them.

**What you can do here**

- See requests that need action first
- Read the reminder history
- Change the SLA rules
- Run the check now

**Tip:** The check runs every hour.

Reminders the system sends and the rules behind them.

- **Address:** `/sla`
- **Where to find it:** Administrator: Insight > SLA tracker
- **Permission area:** Reports (view)
- **Tabs:** "Active requests", "Actions required"
- **Figures at the top:** "Tracked requests", "Overdue (past the deadline or award target)", "At risk (need action before the deadline)", "Reminders sent (in the last 7 days)", "Active RFQs", "Overdue or breached (past the deadline or the award target)", "Due within 7 days"
- **Table columns:** "RFQ", "Stage", "Owner", "Due", "SLA progress", "Status", "Quotes", "Request", "Time used", "Supplier reminder"
- **Search box:** "Search request or owner"
- **Buttons:** "Export", "Run check now", "Show all", "Save rules"
- **Sections on the page:** "What needs attention", "Reminder history - Each reminder is sent once", "SLA rules - Used by the hourly check"
- **Choices offered in lists:** "All reminders", "Quotation deadline", "Purchase orders", "Invoices", "Requisitions", "Supplier documents"

**When there is nothing to show**

- No active requests: Open and closed requests that are not yet awarded appear here.
- Nothing is overdue: Late orders, unmatched invoices and waiting approvals appear here.
- Nothing to track: Open and closed requests that are not yet awarded appear here.
- Nothing needs action: Every tracked request is on track.

**Notes on the page**

- Also fixed: a passed delivery date is reported at once, an approved invoice is flagged 3 days before it is due, and a supplier document 14 days before it expires.

## How to

### Set an exchange rate

1. Open Spend & reports (Insight > KPI reports).
2. Choose "Set a rate".
3. Fill in: Currency, Rate, In force from.
4. Choose "Save rate" to finish.

### Set a budget for 

1. Open Spend & reports (Insight > KPI reports).
2. Fill in: Project … Cost centre, Yearly budget.
3. Choose "Save budget" to finish.

### Set a budget for …

1. Open Spend & reports (Insight > KPI reports).
2. Choose "Set a budget".
3. Fill in: Category, Yearly budget, Currency.
4. Choose "Save budget" to finish.

## Messages you may see

- SLA rules saved. They apply from the next check.

## FAQ

Q: Where do I find Monitoring, SLA & KPI?
A: Administrator: menu Insight > KPI reports. Administrator: menu Insight > RFQ monitoring. Administrator: menu Insight > SLA tracker.

Q: Who has the "view" permission in Monitoring, SLA & KPI?
A: Administrator.

Q: Who has the "create" permission in Monitoring, SLA & KPI?
A: Administrator.

Q: Who has the "edit" permission in Monitoring, SLA & KPI?
A: Administrator.

Q: Who has the "approve" permission in Monitoring, SLA & KPI?
A: Administrator.

Q: What can I do on the Spend & reports page?
A: You can use these buttons: "… months", "Excel", "Set a budget", "Set a rate", "Make base", "Cancel", "Save rate", "Save budget", "Close".

Q: What does the Spend & reports list show?
A: Its columns are: "Record", "Type", "Supplier", "Category", "Department", "Date", "Amount", "Budget", "Committed", "Left", "Used", "Request", "Quotations", "Average quote", "Awarded", "Against budget", "Against average", "Invited", "Quoted", "Win rate", "Awarded value", "Code", "Name", "Currency", "Rate", "In force from".

Q: How do I use "Set an exchange rate"?
A: 1) Open Spend & reports (Insight > KPI reports). 2) Choose "Set a rate". 3) Fill in: Currency, Rate, In force from. 4) Choose "Save rate" to finish.

Q: How do I use "Set a budget for "?
A: 1) Open Spend & reports (Insight > KPI reports). 2) Fill in: Project … Cost centre, Yearly budget. 3) Choose "Save budget" to finish.

Q: How do I use "Set a budget for …"?
A: 1) Open Spend & reports (Insight > KPI reports). 2) Choose "Set a budget". 3) Fill in: Category, Yearly budget, Currency. 4) Choose "Save budget" to finish.

Q: What can I do on the RFQ monitoring page?
A: You can use these buttons: "Export", "Run check now", "Show all", "Save rules".

Q: What does the RFQ monitoring list show?
A: Its columns are: "RFQ", "Stage", "Owner", "Due", "SLA progress", "Status", "Quotes", "Request", "Time used", "Supplier reminder".

Q: What can I do on the RFQ monitoring page?
A: You can use these buttons: "Export", "Run check now", "Show all", "Save rules".

Q: What does the RFQ monitoring list show?
A: Its columns are: "RFQ", "Stage", "Owner", "Due", "SLA progress", "Status", "Quotes", "Request", "Time used", "Supplier reminder".
