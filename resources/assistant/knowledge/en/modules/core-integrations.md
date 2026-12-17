# Integrations, import and export

The connection to the accounting system and other software.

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

### Integrations

How 48Source talks to your accounting system and other software: they read documents through the API, and 48Source tells them when something happens.

The connection to the accounting system and other software.

**What you can do here**

- Make and revoke API keys
- Add webhooks that tell another system about events
- Read the log of calls and deliveries
- Send a failed delivery again

**Tip:** A key is shown once. Keep it in the other system.

API keys for other systems, notifications sent out and the log of both.

- **Address:** `/integrations`
- **Where to find it:** Administrator: System > Integrations
- **Permission area:** System settings (view)
- **Tabs:** "Overview", "API keys"
- **Figures at the top:** "Active API keys (systems that may call in)", "Calls so far (all keys together)", "Waiting to be sent (sent every minute)", "Failed in the last 24 hours"
- **Table columns:** "Method", "Address", "What it does", "Needs", "Used for", "Key", "May", "Calls", "Last used", "Expires", "Status", "Time", "Direction", "Event", "Record", "System", "Attempts"
- **Search box:** "Search event, record or message"
- **Buttons:** "Create API key", "Add receiver", "Send waiting messages now", "API keys", "Notifications sent out", "File export instead", "Revoke", "Send a test", "Edit", "Switch off / Switch on", "Delete receiver", "Cancel", "Create key", "I have stored it", "Save", "Send again"
- **Sections on the page:** "Accounting connector - Works with any system that can call an API, including 1C", "Connection details", "What can be called"
- **Fields:** "What is the key for", "Expires on", "Name", "Address that receives the messages"

**Windows and side panels**

- Window "Create API key" - Fields: "What is the key for", "Expires on" - Buttons: "Cancel", "Create key"
- Window "Copy the key now" - Buttons: "I have stored it"
- Window "Edit receiver … Add receiver" - Fields: "Name", "Address that receives the messages" - Buttons: "Cancel", "Save"

**When there is nothing to show**

- No API keys yet: Create a key for each system that reads from 48Source. The key is shown once; only you and that system should have it.
- Nobody is told yet: Add the address of a system that wants to know at once when an order is issued, a receipt recorded or an invoice approved.
- Nothing sent or received yet: Messages sent out, and calls that changed something or failed, are listed here.

**Questions the page asks before an action**

- Revoke this key? The system using it is refused at once.
- Delete this receiver? Messages waiting for it are not sent.

**Notes on the page**

- Every message is JSON with the header X-48Source-Signature: an HMAC-SHA256 of the body made with the signing secret. The receiver should check it. A message that is not accepted is tried again after 1, 5, 30 and 120 minutes.
- This is the only time the key is shown. Store it in the other system now. If it is lost, revoke it and create a new one.

### Email outbox

Every email the system wrote, and whether it went out.

**What you can do here**

- Find an email by recipient or subject
- See failed emails

- **Address:** `/outbox`
- **Where to find it:** Administrator: System > Email outbox
- **Permission area:** System settings (view)
- **Table columns:** "When", "To", "Subject", "Area", "Status"
- **Search box:** "Search recipient or subject"
- **Buttons:** "Send again"

**When there is nothing to show**

- No emails yet: Emails appear here as notifications are sent.

**Notes on the page**

- (! $on)Email is switched off. People only get notifications inside the app. Switch it on under Settings. ($mailer === 'log')Mail is written to the log file, not delivered. Set MAIL_MAILER and the SMTP details in .env to send real email. Email is on. Mailer: ….

### Import / export

Bring lists in from Excel or CSV, or take them out. Five short steps, and nothing is saved until you start the import.

Import suppliers from Excel or CSV and see where each list can be exported.

**What you can do here**

- Download the template, fill it in, import
- See what was imported and what was skipped

Import suppliers from Excel or CSV and see where each list can be exported.

- **Address:** `/import-export`
- **Where to find it:** Administrator: System > Import / export
- **Permission area:** System settings (view)
- **Table columns:** "When", "What", "By"
- **Buttons:** "Start again", "Back", "CSV template", "Excel template", "Check the file", "Another file", "Start the import", "Start the export", "Download again", "See what was imported / Open the list", "Import something else / Export something else"
- **Sections on the page:** "Latest imports and exports", "The file looks like this", "Your file", "What the file will hold"

**When there is nothing to show**

- Nothing you can use here: Your role cannot do this for any list. Ask an administrator.

**Notes on the page**

- Requests, orders, invoices, contracts and requisitions are created inside 48Source, where their approvals and rules apply. They can be exported, not imported.
- … rows found. The columns match the template. Nothing is saved yet.

**What each field must hold**

- `file: required|file|mimes:xlsx,csv,txt|max:4096`

## How to

### Create API key

1. Open Integrations (System > Integrations).
2. Fill in: What is the key for, Expires on.
3. Choose "Create key" to finish.

### Edit receiver … Add receiver

1. Open Integrations (System > Integrations).
2. Fill in: Name, Address that receives the messages.
3. Choose "Save" to finish.

## Rules the system enforces

- The file was read more than 30 minutes ago. Upload it again.
- Only an administrator can change integrations.
- Say what the key is for, in 3 to 120 characters, for example
- The expiry date cannot be in the past.
- Give a full address that starts with https://
- The address must be a public https:// address.
- Name the receiver in 3 to 120 characters.
- Choose at least one event to be told about.
- Only a message that was not delivered can be sent again.
- Choose what to export.
- This list cannot be imported.
- The first row of the file needs the column
- The file has no rows under its first row.
- The file has more than

## Messages you may see

- Check the file first.

## FAQ

Q: Where do I find Integrations, import and export?
A: Administrator: menu System > Integrations. Administrator: menu System > Email outbox. Administrator: menu System > Import / export.

Q: Who has the "view" permission in Integrations, import and export?
A: Administrator.

Q: Who has the "create" permission in Integrations, import and export?
A: Administrator.

Q: Who has the "edit" permission in Integrations, import and export?
A: Administrator.

Q: Who has the "approve" permission in Integrations, import and export?
A: Administrator.

Q: What can I do on the Integrations page?
A: You can use these buttons: "Create API key", "Add receiver", "Send waiting messages now", "API keys", "Notifications sent out", "File export instead", "Revoke", "Send a test", "Edit", "Switch off / Switch on", "Delete receiver", "Cancel", "Create key", "I have stored it", "Save", "Send again".

Q: What does the Integrations list show?
A: Its columns are: "Method", "Address", "What it does", "Needs", "Used for", "Key", "May", "Calls", "Last used", "Expires", "Status", "Time", "Direction", "Event", "Record", "System", "Attempts".

Q: How do I use "Create API key"?
A: 1) Open Integrations (System > Integrations). 2) Fill in: What is the key for, Expires on. 3) Choose "Create key" to finish.

Q: How do I use "Edit receiver … Add receiver"?
A: 1) Open Integrations (System > Integrations). 2) Fill in: Name, Address that receives the messages. 3) Choose "Save" to finish.

Q: What can I do on the Email outbox page?
A: You can use these buttons: "Send again".

Q: What does the Email outbox list show?
A: Its columns are: "When", "To", "Subject", "Area", "Status".

Q: What can I do on the Import / export page?
A: You can use these buttons: "Start again", "Back", "CSV template", "Excel template", "Check the file", "Another file", "Start the import", "Start the export", "Download again", "See what was imported / Open the list", "Import something else / Export something else".

Q: What does the Import / export list show?
A: Its columns are: "When", "What", "By".

Q: Why does the system refuse an action in Integrations, import and export?
A: It refuses when a rule is broken. The messages are: The file was read more than 30 minutes ago. Upload it again. | Only an administrator can change integrations. | Say what the key is for, in 3 to 120 characters, for example | The expiry date cannot be in the past. | Give a full address that starts with https:// | The address must be a public https:// address. | Name the receiver in 3 to 120 characters. | Choose at least one event to be told about. | Only a message that was not delivered can be sent again. | Choose what to export. | This list cannot be imported. | The first row of the file needs the column
