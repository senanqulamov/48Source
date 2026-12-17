# System health, feature flags, inspector and control console

Whether the database, cache, mail, scheduler and file storage are working.

- **Module:** Administration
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

### Demo requests

People who asked for a demonstration on the public page. Write to them, then mark the request.

People who asked for a demonstration on the public page.

- **Address:** `/demo-requests`
- **Where to find it:** Administrator: System > Demo requests
- **Permission area:** System settings (view)
- **Table columns:** "Received", "Company", "Contact", "What they buy", "Status"
- **Search box:** "Search name, company or email"
- **Buttons:** "Back to new", "Close", "Mark as contacted"

**When there is nothing to show**

- No demo requests yet: They appear here when someone sends the form on the public page.

### Feedback

What people sent with a double click on a page: their words, the page and the place they pointed at.

What people sent with a double click on a page.

- **Address:** `/feedback`
- **Where to find it:** Administrator: System > Feedback
- **Permission area:** System settings (view)
- **Table columns:** "Received", "Kind", "Message", "Page", "From", "Status"
- **Search box:** "Search the text or the page"
- **Buttons:** "Back to new", "Save the note", "Mark as done"
- **Fields:** "Note for the team"

**When there is nothing to show**

- No feedback yet: It appears here when someone double clicks a page and sends a message.

**What each field must hold**

- `note: nullable|string|max:2000`

### Inspector

Every night the stored figures, document chains and permissions are worked out again from the records they come from. Here is what does not add up. Nothing is changed automatically.

Every stored figure, document chain and permission worked out again from its records, and what does not add up.

- **Address:** `/system/inspector`
- **Where to find it:** Administrator: System > Inspector
- **Permission area:** System settings (view)
- **Table columns:** "Severity", "What does not add up", "Record", "Should be", "Stored", "Detail", "First seen", "Records"
- **Buttons:** "Run now", "All areas…"
- **Sections on the page:** "Findings", "Who can see what - Records each role's first active person sees, as the pages filter them. A dash: no permission for that page."

**When there is nothing to show**

- Nothing here … Nothing to report: No findings match this filter. Clear it to see the rest. … Every figure that was checked adds up.

### System

**System health.** Whether the database, cache, mail, scheduler and file storage are working.

**What you can do here**

- Check each service at a glance

Whether the database, cache, mail, scheduler and file storage are working.

- **Address:** `/system/health`
- **Where to find it:** Administrator: System > System health
- **Permission area:** System settings (view)
- **Tabs:** "Services", "Currencies"
- **Figures at the top:** "Overall (services working)", "Emails failed today", "Events today (logged actions)", "Mail delivery"
- **Buttons:** "Re-check now", "Switch off / Switch on", "Import suppliers", "Accounting export", "Export RFQs", "Deactivate / Activate", "Add currency", "Template", "Import"
- **Sections on the page:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "Import & export", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Add a currency", "Import suppliers - Excel or CSV, checked row by row", "Recent imports"
- **Fields:** "Code", "Name"

**Notes on the page**

- Imports accept .xlsx and .csv with the 48Source templates. Every list exports what it shows.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**What each field must hold**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### System

**Feature flags.** Switch optional features on or off for the whole organisation.

**What you can do here**

- Turn a feature on or off

Switch optional features on or off for the whole organisation.

- **Address:** `/system/flags`
- **Where to find it:** Administrator: System > Feature flags
- **Permission area:** System settings (view)
- **Tabs:** "Services", "Currencies"
- **Figures at the top:** "Overall (services working)", "Emails failed today", "Events today (logged actions)", "Mail delivery"
- **Buttons:** "Re-check now", "Switch off / Switch on", "Import suppliers", "Accounting export", "Export RFQs", "Deactivate / Activate", "Add currency", "Template", "Import"
- **Sections on the page:** "Services - Checked each time this page opens", "Feature flags - Changes take effect at once and are logged", "Import & export", "Currencies - Active currencies can be chosen on requests, quotations and contracts", "Add a currency", "Import suppliers - Excel or CSV, checked row by row", "Recent imports"
- **Fields:** "Code", "Name"

**Notes on the page**

- Imports accept .xlsx and .csv with the 48Source templates. Every list exports what it shows.
- … supplier(s) added. ($report['errors']) … row(s) were skipped: ($report['errors'] as $e)…

**What each field must hold**

- `file: required|file|mimes:xlsx,csv,txt|max:2048`

### Control console

Vendor owner only. Turn modules and tables on or off, check the license, and lock the application.

Vendor owner console: modules, data, license and the application lock.

- **Address:** `/control/{tab?}`
- **Where to find it:** Not in the menu: opened from another page
- **Tabs:** "Overview", "Modules", "Data & tables", "License", "Audit log", "Lock"
- **Table columns:** "Table", "Rows", "Belongs to", "Reachable"
- **Buttons:** "Toggle", "Re-check now", "Unlock the application", "Lock now"
- **Sections on the page:** "This instance", "Modules and submodules - Off hides the menu and refuses the routes. The stored data is kept.", "Data and tables - A table under an off module is locked. Turning one off hides its feature; the rows stay.", "Owner audit log - Every action in this console, kept apart from the application."
- **Fields:** "Confirm with your password", "Reason (kept in the audit log)"

**When there is nothing to show**

- Nothing yet: Owner actions appear here.

**Notes on the page**

- The customer agreed to license validation and the lock in the signed agreement. The lock screen names the vendor and how to reach them.
- When locked, every page shows the lock screen and the server refuses every action, not just hides it. Users keep their data. Use it for non-payment or an emergency.
- Locked by … ($lockedAt) at … . ($lockReasonNow)Reason: …

**What each field must hold**

- `lockReason: required|string|max:300`
- `password: required|string`

## Rules the system enforces

- A currency code is three letters, for example GBP.
- Give the currency a name.
- … is already in the list.
- At least one currency has to stay active.
- The file needs at least the column

## Messages you may see

- Inspector ran :n checks: :f findings (:new new, :res resolved).
- Currency updated.
- {…[
- The application is locked for everyone but you.
- The application is open again.
- License re-checked.

## FAQ

Q: Where do I find System health, feature flags, inspector and control console?
A: Administrator: menu System > Demo requests. Administrator: menu System > Feedback. Administrator: menu System > Inspector. Administrator: menu System > System health. Administrator: menu System > Feature flags.

Q: Who has the "view" permission in System health, feature flags, inspector and control console?
A: Administrator.

Q: Who has the "create" permission in System health, feature flags, inspector and control console?
A: Administrator.

Q: Who has the "edit" permission in System health, feature flags, inspector and control console?
A: Administrator.

Q: Who has the "approve" permission in System health, feature flags, inspector and control console?
A: Administrator.

Q: What can I do on the Demo requests page?
A: You can use these buttons: "Back to new", "Close", "Mark as contacted".

Q: What does the Demo requests list show?
A: Its columns are: "Received", "Company", "Contact", "What they buy", "Status".

Q: What can I do on the Feedback page?
A: You can use these buttons: "Back to new", "Save the note", "Mark as done".

Q: What does the Feedback list show?
A: Its columns are: "Received", "Kind", "Message", "Page", "From", "Status".

Q: What can I do on the Inspector page?
A: You can use these buttons: "Run now", "All areas…".

Q: What does the Inspector list show?
A: Its columns are: "Severity", "What does not add up", "Record", "Should be", "Stored", "Detail", "First seen", "Records".

Q: What can I do on the System page?
A: You can use these buttons: "Re-check now", "Switch off / Switch on", "Import suppliers", "Accounting export", "Export RFQs", "Deactivate / Activate", "Add currency", "Template", "Import".

Q: What can I do on the System page?
A: You can use these buttons: "Re-check now", "Switch off / Switch on", "Import suppliers", "Accounting export", "Export RFQs", "Deactivate / Activate", "Add currency", "Template", "Import".

Q: What can I do on the Control console page?
A: You can use these buttons: "Toggle", "Re-check now", "Unlock the application", "Lock now".

Q: What does the Control console list show?
A: Its columns are: "Table", "Rows", "Belongs to", "Reachable".

Q: Why does the system refuse an action in System health, feature flags, inspector and control console?
A: It refuses when a rule is broken. The messages are: A currency code is three letters, for example GBP. | Give the currency a name. | … is already in the list. | At least one currency has to stay active. | The file needs at least the column
