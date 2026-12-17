# Tax & accounts

Tax codes, cost centres, projects and ledger accounts, and the rules for using them.

- **Module:** Finance
- **Permission area:** System settings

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

### Tax and account assignment

Every order and invoice line carries a tax code and says where the cost belongs. Totals show net, tax and the amount payable.

**Tax & accounts.** Tax codes, cost centres, projects and ledger accounts, and the rules for using them.

**What you can do here**

- Add, edit, switch off or delete a row that is not in use
- Choose the default tax code for new orders
- Require a cost centre on every line
- Say which ledger account each category proposes
- See what is committed against each cost centre budget

**Tip:** No tax is applied until a default tax code is chosen.

- **Address:** `/finance`
- **Where to find it:** Administrator: Finance > Tax & accounts
- **Permission area:** System settings (view)
- **Tabs:** "Tax codes"
- **Figures at the top:** "Default tax code", "Cost centres", "Requisition lines without a cost centre (on drafts and requests in approval)", "Categories without an account (no account is proposed)"
- **Table columns:** "Category", "Group", "Proposed ledger account", "Code", "Name", "Rate", "Applied", "Budget owner", "Budget", "Committed this year", "Manager", "Ends", "Type", "Used / Lines", "Status"
- **Search box:** "Search category … Search code or name"
- **Buttons:** "Add …", "Save rules", "Add cost centre", "Add project", "Add ledger account", "Edit", "Switch off / Switch on", "Delete …", "Cancel", "Save"
- **Sections on the page:** "Rules - Used when a new order is raised"
- **Fields:** "Default tax code", "Code", "Name", "How it is applied", "Rate, %", "Budget owner", "Budget for the year", "Manager", "Ends on", "Type"
- **Choices offered in lists:** "None - orders carry no tax", "… - …", "None", "ledger_account_id === $a->id)>… - …", "Nobody"

**Windows and side panels**

- Window "Edit  … Add " - Fields: "Code", "Name", "How it is applied", "Rate, %", "Budget owner", "Budget for the year", "Manager", "Ends on", "Type" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No tax codes yet: Add the tax rates your company uses.
- No cost centres yet: A cost centre says which part of the company pays for a purchase.
- No projects yet: A project is an optional second dimension next to the cost centre.
- No ledger accounts yet: Add the accounts from your chart of accounts that purchases are posted to.
- No categories yet: Categories are added under Marketplace.

**Questions the page asks before an action**

- Delete …? This cannot be undone.

**Notes on the page**

- ($form['kind'] === 'reverse')Reverse charge: the tax is shown and declared by the buyer. It is not added to what the supplier is paid. ($form['kind'] === 'standard')The tax is added to the net amount and paid to the supplier. No tax is added. The code still appears on the line and in the accounting export.

### Accounting export

Download orders, receipts, invoices, suppliers and contracts as files your ERP or accounting system can import.

Export orders, receipts and invoices as files for your accounting system.

**What you can do here**

- Choose a data set and a file format
- See the history of exports

Export approved invoices as journal lines for your accounting system.

- **Address:** `/accounting`
- **Where to find it:** Administrator: System > Accounting export
- **Permission area:** Invoices & receipts (approve)
- **Table columns:** "Date", "Document", "Supplier", "Order", "Status", "Amount", "Exported before"
- **Buttons:** "isEmpty())>CSV", "isEmpty())>Excel", "Download CSV", "Download JSON"
- **Sections on the page:** "Invoices in this export - USD", "Export history - Every download is recorded"

**When there is nothing to show**

- Nothing to export: No approved or paid invoice in this period is waiting. Tick the box to export earlier ones again.

## How to

### Edit  … Add 

1. Open Tax and account assignment (Finance > Tax & accounts).
2. Fill in: Code, Name, How it is applied, Rate, %, Budget owner, Budget for the year, Manager, Ends on, Type.
3. Choose "Save" to finish.

## Rules the system enforces

- Only an administrator can change tax codes and accounts.
- Enter a code of up to … letters, digits, dots or hyphens.
- Code … is already used.
- Enter a name of up to 160 characters.
- Choose a person from your own organisation.
- Unknown list.
- Choose how the tax is applied.
- Enter the rate as a percentage between 0 and 100, for example 18.
- This kind of tax needs a rate above zero. Use
- … is already used on orders. Add a new code for the new rate and switch this one off.
- The budget is not a number.
- The budget cannot be negative.
- Choose the type of account.
- … is the default tax code. Choose another default first.
- … is used on documents. Switch it off instead of deleting it.
- Choose an active tax code as the default.
- Add at least one cost centre before making it required.
- Choose an active cost centre.
- Choose an active project.
- You cannot change the tax and account assignment of this order.
- Choose an active ….
- The tax code cannot change after an invoice was received for this order.
- Choose an active tax code.

## Messages you may see

- Choose a period: the end date cannot be before the start date.
- No approved or paid invoices in this period are waiting for export.

## FAQ

Q: Where do I find Tax & accounts?
A: Administrator: menu Finance > Tax & accounts. Administrator: menu System > Accounting export.

Q: Who has the "view" permission in Tax & accounts?
A: Administrator.

Q: Who has the "create" permission in Tax & accounts?
A: Administrator.

Q: Who has the "edit" permission in Tax & accounts?
A: Administrator.

Q: Who has the "approve" permission in Tax & accounts?
A: Administrator.

Q: What can I do on the Tax and account assignment page?
A: You can use these buttons: "Add …", "Save rules", "Add cost centre", "Add project", "Add ledger account", "Edit", "Switch off / Switch on", "Delete …", "Cancel", "Save".

Q: What does the Tax and account assignment list show?
A: Its columns are: "Category", "Group", "Proposed ledger account", "Code", "Name", "Rate", "Applied", "Budget owner", "Budget", "Committed this year", "Manager", "Ends", "Type", "Used / Lines", "Status".

Q: How do I use "Edit  … Add "?
A: 1) Open Tax and account assignment (Finance > Tax & accounts). 2) Fill in: Code, Name, How it is applied, Rate, %, Budget owner, Budget for the year, Manager, Ends on, Type. 3) Choose "Save" to finish.

Q: What can I do on the Accounting export page?
A: You can use these buttons: "isEmpty())>CSV", "isEmpty())>Excel", "Download CSV", "Download JSON".

Q: What does the Accounting export list show?
A: Its columns are: "Date", "Document", "Supplier", "Order", "Status", "Amount", "Exported before".

Q: Why does the system refuse an action in Tax & accounts?
A: It refuses when a rule is broken. The messages are: Only an administrator can change tax codes and accounts. | Enter a code of up to … letters, digits, dots or hyphens. | Code … is already used. | Enter a name of up to 160 characters. | Choose a person from your own organisation. | Unknown list. | Choose how the tax is applied. | Enter the rate as a percentage between 0 and 100, for example 18. | This kind of tax needs a rate above zero. Use | … is already used on orders. Add a new code for the new rate and switch this one off. | The budget is not a number. | The budget cannot be negative.
