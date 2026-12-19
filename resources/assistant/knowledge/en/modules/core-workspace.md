# Dashboard, search and notifications

Your starting page. It shows what needs your attention first: things to do, deadlines, recent activity and key figures for your role.

- **Module:** Core

## Who can use it

| Role | View | Create | Edit | Approve |
|---|---|---|---|---|
| Administrator | yes | no | no | no |
| Buyer | yes | no | no | no |
| Supplier | yes | no | no | no |
| Seller | yes | no | no | no |
| Market worker | no | no | no | no |
| Supplier field worker | yes | no | no | no |

## How it works

- When a role has 15 pages or more, the menu on the left shows groups. A click on a group opens its pages beside it, and the page you are on stays as a row under its group.
- All pages at the top of the menu, or Ctrl+/, opens a window with every page and a search field. The star next to a page pins it to the top of the menu; pins are kept in the browser you use.
- At the bottom right of every page there are two buttons: Ask (Ctrl+J) opens the assistant and the round button above it (Ctrl+M) opens Messages.

## Pages

### Good morning … Good afternoon … Good evening

You have 

**Dashboard.** Your starting page. It shows what needs your attention first: things to do, deadlines, recent activity and key figures for your role.

**What you can do here**

- Open any item to go straight to the record
- See counts of open requests, orders and invoices

Your start page: what needs you today, and charts of your requests and orders.

- **Address:** `/dashboard`
- **Where to find it:** Administrator: Overview > Dashboard; Buyer: Workspace > My dashboard; Supplier: Workspace > Dashboard; Seller: Workspace > Dashboard; Supplier field worker: My work > Dashboard
- **Figures at the top:** "Open requests", "Ready to compare (closed, with quotations)", "Orders to issue (draft purchase orders)", "Awaiting delivery", "Requests to answer (open and not yet quoted)", "Quotations under review (submitted, no decision yet)", "Orders needing action", "Requests won (all time)", "New orders (waiting to be confirmed)", "Open tasks (pick or deliver)", "Products on sale (with stock)", "Sales this month (not counting cancelled orders)"
- **Table columns:** "Request", "Status", "Deadline", "Quotes"
- **Buttons:** "Create RFQ", "All requests", "New RFQ", "Open notifications", "All sales"
- **Sections on the page:** "Requires attention - Most urgent first", "Latest requests", "Recent activity - Everyone … Your actions", "Requests to answer - Soonest deadline first", "Latest orders", "Orders needing action", "Low stock - Under the smallest order", "Your field assessments"

**When there is nothing to show**

- Nothing needs you right now: Deadlines, comparisons and orders to issue will appear here.
- No requests yet: Create your first request for quotation to ask suppliers for prices.
- Nothing waiting for you: New invitations appear here as soon as a buyer publishes a request.
- No orders yet: When you win a request, the purchase order appears here.
- Your account is not linked to a store yet: Ask an administrator to add you to your store under Markets & stores. Notifications and settings already work.
- Nothing waiting: New orders and open tasks appear here.
- No field assessments yet: When a buyer asks for a site check, it appears here.

**Notes on the page**

- … supplier… waiting for approval. Review now
- ($supplier->status === 'pending')Your account is waiting for approval. An administrator reviews new suppliers before they can receive invitations or send quotations. Your supplier account is …. You cannot respond to requests. …

### Search

Type a request number, title, order number or supplier name. … Results for “

The search box in the top bar finds requests, orders, suppliers, invoices and more by number or name.

**What you can do here**

- Press Ctrl and K together to jump to it from anywhere
- Results appear while you type; press Enter for the full list

**Tip:** You only see records you are allowed to see.

- **Address:** `/search`
- **Where to find it:** Not in the menu: opened from another page
- **Sections on the page:** "Requests", "Purchase orders", "Suppliers"

**When there is nothing to show**

- Start typing: At least two characters.
- Nothing found: Check the spelling or try fewer words.

### Notifications

Everything that needs your attention, newest first. Click one to go straight to the record.

Everything the system has told you: invitations, approvals waiting, status changes, reminders.

**What you can do here**

- Open the bell in the top bar for the latest
- Mark as read, or open the record a notification is about

Everything the system told you.

- **Address:** `/notifications`
- **Where to find it:** Administrator: System > Notifications
- **Buttons:** "Mark all as read", "! $n->read_at])>…General …"

**When there is nothing to show**

- No unread notifications … No notifications yet: You are told here when a request, quotation or order needs you.

### Handbook

Every process, every page and every status, explained for your role. Search, or pick a topic.

- **Address:** `/handbook`
- **Where to find it:** Not in the menu: opened from another page
- **Table columns:** "Role", "Who it is", "Works with", "Step", "From an estimated total of", "Page", "What it is for", "Request 4", "Deadline", "Quotations", "Status", "What it means", "Reminder", "Who is told", "When", "Days"
- **Buttons:** "Print", "Clear search", "Show me", "Show", "Open", "All processes", "Close", "Open this page"
- **Sections on the page:** "Your first day", "The screen", "Help inside the application - The round i button in the top bar", "Signing in", "Roles - What you see depends on your role and on what the administrator allows", "Steps", "Approval steps - Set by your company", "Good to know", "Questions people ask here", "What each part does - The numbers match the example", "Every reminder", "How tax gets onto a document", "Where the cost belongs"

**When there is nothing to show**

- Nothing found: Try a shorter word.

**Notes on the page**

- You are reading the handbook as another role sees it. Links to pages are switched off here.
- To open a record, choose anywhere on its row. With the keyboard, move to the row with Tab and press Enter.
- Colours mean the same everywhere: blue is in progress, amber is waiting or needs attention, green is done, red is stopped or refused.
- An administrator changes the adjustable numbers on the SLA tracker page.
- If no reminders arrive, an administrator opens the SLA tracker. When the hourly check has never run, that page shows what the server needs.

## Messages you may see

- All notifications marked as read.

## FAQ

Q: Where do I find Dashboard, search and notifications?
A: Administrator: menu Overview > Dashboard. Buyer: menu Workspace > My dashboard. Supplier: menu Workspace > Dashboard. Seller: menu Workspace > Dashboard. Supplier field worker: menu My work > Dashboard. Administrator: menu System > Notifications.

Q: Who has the "view" permission in Dashboard, search and notifications?
A: Administrator, Buyer, Supplier, Seller, Supplier field worker.

Q: What can I do on the Good morning … Good afternoon … Good evening page?
A: You can use these buttons: "Create RFQ", "All requests", "New RFQ", "Open notifications", "All sales".

Q: What does the Good morning … Good afternoon … Good evening list show?
A: Its columns are: "Request", "Status", "Deadline", "Quotes".

Q: What can I do on the Notifications page?
A: You can use these buttons: "Mark all as read", "! $n->read_at])>…General …".

Q: What can I do on the Handbook page?
A: You can use these buttons: "Print", "Clear search", "Show me", "Show", "Open", "All processes", "Close", "Open this page".

Q: What does the Handbook list show?
A: Its columns are: "Role", "Who it is", "Works with", "Step", "From an estimated total of", "Page", "What it is for", "Request 4", "Deadline", "Quotations", "Status", "What it means", "Reminder", "Who is told", "When", "Days".

Q: How do I find a page in the long menu?
A: The menu shows groups. Click a group to see its pages beside it; the page you are on stays as a row under its group. All pages at the top of the menu, or Ctrl+/, opens every page with a search field. The star there pins a page to the top of your menu.
