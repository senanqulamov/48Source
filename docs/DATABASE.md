# Database and seed data

## Reset a local database

```bash
php artisan migrate:fresh --seed
```

This drops every table, runs all migrations and then `DatabaseSeeder`. Check `APP_ENV` and `DB_DATABASE` before you run it. Do not use it on production or on a shared database.

`php artisan db:seed` on an already seeded local database adds nothing twice. If the database holds records that did not come from the seeder, the workflow seeders stop and say so.

In production and staging only the reference data is loaded (categories, currencies, feature flags, permissions).

## What the seeders create

All names, prices and documents are made up.

| Seeder | Creates |
|---|---|
| `ReferenceCatalogSeeder` | 12 category groups, 72 subcategories, 288 product types, 3 currencies, feature flags, the permission table |
| `BusinessIdentitySeeder` | 1 administrator, 105 buyers, 130 suppliers with one login each (120 approved, 10 pending) |
| `MarketplaceInventorySeeder` | 105 markets and stores with seller accounts, 783 offers (5 to 10 products per store), market workers |
| `ProcurementTransactionSeeder` | 240 requisitions and requests with 3 lines each, invitations by supplier specialty, quotations, awards, about 184 purchase orders in every status, receipts and invoices |
| `OperationalHistorySeeder` | 170 marketplace orders with tasks, 47 contracts with releases, supplier documents, scorecards, field assessments, information requests, Q&A, auctions, best-and-final rounds, messages, attachments, logs, notifications, budgets |
| `ExtendedWorkflowSeeder` | A company with sites, cost centres, projects and ledger accounts on the existing lines, warehouses and stock, supplier qualification, approval rules and stand-ins, service acts, credit notes, contract clauses, documents and amendments, integration examples |
| `FinanceDepthSeeder` | Exchange rates, project budgets, two category budgets near their limit, supplier bank accounts and early-payment terms, three payment runs (paid, approved, draft), catalogue contracts, delivery schedules |

The last two extend the dataset of the first five. Each runs once, also on a database that was seeded before the seeder existed. They do not change amounts or statuses of existing documents.

The seeded exchange rates and bank accounts are placeholders. Replace them before any real use.

## Accounts

One password is shared by all seeded accounts. It is printed to the terminal, or taken from `WORKFLOW_SEED_PASSWORD` in `.env`. It is not printed in CI.

- Admin: `admin@workflow.48source.test`
- Buyers: `workflow.buyer.0@example.test` to `workflow.buyer.104@example.test`
- Suppliers: `workflow.supplier.0@example.test` to `.129`
- Sellers: `workflow.seller.0@example.test` to `.104`
- Market workers: `workflow.market-worker.0@example.test` (stores with an even index)
- Field workers: `workflow.field-worker.0@example.test` (every third supplier)

## Files

- `database/seeders/DatabaseSeeder.php` is the entry point and calls the seeders above in order.
- `database/seeders/Support/Fixture.php` holds shared helpers: money, numbering, passwords, timestamps and the record of what was seeded.
- `workflow_fixture_records` lists every seeded row by batch. The extension seeders use it to find the records they build on.
- `database/factories/` is for tests only.
- `DemoSeeder`, `LargeDemoSeeder` and `RealisticWorkflowSeeder` are old names that call `DatabaseSeeder`. The tables `demo_records` and `demo_data_runs` are left over from them and are not used.

## Migrations

Migrations that have run on a live database are not renamed, merged or deleted. Add a new migration for every change.

Squashing the history into one schema file is possible later, but only after comparing the migration tables of all environments and testing both a new install and an upgrade.

## Currencies

Amounts in different currencies are added together only through the exchange rates kept on Spend & budgets. A currency without a rate is left out of the total and the page names it.
