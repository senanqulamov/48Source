# Supplier directory & 360

The supplier directory with status and rating.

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

### Supplier directory

Approved and prospective suppliers, with how they respond and perform. Only active suppliers can be invited or send quotations.

**Suppliers.** The supplier directory with status and rating.

**What you can do here**

- Add a supplier, invite a contact
- Filter by status and category, export
- Bulk actions: invite to a request, export

**Supplier page.** One supplier in full.

**What you can do here**

- Change status: Pending approval, Active, Inactive, Blocked
- See documents and their expiry dates
- Record scorecards
- See what the records of the quarter say before you score
- See requests, orders and contracts with this supplier

Every supplier with status, rating and a 360 page with documents, scorecards and risk.

- **Address:** `/suppliers`
- **Where to find it:** Administrator: Suppliers > Suppliers; Buyer: Network > Suppliers
- **Permission area:** Suppliers (view)
- **Table columns:** "Supplier", "Status", "Category", "Participation", "Performance", "Contact"
- **Search box:** "Search name, city, contact or email"
- **Buttons:** "Add supplier", "Invite to RFQ", "Export", "Open supplier 360", "Edit", "Reactivate", "Cancel", "Save supplier", "Confirm", "Invite"
- **Fields:** "Company name", "Category", "City", "Contact person", "Email", "Phone", "Reason", "Request"
- **Choices offered in lists:** "Choose…", "Choose a request", "… - …"

**Windows and side panels**

- Window "Edit supplier … Add supplier" - Fields: "Company name", "Category", "City", "Contact person", "Email", "Phone" - Buttons: "Cancel", "Save supplier"
- Window "Reactivate" - Fields: "Reason" - Buttons: "Cancel", "Confirm"
- Window "Invite to a request" - Opened with: "Invite to RFQ" - Fields: "Request" - Buttons: "Cancel", "Invite"

**When there is nothing to show**

- No suppliers yet: Add the first supplier, or let suppliers register themselves.

**Notes on the page**

- The supplier is active at once and can be invited. / The supplier waits for an administrator to approve it.

**What each field must hold**

- `f.name: required|string|min:2|max:120`
- `f.category_id: nullable|exists:categories,id`
- `f.city: nullable|string|max:120`
- `f.contact_name: nullable|string|max:120`
- `f.email: nullable|email|max:190`
- `f.phone: nullable|string|max:40`

### Supplier 360

- **Address:** `/suppliers/{supplier}`
- **Where to find it:** Not in the menu: opened from another page
- **Tabs:** "Overview", "Documents", "Scorecards", "Action plan", "History"
- **Table columns:** "Document", "Kind", "Expires", "Status", "Period", "Quality", "Delivery", "Price", "Service", "Score", "Comment"
- **Buttons:** "Field assessment", "Scorecard", "Messages", "Add document", "Open", "Verify", "Reject", "New scorecard", "Add action", "Mark done", "Cancel", "Use these marks", "Save scorecard", "Request assessment"
- **Sections on the page:** "Qualification", "Risk", "Contracts", "Field assessments", "Company", "People", "Documents - Certificates and registrations, with their expiry dates", "Scorecards - One per quarter. The rating is the average of the last four.", "Action plan - What the supplier has agreed to improve"
- **Fields:** "Kind", "Title", "Expires on", "File", "Period", "Comment", "What has to be done", "Due", "Details", "Assign to"
- **Choices offered in lists:** "Anyone at the supplier", "… - …"

**Windows and side panels**

- Window "Add a document" - Opened with: "Add document" - Fields: "Kind", "Title", "Expires on", "File" - Buttons: "Cancel", "Add document"
- Window "Scorecard" - Opened with: "Scorecard" - Fields: "Period", "Comment" - Buttons: "Use these marks", "Cancel", "Save scorecard"
- Window "Add an action" - Opened with: "Add action" - Fields: "What has to be done", "Due", "Details" - Buttons: "Cancel", "Add action"
- Window "Request a field assessment" - Opened with: "Field assessment" - Fields: "Title", "Assign to", "Due" - Buttons: "Cancel", "Request assessment"

**When there is nothing to show**

- No documents yet: Add the company registration first. It lowers the risk rating once verified.
- No scorecards yet: Score quality, delivery, price and service after each quarter.
- No actions: Add an action when a scorecard or an assessment shows something to fix.

**Notes on the page**

- Missing documents can be added by you or by the supplier under Documents. / Upload the missing documents under Documents. The buyer verifies them.

**What each field must hold**

- `file: nullable|file|mimes:`

### Supplier 360

Risk, documents, scorecards and open actions for every supplier. Open a supplier to see the full record.

Every supplier with risk, documents, scorecards and open actions in one list.

**What you can do here**

- Spot suppliers with expiring documents or falling scores
- Open a supplier for the full picture

Every supplier with risk, documents, scorecards and open actions in one list.

- **Address:** `/supplier-360`
- **Where to find it:** Administrator: Suppliers > Supplier 360; Buyer: Insight > Supplier 360
- **Permission area:** Suppliers (view)
- **Figures at the top:** "High-risk suppliers", "Documents expired", "Waiting for approval (registered, not yet approved)", "Open action plans"
- **Table columns:** "Supplier", "Status", "Risk", "Documents", "Latest scorecard", "Open actions", "Rating"
- **Search box:** "Search supplier or city"

**When there is nothing to show**

- No suppliers yet: Suppliers appear here once they are added or register themselves.

## How to

### Bringing in and managing a supplier

A supplier is added, approved, kept up to date with documents, and scored after deliveries.

1. **Buyer:** Add the supplier on the Suppliers page, or import a list from Excel or CSV on the Import / export page.
2. **Buyer:** Invite a contact. The person gets an email with a link to set a password.
3. **Supplier:** Complete the Company profile and upload the requested documents (PDF, JPG or PNG), with expiry dates.
4. **Buyer:** Review and set the supplier to Active. Only active suppliers can be invited to requests.
5. **Buyer:** After deliveries, record a scorecard (quality, delivery, service). The rating is shown as stars across the system.
6. **System:** A document about to expire is reported 14 days before its expiry date.

**Good to know**

- A supplier can be set to Inactive or Blocked. A blocked supplier cannot be invited or awarded.
- Supplier 360 shows risk, documents, scorecards and open actions for all suppliers in one list.
- The scorecard window shows what the records of the quarter say: deliveries on time, quantity rejected, price against other quotations, invoices that did not match. Use these marks fills them in; you check and save.
- Risk also counts a supplier that takes 40% or more of the year's spend, invoices in dispute, and fewer than 70% of deliveries on time over six months.

### Edit supplier … Add supplier

1. Open Supplier directory (Suppliers > Suppliers).
2. Fill in: Company name, Category, City, Contact person, Email, Phone.
3. Choose "Save supplier" to finish.

### Reactivate

1. Open Supplier directory (Suppliers > Suppliers).
2. Fill in: Reason.
3. Choose "Confirm" to finish.

### Invite to a request

1. Open Supplier directory (Suppliers > Suppliers).
2. Choose "Invite to RFQ".
3. Fill in: Request.
4. Choose "Invite" to finish.

### Add a document

1. Open Supplier 360.
2. Choose "Add document".
3. Fill in: Kind, Title, Expires on, File.
4. Choose "Add document" to finish.

### Scorecard

1. Open Supplier 360.
2. Choose "Scorecard".
3. Fill in: Period, Comment.
4. Choose "Save scorecard" to finish.

### Add an action

1. Open Supplier 360.
2. Choose "Add action".
3. Fill in: What has to be done, Due, Details.
4. Choose "Add action" to finish.

### Request a field assessment

1. Open Supplier 360.
2. Choose "Field assessment".
3. Fill in: Title, Assign to, Due.
4. Choose "Request assessment" to finish.

## Statuses

**Supplier**

- **Pending approval**: Added, not yet reviewed.
- **Active**: Can be invited and awarded.
- **Inactive**: Not used at the moment.
- **Blocked**: Must not be invited or awarded.

Code in the system: `active`, `blocked`, `done`, `open`, `pending`, `verified`

## Rules the system enforces

- Your role cannot change a supplier's status.
- A supplier cannot go from
- This supplier has not passed qualification yet. Review the form under Supplier registration.
- Give a reason. It is recorded in the supplier's history.
- Choose the kind of document.
- Give the document a title.
- You can only add documents for your own company.
- The period looks like 2026-Q4.
- Give each of the four marks a value from 1 to 5.
- An action needs a title and a due date.
- This action is already closed.

## Messages you may see

- … saved.
- Choose a request.
- Marks filled from the records. Check them and save.
- Field assessment … requested.

## FAQ

Q: Where do I find Supplier directory & 360?
A: Administrator: menu Suppliers > Suppliers. Buyer: menu Network > Suppliers. Administrator: menu Suppliers > Supplier 360. Buyer: menu Insight > Supplier 360.

Q: Who has the "view" permission in Supplier directory & 360?
A: Administrator, Buyer.

Q: Who has the "create" permission in Supplier directory & 360?
A: Administrator.

Q: Who has the "edit" permission in Supplier directory & 360?
A: Administrator, Buyer.

Q: Who has the "approve" permission in Supplier directory & 360?
A: Administrator.

Q: What can I do on the Supplier directory page?
A: You can use these buttons: "Add supplier", "Invite to RFQ", "Export", "Open supplier 360", "Edit", "Reactivate", "Cancel", "Save supplier", "Confirm", "Invite".

Q: What does the Supplier directory list show?
A: Its columns are: "Supplier", "Status", "Category", "Participation", "Performance", "Contact".

Q: How do I use "Edit supplier … Add supplier"?
A: 1) Open Supplier directory (Suppliers > Suppliers). 2) Fill in: Company name, Category, City, Contact person, Email, Phone. 3) Choose "Save supplier" to finish.

Q: How do I use "Reactivate"?
A: 1) Open Supplier directory (Suppliers > Suppliers). 2) Fill in: Reason. 3) Choose "Confirm" to finish.

Q: How do I use "Invite to a request"?
A: 1) Open Supplier directory (Suppliers > Suppliers). 2) Choose "Invite to RFQ". 3) Fill in: Request. 4) Choose "Invite" to finish.

Q: What can I do on the Supplier 360 page?
A: You can use these buttons: "Field assessment", "Scorecard", "Messages", "Add document", "Open", "Verify", "Reject", "New scorecard", "Add action", "Mark done", "Cancel", "Use these marks", "Save scorecard", "Request assessment".

Q: What does the Supplier 360 list show?
A: Its columns are: "Document", "Kind", "Expires", "Status", "Period", "Quality", "Delivery", "Price", "Service", "Score", "Comment".

Q: How do I use "Add a document"?
A: 1) Open Supplier 360. 2) Choose "Add document". 3) Fill in: Kind, Title, Expires on, File. 4) Choose "Add document" to finish.

Q: How do I use "Scorecard"?
A: 1) Open Supplier 360. 2) Choose "Scorecard". 3) Fill in: Period, Comment. 4) Choose "Save scorecard" to finish.

Q: How do I use "Add an action"?
A: 1) Open Supplier 360. 2) Choose "Add action". 3) Fill in: What has to be done, Due, Details. 4) Choose "Add action" to finish.

Q: How do I use "Request a field assessment"?
A: 1) Open Supplier 360. 2) Choose "Field assessment". 3) Fill in: Title, Assign to, Due. 4) Choose "Request assessment" to finish.

Q: What does the Supplier 360 list show?
A: Its columns are: "Supplier", "Status", "Risk", "Documents", "Latest scorecard", "Open actions", "Rating".

Q: What does the status "Pending approval" mean for a supplier?
A: Added, not yet reviewed.

Q: What does the status "Active" mean for a supplier?
A: Can be invited and awarded.

Q: What does the status "Inactive" mean for a supplier?
A: Not used at the moment.

Q: What does the status "Blocked" mean for a supplier?
A: Must not be invited or awarded.

Q: Reminders are not being sent.
A: Open SLA tracker. If the hourly check has not run, the server scheduler is not set up: the page shows the instruction. You can also choose Run check now.

Q: Why does the system refuse an action in Supplier directory & 360?
A: It refuses when a rule is broken. The messages are: Your role cannot change a supplier's status. | A supplier cannot go from | This supplier has not passed qualification yet. Review the form under Supplier registration. | Give a reason. It is recorded in the supplier's history. | Choose the kind of document. | Give the document a title. | You can only add documents for your own company. | The period looks like 2026-Q4. | Give each of the four marks a value from 1 to 5. | An action needs a title and a due date. | This action is already closed.

Q: Where do I add a user of a supplier, a seller or store staff?
A: A user of a supplier is added under Suppliers, Supplier users. A seller or store staff is added under Markets & stores, Sellers & store staff. In both the user account comes first, then the supplier or the store, then the role.
