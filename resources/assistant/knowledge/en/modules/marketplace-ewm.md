# Warehouse management

Storage bins and the tasks that move stock through them: put away on receipt, pick for despatch, move and count.

- **Module:** Marketplace
- **Permission area:** Marketplace orders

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

### Warehouse management

Warehouses, the storage bins inside them, and the tasks that move stock through them: put away on receipt, pick for despatch, move and count.

Storage bins and the tasks that move stock through them: put away on receipt, pick for despatch, move and count.

**What you can do here**

- Add storage bins to a warehouse
- Create put-away, pick, move and count tasks
- Take a task yourself and mark it done
- Jump to Inventory management

Storage bins and warehouse tasks: put away, pick, move and count.

- **Address:** `/warehouse`
- **Where to find it:** Administrator: Marketplace > Stock, tab Bins and tasks
- **Permission area:** Marketplace orders (view)
- **Tabs:** "Warehouses", "Warehouse tasks", "Storage bins"
- **Figures at the top:** "Storage bins", "Open tasks", "Put-away due", "Picks due", "Bin utilisation"
- **Table columns:** "Warehouse", "Bins", "Utilisation", "Open tasks", "Stock lines", "Stock value", "Task", "Item", "Qty", "Assignee", "Bin", "Type"
- **Buttons:** "Inventory", "Generate put-away", "New bin", "New task", "Assign me", "Done", "Remove bin", "Close", "Cancel", "Add bin", "Add task"
- **Sections on the page:** "Bins by type", "Open tasks", "Stock on hand - Top lines by value"
- **Fields:** "Warehouse", "Bin code", "Type", "Capacity", "To bin", "Quantity", "Reference"
- **Choices offered in lists:** "Choose", "None", "… · …"

**Windows and side panels**

- Window "New storage bin" - Opened with: "New bin" - Fields: "Warehouse", "Bin code", "Type", "Capacity" - Buttons: "Cancel", "Add bin"
- Window "New warehouse task" - Opened with: "New task" - Fields: "Warehouse", "Type", "To bin", "Quantity", "Reference" - Buttons: "Cancel", "Add task"

**When there is nothing to show**

- No warehouses yet: Warehouses come from the stores and sites you operate.
- No tasks here: Generate put-away from recent receipts, or add a task.
- No storage bins yet: Add bins to organise each warehouse into receiving, picking, bulk and shipping.

**Questions the page asks before an action**

- Remove this storage bin?

## How to

### New storage bin

1. Open Warehouse management (Marketplace > Stock, tab Bins and tasks).
2. Choose "New bin".
3. Fill in: Warehouse, Bin code, Type, Capacity.
4. Choose "Add bin" to finish.

### New warehouse task

1. Open Warehouse management (Marketplace > Stock, tab Bins and tasks).
2. Choose "New task".
3. Fill in: Warehouse, Type, To bin, Quantity, Reference.
4. Choose "Add task" to finish.

## Statuses

Code in the system: `open`

## Messages you may see

- Put-away tasks created.
- Bin removed.
- Task assigned to you.
- Task completed.

## FAQ

Q: Where do I find Warehouse management?
A: Administrator: menu Marketplace > Stock, tab Bins and tasks.

Q: Who has the "view" permission in Warehouse management?
A: Administrator.

Q: Who has the "create" permission in Warehouse management?
A: Administrator.

Q: Who has the "edit" permission in Warehouse management?
A: Administrator.

Q: Who has the "approve" permission in Warehouse management?
A: Administrator.

Q: What can I do on the Warehouse management page?
A: You can use these buttons: "Inventory", "Generate put-away", "New bin", "New task", "Assign me", "Done", "Remove bin", "Close", "Cancel", "Add bin", "Add task".

Q: What does the Warehouse management list show?
A: Its columns are: "Warehouse", "Bins", "Utilisation", "Open tasks", "Stock lines", "Stock value", "Task", "Item", "Qty", "Assignee", "Bin", "Type".

Q: How do I use "New storage bin"?
A: 1) Open Warehouse management (Marketplace > Stock, tab Bins and tasks). 2) Choose "New bin". 3) Fill in: Warehouse, Bin code, Type, Capacity. 4) Choose "Add bin" to finish.

Q: How do I use "New warehouse task"?
A: 1) Open Warehouse management (Marketplace > Stock, tab Bins and tasks). 2) Choose "New task". 3) Fill in: Warehouse, Type, To bin, Quantity, Reference. 4) Choose "Add task" to finish.

Q: Where are Stock control, Inventory and Warehouse management?
A: They are one page now: Stock, in the menu group Marketplace. Its row of tabs has the stock levels, movements, reorder list, counts and warehouses, then Value and ABC (the old Inventory) and Bins and tasks (the old Warehouse management). Markets is inside Markets & stores, and Categories moved to the group Source. Old links still open.
