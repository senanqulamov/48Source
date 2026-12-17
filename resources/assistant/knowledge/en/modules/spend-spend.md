# Spend & budgets

Committed spend by month, supplier, category and department, with budgets per category, cost centre and project, and the exchange rates used to add currencies up.

- **Module:** Spend analytics
- **Permission area:** Spend & savings

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | no | no | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Spend & reports

**Spend & budgets.** Committed spend by month, supplier, category and department, with budgets per category, cost centre and project, and the exchange rates used to add currencies up.

**What you can do here**

- Set or change a budget for a category
- See how much of each budget is used
- Choose what happens when a budget would be exceeded: only show, warn, or refuse
- Set a budget for a cost centre or a project
- Keep exchange rates and choose the base currency
- Open the spend records behind the charts

Committed spend by month, supplier and category, with a yearly budget per category.

- **Address:** `/spend`
- **Where to find it:** Administrator: Finance > Spend & budgets; Buyer: Finance > Spend & budgets
- **Permission area:** Spend & savings (view)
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

## How to

### Set an exchange rate

1. Open Spend & reports (Finance > Spend & budgets).
2. Choose "Set a rate".
3. Fill in: Currency, Rate, In force from.
4. Choose "Save rate" to finish.

### Set a budget for 

1. Open Spend & reports (Finance > Spend & budgets).
2. Fill in: Project … Cost centre, Yearly budget.
3. Choose "Save budget" to finish.

### Set a budget for …

1. Open Spend & reports (Finance > Spend & budgets).
2. Choose "Set a budget".
3. Fill in: Category, Yearly budget, Currency.
4. Choose "Save budget" to finish.

## Rules the system enforces

- Choose what happens when a budget would be exceeded.
- Enter a budget of zero or more.
- Choose a category and a year.
- Enter a budget above zero.
- Choose the currency of the budget.

## FAQ

Q: Where do I find Spend & budgets?
A: Administrator: menu Finance > Spend & budgets. Buyer: menu Finance > Spend & budgets.

Q: Who has the "view" permission in Spend & budgets?
A: Administrator, Buyer.

Q: Who has the "create" permission in Spend & budgets?
A: Administrator.

Q: Who has the "edit" permission in Spend & budgets?
A: Administrator.

Q: Who has the "approve" permission in Spend & budgets?
A: Administrator.

Q: What can I do on the Spend & reports page?
A: You can use these buttons: "… months", "Excel", "Set a budget", "Set a rate", "Make base", "Cancel", "Save rate", "Save budget", "Close".

Q: What does the Spend & reports list show?
A: Its columns are: "Record", "Type", "Supplier", "Category", "Department", "Date", "Amount", "Budget", "Committed", "Left", "Used", "Request", "Quotations", "Average quote", "Awarded", "Against budget", "Against average", "Invited", "Quoted", "Win rate", "Awarded value", "Code", "Name", "Currency", "Rate", "In force from".

Q: How do I use "Set an exchange rate"?
A: 1) Open Spend & reports (Finance > Spend & budgets). 2) Choose "Set a rate". 3) Fill in: Currency, Rate, In force from. 4) Choose "Save rate" to finish.

Q: How do I use "Set a budget for "?
A: 1) Open Spend & reports (Finance > Spend & budgets). 2) Fill in: Project … Cost centre, Yearly budget. 3) Choose "Save budget" to finish.

Q: How do I use "Set a budget for …"?
A: 1) Open Spend & reports (Finance > Spend & budgets). 2) Choose "Set a budget". 3) Fill in: Category, Yearly budget, Currency. 4) Choose "Save budget" to finish.

Q: Why does the system refuse an action in Spend & budgets?
A: It refuses when a rule is broken. The messages are: Choose what happens when a budget would be exceeded. | Enter a budget of zero or more. | Choose a category and a year. | Enter a budget above zero. | Choose the currency of the budget.
