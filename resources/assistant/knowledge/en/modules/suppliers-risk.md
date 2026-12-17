# Supplier risk

A single risk score for each supplier, built from the scorecard rating, delivery, disputes, compliance and spend concentration.

- **Module:** Suppliers
- **Permission area:** Suppliers

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | yes | yes | yes |
| Buyer | yes | no | yes | no |
| Supplier | no | no | no | no |
| Seller | no | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | no | no | no | no |

## Pages

### Supplier risk

A composite score per supplier from rating, delivery, disputes, compliance and spend concentration. Open a supplier to act on it.

A single risk score for each supplier, built from the scorecard rating, delivery, disputes, compliance and spend concentration.

**What you can do here**

- See suppliers by risk band, with the factors behind each score
- Recalculate the scores from the latest records
- Acknowledge an alert and open a mitigation task
- Request documents from a supplier
- Open a supplier, or jump to Supplier 360
- Export the list

Supplier risk scored from rating, delivery, disputes, compliance and spend concentration.

- **Address:** `/supplier-risk`
- **Where to find it:** Administrator: Suppliers > Supplier risk; Buyer: Insight > Supplier risk
- **Permission area:** Suppliers (view)
- **Tabs:** "Risk register", "Mitigation", "Alerts"
- **Figures at the top:** "High risk", "Medium risk", "Low risk", "Open alerts (across all suppliers)", "Mitigation tasks (open and assigned)"
- **Table columns:** "Supplier", "Score", "Band", "Risk level", "Task", "Due"
- **Buttons:** "Supplier 360", "Export", "Recalculate", "Recalculate now", "Mark done", "Acknowledge", "Request documents", "Done", "Add task", "Close"
- **Sections on the page:** "Open mitigation tasks"

**When there is nothing to show**

- Risk is not scored yet: Run the first calculation to score every supplier from the records already on file.
- Nothing in this band: No suppliers match this risk band.
- No open tasks: Open a supplier and add a mitigation task, or request documents.

## Statuses

Code in the system: `open`

## Messages you may see

- Supplier risk recalculated.
- Task closed.
- Alert acknowledged.

## FAQ

Q: Where do I find Supplier risk?
A: Administrator: menu Suppliers > Supplier risk. Buyer: menu Insight > Supplier risk.

Q: Who has the "view" permission in Supplier risk?
A: Administrator, Buyer.

Q: Who has the "create" permission in Supplier risk?
A: Administrator.

Q: Who has the "edit" permission in Supplier risk?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Supplier risk?
A: Administrator.

Q: What can I do on the Supplier risk page?
A: You can use these buttons: "Supplier 360", "Export", "Recalculate", "Recalculate now", "Mark done", "Acknowledge", "Request documents", "Done", "Add task", "Close".

Q: What does the Supplier risk list show?
A: Its columns are: "Supplier", "Score", "Band", "Risk level", "Task", "Due".
