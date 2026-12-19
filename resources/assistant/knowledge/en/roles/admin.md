# Administrator

Runs the whole system for the buying company.

Everything a buyer can do, plus users and roles, categories, markets, monitoring, system pages, tax and accounts.

## Permission area

| Permission area | View | Create | Edit | Approve |
|---|---|---|---|---|
| RFQs | yes | yes | yes | yes |
| Quotations | yes | yes | yes | yes |
| Purchase orders | yes | yes | yes | yes |
| Suppliers | yes | yes | yes | yes |
| Products & markets | yes | yes | yes | yes |
| Field assessments | yes | yes | yes | yes |
| Reports | yes | yes | yes | yes |
| Users & access | yes | yes | yes | yes |
| System settings | yes | yes | yes | yes |
| Requisitions | yes | yes | yes | yes |
| Contracts | yes | yes | yes | yes |
| Invoices & receipts | yes | yes | yes | yes |
| Marketplace orders | yes | yes | yes | yes |
| Spend & savings | yes | yes | yes | yes |
| Guided buying | yes | yes | yes | yes |
| Business network | yes | yes | yes | yes |

## Where to find it

### Overview

- **Dashboard** (`/dashboard`): Your start page: what needs you today, and charts of your requests and orders.

### Source

- **RFQs** (`/rfqs`): Requests for quotation. Create one, invite suppliers and follow it to the award.
- **Compare quotations** (`/compare`): Closed requests with quotations. Compare them side by side, run a best-and-final round or an auction, then award.
- **Information requests** (`/rfis`): Questions to suppliers before prices are asked.
- **Guided buying** (`/buying`): Guided buying: the right channel and supplier for each need, and orders that went off policy.
- **Category management** (`/category-management`): Each spend category on the Kraljic grid, with a strategy and a savings target.

### Buy

- **Requisitions** (`/requisitions`): Internal requests to buy. They pass an approval chain before becoming a request for quotation.
- **Catalogue** (`/catalogue`): 
- **Purchase orders** (`/orders`): Purchase orders from awards. Follow each one from issue to delivery, record receipts and invoices.
- **Approvals** (`/approvals`): Orders, contracts and invoices waiting for approval, the rules and the stand-ins.
- **Transportation** (`/transport`): Shipments from inbound orders, carriers and on-time delivery.

### Suppliers

- **Suppliers** (`/suppliers`): Every supplier with status, rating and a 360 page with documents, scorecards and risk.
- **Supplier 360** (`/supplier-360`): Every supplier with risk, documents, scorecards and open actions in one list.
- **Supplier risk** (`/supplier-risk`): Supplier risk scored from rating, delivery, disputes, compliance and spend concentration.
- **Supplier registration** (`/supplier-registration`): Suppliers that sent the qualification form, and the form itself.
- **Business network** (`/network`): Your trading partners and the orders and invoices exchanged with them.

### Contracts

- **Contracts** (`/contracts`): Framework contracts with fixed prices. Place release orders against them.
- **Contract documents** (`/contract-documents`): The files of every contract with their versions, and the contracts that end soon.

### Finance

- **Invoices & receipts** (`/invoices`): Invoices checked against the order and what was received, and all goods receipts.
- **Service acceptance** (`/services`): Work done on service orders, accepted in full or in part, and credit notes that correct invoices.
- **Payment runs** (`/payment-runs`): 
- **Spend & budgets** (`/spend`): Committed spend by month, supplier and category, with a yearly budget per category.
- **Savings** (`/savings`): What each award saved against the budget and against the average quotation.
- **Spend analysis** (`/spend-analysis`): Spend analysis: contract coverage, concentration, the long tail and where savings leak.
- **Controlling** (`/controlling`): Cost centres against their budget and the spend committed to them.
- **Project system** (`/project-control`): Projects against their budget and committed spend, with milestones.
- **Tax & accounts** (`/finance`): 

### Inventory & logistics

- **Products** (`/market/catalogue`): Every product the stores list, with its sellers, lowest price and stock.
- **Stock control** (`/market/stock`): Stock in every warehouse: on hand, reserved, movements, counts and what to reorder.
- **Inventory** (`/inventory`): Stock value across warehouses, what to reorder and recent movements.
- **Warehouse management** (`/warehouse`): Storage bins and warehouse tasks: put away, pick, move and count.
- **Categories** (`/categories`): Categories decide which suppliers are suggested for a request.
- **Markets** (`/market/markets`): The markets, what is sold in each, and how many stores and workers they have.
- **Marketplace orders** (`/market/orders`): Marketplace orders, one per store.

### Insight

- **Assistant** (`/assistant`): Rule-based helpers: draft a request from a sentence, read quotations, suggest suppliers.
- **Ask 48Source** (`/ask`): The built-in helper. Review its answers, see what it could not answer and teach it.
- **RFQ monitoring** (`/monitoring`): Active requests against their deadlines, and everything that is overdue.
- **SLA tracker** (`/sla`): Reminders the system sends and the rules behind them.
- **KPI reports** (`/kpi-reports`): Service figures: response rate, on-time delivery, invoices matching first time.

### People

- **Workforce** (`/workforce`): The workforce: departments, approval authority and leave.
- **Users & access** (`/users`): Accounts, roles and what each role is allowed to do.
- **Messages** (`/messages`): Direct chats, groups, conversations with suppliers and threads about a document.

### System

- **Notifications** (`/notifications`): Everything the system told you.
- **Logs** (`/logs`): Who did what and when.
- **System health** (`/system/health`): Whether the database, cache, mail, scheduler and file storage are working.
- **Inspector** (`/system/inspector`): Every stored figure, document chain and permission worked out again from its records, and what does not add up.
- **Companies & sites** (`/companies`): The legal entities that buy and the sites goods are delivered to.
- **Integrations** (`/integrations`): API keys for other systems, notifications sent out and the log of both.
- **Feature flags** (`/system/flags`): Switch optional features on or off for the whole organisation.
- **Import / export** (`/import-export`): Import suppliers from Excel or CSV and see where each list can be exported.
- **Email outbox** (`/outbox`): Every email the system wrote, and whether it went out.
- **Demo requests** (`/demo-requests`): People who asked for a demonstration on the public page.
- **Feedback** (`/feedback`): What people sent with a double click on a page.
- **Accounting export** (`/accounting`): Export approved invoices as journal lines for your accounting system.

## First steps

1. Open Users & access and invite your colleagues with the right role
2. Check what each role may view and edit
3. Add or import your suppliers
4. Set up categories so suppliers are suggested for requests
5. Choose the default tax code and add cost centres
6. Look at System health and the SLA tracker to confirm reminders run

## FAQ

Q: What can a Administrator do?
A: Everything a buyer can do, plus users and roles, categories, markets, monitoring, system pages, tax and accounts.

Q: Which pages does a Administrator see?
A: Overview: Dashboard; Source: RFQs, Compare quotations, Information requests, Guided buying, Category management; Buy: Requisitions, Catalogue, Purchase orders, Approvals, Transportation; Suppliers: Suppliers, Supplier 360, Supplier risk, Supplier registration, Business network; Contracts: Contracts, Contract documents; Finance: Invoices & receipts, Service acceptance, Payment runs, Spend & budgets, Savings, Spend analysis, Controlling, Project system, Tax & accounts; Inventory & logistics: Products, Stock control, Inventory, Warehouse management, Categories, Markets, Marketplace orders; Insight: Assistant, Ask 48Source, RFQ monitoring, SLA tracker, KPI reports; People: Workforce, Users & access, Messages; System: Notifications, Logs, System health, Inspector, Companies & sites, Integrations, Feature flags, Import / export, Email outbox, Demo requests, Feedback, Accounting export

Q: Can a Administrator create RFQs?
A: Yes.

Q: Can a Administrator edit RFQs?
A: Yes.

Q: Can a Administrator approve RFQs?
A: Yes.

Q: Can a Administrator create Quotations?
A: Yes.

Q: Can a Administrator edit Quotations?
A: Yes.

Q: Can a Administrator approve Quotations?
A: Yes.

Q: Can a Administrator create Purchase orders?
A: Yes.

Q: Can a Administrator edit Purchase orders?
A: Yes.

Q: Can a Administrator approve Purchase orders?
A: Yes.

Q: Can a Administrator create Suppliers?
A: Yes.

Q: Can a Administrator edit Suppliers?
A: Yes.

Q: Can a Administrator approve Suppliers?
A: Yes.

Q: Can a Administrator create Products & markets?
A: Yes.

Q: Can a Administrator edit Products & markets?
A: Yes.

Q: Can a Administrator approve Products & markets?
A: Yes.

Q: Can a Administrator create Field assessments?
A: Yes.

Q: Can a Administrator edit Field assessments?
A: Yes.

Q: Can a Administrator approve Field assessments?
A: Yes.

Q: Can a Administrator create Reports?
A: Yes.

Q: Can a Administrator edit Reports?
A: Yes.

Q: Can a Administrator approve Reports?
A: Yes.

Q: Can a Administrator create Users & access?
A: Yes.

Q: Can a Administrator edit Users & access?
A: Yes.

Q: Can a Administrator approve Users & access?
A: Yes.

Q: Can a Administrator create System settings?
A: Yes.

Q: Can a Administrator edit System settings?
A: Yes.

Q: Can a Administrator approve System settings?
A: Yes.

Q: Can a Administrator create Requisitions?
A: Yes.

Q: Can a Administrator edit Requisitions?
A: Yes.

Q: Can a Administrator approve Requisitions?
A: Yes.

Q: Can a Administrator create Contracts?
A: Yes.

Q: Can a Administrator edit Contracts?
A: Yes.

Q: Can a Administrator approve Contracts?
A: Yes.

Q: Can a Administrator create Invoices & receipts?
A: Yes.

Q: Can a Administrator edit Invoices & receipts?
A: Yes.

Q: Can a Administrator approve Invoices & receipts?
A: Yes.

Q: Can a Administrator create Marketplace orders?
A: Yes.

Q: Can a Administrator edit Marketplace orders?
A: Yes.

Q: Can a Administrator approve Marketplace orders?
A: Yes.

Q: Can a Administrator create Spend & savings?
A: Yes.

Q: Can a Administrator edit Spend & savings?
A: Yes.

Q: Can a Administrator approve Spend & savings?
A: Yes.

Q: Can a Administrator create Guided buying?
A: Yes.

Q: Can a Administrator edit Guided buying?
A: Yes.

Q: Can a Administrator approve Guided buying?
A: Yes.

Q: Can a Administrator create Business network?
A: Yes.

Q: Can a Administrator edit Business network?
A: Yes.

Q: Can a Administrator approve Business network?
A: Yes.
