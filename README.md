# 48Source

B2B procurement for buyers, suppliers and marketplace sellers: requisitions, requests for quotation, contracts, purchase orders, receipts, invoices and payments, with spend analytics, category and supplier-risk management, warehouse and transport logistics, and the buying team, in one application.

Built with Laravel 12 and Livewire 3. Pages change without a full reload. There is no JavaScript build step.

## Requirements

- PHP 8.3+ with pdo, mbstring, openssl, intl
- Composer
- MySQL 8 / MariaDB 10.11 (SQLite works for local use and for the tests)

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, or: touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

`migrate:fresh` drops every table first. Use it only on a local database.

The seeder fills a local database with a connected test dataset: suppliers, buyers, stores, requests, quotations, orders, receipts, invoices, contracts and so on. All of it is made up. In production and staging it loads reference data only. Details are in [docs/DATABASE.md](docs/DATABASE.md).

### Test accounts

The seeder prints one shared password to the terminal. To fix it, set `WORKFLOW_SEED_PASSWORD` in your local `.env` before seeding.

| Role | Login |
|---|---|
| Admin | `admin@workflow.48source.test` |
| Buyer | `workflow.buyer.0@example.test` |
| Supplier | `workflow.supplier.0@example.test` |
| Seller | `workflow.seller.0@example.test` |
| Market worker | `workflow.market-worker.0@example.test` |
| Field worker | `workflow.field-worker.0@example.test` |

### Scheduler and mail

One cron entry runs everything that is timed:

```
* * * * * php /path/to/artisan schedule:run
```

It closes requests, auctions and best-and-final rounds at their deadlines, expires contracts, sends reminders every hour, reminds suppliers of scheduled deliveries (07:00) and reports supplier risk to administrators (07:10).

Mail goes to `storage/logs/laravel.log` until `MAIL_MAILER` and the SMTP settings are set in `.env`.

### Tests

```bash
php artisan test
```

The suite covers the business rules of every module, permissions, data isolation between companies, and a render check of every page for every role. Run it on MySQL too before a release: SQLite accepts some queries that MySQL rejects.

## Roles

Admin, buyer, supplier, seller, market worker, field worker. Each module has View / Create / Edit / Approve rights per role. An administrator edits them under Users. The rights are checked on routes, menu entries, buttons and in every action.

The menu is grouped by area (Source, Buy, Suppliers, Contracts, Finance, Inventory and logistics, Insight, People, System), and related pages link to each other, for example Controlling and the Project system, or Inventory and Warehouse management.

## Modules

### Accounts and administration

| Feature | Notes | Where |
|---|---|---|
| Sign-in | Throttled login, password reset, email confirmation, optional six-digit code by email | `app/Livewire/Auth` |
| Supplier registration | Self-registration and a qualification form with documents, reviewed before the supplier can be invited | `/register`, `/qualification` |
| Users | Invite, edit, deactivate, history per user | `/users` |
| Companies and sites | Legal entities, delivery sites, cost centres, projects, ledger accounts | `/companies`, `/finance` |
| Approvals | One inbox. Steps by document type and amount, stand-ins while someone is away. Nobody approves their own document | `/approvals` |
| System | Service checks, feature flags, currencies, supplier import | `/system` |
| Inspector | Recomputes every stored figure, document chain and permission from the records and flags what does not add up | `/system/inspector` |
| Records | Notifications, activity log, email outbox, global search | `/notifications`, `/logs`, `/outbox`, `/search` |

### Sourcing

| Feature | Notes | Where |
|---|---|---|
| Requisitions | Internal purchase requests. The amount decides the approval chain. An approved requisition becomes a draft request | `/requisitions`, `RequisitionService` |
| Catalogue | Items of contracts that a buyer opened for direct ordering, with an optional limit per order | `/catalogue`, `CatalogueService` |
| Requests for quotation | Four-step wizard, sealed bids, public tenders, attachments, reminders, duplicate, reopen | `/rfqs`, `RfqService` |
| Information requests | Questions to suppliers before a request exists | `/rfis`, `RfiService` |
| Quotations | Per item, partial allowed, revise or withdraw until the deadline | `/quotes`, `QuoteService` |
| Questions and answers | A supplier asks, every invited supplier gets the answer without the name | request page, `QaService` |
| Comparison and award | Side-by-side prices, scoring presets, award scenarios, split award per item. Awarding above the lowest price needs a written reason | `/compare`, `AwardService` |
| Best and final, auction | One more round after closing, or a timed reverse auction where each supplier sees only its own rank | `BafoService`, `AuctionService` |
| Audit pack | Everything about one request as a ZIP: need, suppliers, quotations, award, orders, receipts, invoices, files | request page, `App\Support\AuditPack` |
| Guided buying | Routes each need to the channel and supplier set in the buying policies, and flags orders placed off policy | `/buying`, `BuyingGuide` |
| Category management | Each spend category on the Kraljic grid by value and supply risk, with a strategy and a savings pipeline | `/category-management`, `CategoryStrategy` |

### Contracts

| Feature | Notes | Where |
|---|---|---|
| Contracts | Price list, period, value ceiling, clauses, templates, documents with versions, amendments | `/contracts`, `ContractService` |
| Release orders | Call off quantities at contract prices. An accepted release becomes a purchase order | contract page |

### Orders and receiving

| Feature | Notes | Where |
|---|---|---|
| Purchase orders | Draft, issued, acknowledged, in transit, delivered, invoiced. Each step belongs to one side | `/orders`, `PurchaseOrderService` |
| Delivery schedules | A line split into several dates. Supplier reminded three days before, buyer told when a date is missed | order page, `ScheduleService` |
| Goods receipts | Per line, accepted and rejected quantity. Over-receipt is refused | order page, `ReceiptService` |
| Service acceptance | The supplier reports work done, the buyer accepts all or part. Only accepted work can be invoiced | `/services`, `ServiceActService` |
| Stock | Levels per warehouse, movements with a reason, counts, reorder list | `/market/stock`, `StockService` |

### Finance

| Feature | Notes | Where |
|---|---|---|
| Invoices | Three-way match against order prices and received quantities. A mismatch needs a written reason to be approved. Credit notes reduce what is paid | `/invoices`, `InvoiceService` |
| Payment runs | Approved invoices that are due, collected into a run, approved by a second person, exported as a bank file, marked paid | `/payment-runs`, `PaymentRunService` |
| Budgets | Per category, cost centre and project. An administrator chooses whether going over a budget is shown, warned about or refused | `/spend`, `BudgetService` |
| Exchange rates | Base currency and dated rates. Used only to add totals up. Document amounts are never converted | `/spend?tab=rates`, `RateService` |
| Reports | Spend by month, supplier, category and department, savings, service figures | `/spend`, `/savings`, `/kpi-reports` |
| Spend analysis | Committed spend over time, contract coverage, concentration and the long tail, and consolidation opportunities that start a request | `/spend-analysis`, `SpendAnalysisService` |
| Controlling | Cost centres against budget, with open commitment, actual spend, what is left and the variance | `/controlling`, `ControlService` |
| Project system | Projects against budget and committed spend, with a work breakdown and earned-value progress | `/project-control`, `ControlService` |
| Accounting | Journal export of approved and paid invoices, and an API for accounting systems | `/accounting`, [docs/integrations](docs/integrations/README.md) |

### Suppliers

| Feature | Notes | Where |
|---|---|---|
| Supplier record | Lifecycle with reasons, documents with expiry dates, action plan | `/suppliers`, `SupplierLifecycleService` |
| Scorecards | Quarterly marks. The form proposes marks from deliveries, rejections, prices and invoice mismatches of the quarter | supplier page, `SupplierInsightService` |
| Supplier 360 | Every supplier with risk, documents, scorecards and open actions in one list | `/supplier-360` |
| Supplier risk | A composite score from rating, delivery, disputes, compliance and spend concentration, with alerts and mitigation tasks | `/supplier-risk`, `RiskService` |
| Business network | Trading partners and the orders, invoices and messages exchanged with them | `/network`, `NetworkService` |
| Field assessments | A checklist filled in by the supplier's field worker and reviewed by the buyer | `/assessments`, `AssessmentService` |
| Messages | Conversations between the buyer side and one supplier | `/messages` |

### Marketplace

| Feature | Notes | Where |
|---|---|---|
| Shop | Products sold by several stores at their own price and stock | `/market`, `MarketService` |
| Basket and orders | One basket, one order per store. Checkout fails as a whole if a line no longer fits the stock | `/market/basket`, `/market/orders` |
| Sourcing from the market | Matching offers for each item of a request | `/market/sourcing` |
| Store side | Price list, Excel/CSV import, order confirmation, picking and delivery tasks | `/market/products`, `/market/tasks`, `SellerService` |

### Inventory and logistics

| Feature | Notes | Where |
|---|---|---|
| Inventory management | Stock value across warehouses, ABC class, turnover, a reorder worklist and slow-moving stock | `/inventory`, `InventoryService` |
| Warehouse management | Storage bins and the tasks that move stock through them: put away, pick, move and count | `/warehouse`, `WarehouseOps` |
| Transportation | Shipments built from inbound orders, assigned to a carrier and tracked to delivery, with on-time performance and freight spend | `/transport`, `TransportService` |

### People

| Feature | Notes | Where |
|---|---|---|
| Workforce | The procurement team: departments, reporting lines, approval authority and leave, synced from user accounts | `/workforce`, `WorkforceService` |

### Help

| Feature | Notes | Where |
|---|---|---|
| Handbook | Processes, pages, statuses and a glossary, filtered by role | `/handbook` |
| Assistant | Rule-based helpers: draft a request from a sentence, read quotations, point out unusual prices, suggest suppliers | `/assistant` |
| Ask 48Source | Answers questions in English, Azerbaijani or Russian from the handbook and the records the reader may see; administrators can teach answers. Read-only. Can be connected to a language model that writes its answers from the knowledge library, see [docs/assistant-model.md](docs/assistant-model.md) | `/ask`, `AskService` |
| Guided tour | Walks through the menu of the signed-in role | help button |

## Code layout

```
app/Models       Eloquent models
app/Services     Business rules, one service per area
app/Support      Money, Perm, Audit, Notifier, Nav, Translator
app/Livewire     One class per page
resources/views  Blade views and components
public/css       app.css (design system), extra.css (additions)
public/js/ui.js  Custom selects, date pickers, toasts, shortcuts
tests            Feature and unit tests
```

Rules live in services. A rule that refuses an action throws `App\Exceptions\BusinessRule`, and the page shows its message.

### Money

Amounts are integer cents, quantities integer thousandths (`App\Support\Money`). A line total is price x quantity, rounded half up. Floats are not used for money.

### Interface

`public/css/app.css` is the design system and is not edited by hand. Additions go to `extra.css`. Shared pieces are Blade components: `<x-dt>` (table with search, filters, column chooser, export), `<x-ph>` (page header), `<x-modal>`, `<x-drawer>`, `<x-tabs>`, `<x-strip>`.

`ui.js` replaces native selects and date inputs and re-applies itself after each Livewire update. Put `data-native` on a wrapper to keep a native control.

### Languages

English, Azerbaijani and Russian, chosen per user.

Views are written in English. `App\Support\Translator` translates the rendered page from `lang/ui/az.php` and `lang/ui/ru.php`, which are keyed by the English text. Sentences with a changing part are in `lang/ui/patterns.php`. The handbook has its own files in `lang/handbook/`.

To add or fix a translation, edit the line in both language files. `tests/Feature/LanguageTest.php` fails when a key exists in one language only. Text typed by users is never translated. PDFs, exports, the activity log and the audit pack are English only for now. The AZ and RU texts still need a review by native speakers.

### Files

Uploads go through the `files` disk: `storage/app/private` by default, S3-compatible storage with `FILES_DISK=s3`. Files are served only after an access check.

### Footer attribution

The "by ..." line under the logo is set with a command:

```bash
php artisan app:attribution "Name"
php artisan app:attribution --remove
```

## Deployment

- [docs/heroku.md](docs/heroku.md) for Heroku: MySQL add-on, file storage, scheduler, mail.
- Back up the database and the `files` disk.
- Check `config/session.php`, HTTPS and the queue worker for the target server.
- Never run `migrate:fresh` or the workflow seeder against production.
