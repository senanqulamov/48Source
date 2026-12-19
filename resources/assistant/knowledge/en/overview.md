# 48Source: overview

48Source is a procurement system. One application covers the whole purchase: a request to buy, sourcing from suppliers, contracts, orders, receipts, invoices, payment, stock and reporting. It works in English, Azerbaijani and Russian.

## Modules


### Sourcing

- **Requests & information requests**: The list of all requests for quotation with status, deadline and number of quotations.
- **Quotation comparison**: Quotations of one request side by side, item by item.
- **Category management**: Every spend category placed on the Kraljic grid by value and supply risk, each with a strategy and a savings pipeline.

### Orders & delivery

- **Purchase orders**: All purchase orders with status and delivery date.
- **Requisitions**: Internal requests to buy something, with their approval status.
- **Approvals**: Orders, contracts, contract amendments and invoices that wait for a decision, and the rules behind them.
- **Guided buying**: A desk that routes each need to the right channel and supplier from the buying policies, and shows the orders that went off policy.
- **Transportation**: Shipments built from inbound orders, assigned to a carrier and tracked to delivery, with on-time performance and freight spend.

### Contracts

- **Contracts**: Framework contracts with fixed prices.
- **Contract documents**: The files of every contract, contracts that end soon, the clause library and contract templates.

### Finance

- **Invoices & receipts**: Invoices checked against the order and what was received, and all goods receipts.
- **Service acceptance**: Acceptance acts for service lines of orders, and credit notes that reduce invoices.
- **Payment runs**: Approved invoices paid together on one day.
- **Tax & accounts**: Tax codes, cost centres, projects and ledger accounts, and the rules for using them.
- **Controlling**: Cost centres against their budget, with open commitment, actual spend, what is left and the variance.
- **Project system**: Projects against their budget and committed spend, with a work breakdown and earned-value progress.

### Spend analytics

- **Spend & budgets**: Committed spend by month, supplier, category and department, with budgets per category, cost centre and project, and the exchange rates used to add currencies up.
- **Savings**: What each award saved against the budget and against the average quotation.
- **Spend analysis**: Where the money goes: committed spend by month, how much is under contract, concentration and the long tail of small suppliers, and where savings leak.

### Marketplace

- **Marketplace & catalogue**: Categories group products and requests. They decide which suppliers are suggested for a request.
- **Field workers**: The people who work for your company or store.
- **Inventory management**: Stock across every warehouse: value, ABC class, turnover, what to reorder and what is not moving.
- **Warehouse management**: Storage bins and the tasks that move stock through them: put away on receipt, pick for despatch, move and count.

### Suppliers

- **Supplier directory & 360**: The supplier directory with status and rating.
- **Registration & qualification**: Field assessments assigned to you.
- **Supplier risk**: A single risk score for each supplier, built from the scorecard rating, delivery, disputes, compliance and spend concentration.
- **Business network**: Your trading partners and the documents exchanged with them: orders, invoices and messages in one place.

### Insight

- **Monitoring, SLA & KPI**: Service figures: response rate, on-time delivery, invoices matching first time, supplier comparison.
- **Assistant & Ask 48Source**: Rule-based helpers that save typing and reading. They follow fixed rules; they do not guess.
- **Workforce**: The people of the organisation: where they sit, who they report to, what they may approve and when they are away.

### Core

- **Sign-in and account**: Your own account.
- **Dashboard, search and notifications**: Your starting page. It shows what needs your attention first: things to do, deadlines, recent activity and key figures for your role.

### People

- **Messages**: Direct chats, groups, conversations with suppliers and threads about a document, all in one place.

### Sourcing

- **Invitations and quotations (supplier side)**: Every request you were invited to and the state of your quotation.

### People

- **Users & access and activity log**: Accounts, roles and what each role is allowed to do.

### Administration

- **Companies, sites and markets**: The legal entities that buy, and their delivery addresses.
- **Integrations, import and export**: The connection to the accounting system and other software.
- **System health, feature flags, inspector and control console**: Whether the database, cache, mail, scheduler and file storage are working.

## Roles

- **Administrator**: Runs the whole system for the buying company.
- **Buyer**: Buys for the company.
- **Supplier**: A company invited to quote and deliver.
- **Seller**: A store on the marketplace.
- **Market worker**: Works for a store.
- **Supplier field worker**: Checks things on site for a supplier.

## Processes

- **From a need to a request for quotation**: Someone in the company needs something. A requisition says what and why, gets approved, and becomes a request for quotation.
- **From a request for quotation to an award**: The buyer asks several suppliers for prices, compares the answers on equal terms and awards the request.
- **From a purchase order to delivery**: A purchase order moves through fixed steps. Each step belongs to one side.
- **From an invoice to payment**: An invoice is checked automatically against the order and against what was received. This is the three-way match.
- **Contracts and release orders**: A contract fixes prices with one supplier for a period. You then order against it without a new request each time.
- **Bringing in and managing a supplier**: A supplier is added, approved, kept up to date with documents, and scored after deliveries.
- **Buying on the marketplace**: For everyday goods, buy directly from the stores without a request for quotation.
- **Asking suppliers for information first**: Before asking for prices you can ask suppliers questions: what they can supply, lead times, certificates.
- **Field assessments**: When prices are not enough, a person checks on site and the result is attached to the request.
- **Approval of orders, contracts and invoices**: An administrator sets rules: which document, from which amount, who approves. A document that falls under a rule waits until every step is approved.
- **Supplier registration and qualification**: A new supplier answers a qualification form. A buyer reviews the answers and files before the supplier is approved.
- **Stock control in the marketplace**: Stock is kept per warehouse. Every change is a movement with a reason, so the balance can always be explained.
- **Paying invoices in a payment run**: Approved invoices are collected into one run, a second person approves it, and one bank file pays them together.
- **Ordering from the catalogue**: Items under a contract can be ordered straight from the catalogue. The price and the supplier are already agreed, so no new request is needed.