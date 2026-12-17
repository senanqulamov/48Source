# API, webhooks and file exchange

Other systems read and write 48Source through an API. Every call carries `Authorization: Bearer <key>`; keys are made under System > Integrations.

| Method | Path | Needs a write key |
|---|---|---|
| GET | `/api/v1/ping` | no |
| GET | `/api/v1/suppliers` | no |
| GET | `/api/v1/purchase-orders` | no |
| GET | `/api/v1/purchase-orders/{number}` | no |
| GET | `/api/v1/receipts` | no |
| GET | `/api/v1/invoices` | no |
| GET | `/api/v1/invoices/{number}` | no |
| GET | `/api/v1/master-data` | no |
| POST | `/api/v1/invoices/{number}/paid` | yes |
| POST | `/api/v1/{type}/{id}/synced` | yes |


---

<!-- source: docs/DATABASE.md -->

## Connecting an accounting system to 48Source

48Source does not post to the general ledger. It hands over what was ordered, received and approved for payment,
and it takes back two facts: "this document is booked under our number" and "this invoice is paid".
Everything below works over HTTPS with JSON, so any system can use it: 1C, SAP Business One, Dynamics, Odoo or a script.

## 1. Make a key

System > Integrations > API keys > New key.

- `read` is enough to fetch documents.
- `write` is needed to mark documents as booked or paid.
- The key is shown once. Store it in the accounting system, not in a file that is shared.
- A key can be limited in time and revoked at any moment. Every call is listed on the Log tab.

Every request carries the key:

```
Authorization: Bearer <key>
Accept: application/json
```

Check the connection:

```
curl -H "Authorization: Bearer $KEY" https://<your-48source>/api/v1/ping
```

## 2. What can be read

| Call | Gives |
| --- | --- |
| `GET /api/v1/suppliers` | Suppliers. Filter: `status=approved` |
| `GET /api/v1/purchase-orders` | Orders that left draft, with lines, tax, cost centre, project, ledger account, company and site |
| `GET /api/v1/purchase-orders/{number}` | One order |
| `GET /api/v1/receipts` | Goods receipts with accepted and rejected quantities |
| `GET /api/v1/invoices` | Invoices with lines, tax, credit notes applied and the amount left to pay |
| `GET /api/v1/invoices/{number}` | One invoice |
| `GET /api/v1/master-data` | Tax codes, cost centres and ledger accounts |

Lists share these parameters:

- `page`, `per_page` (1 to 100, default 50). The answer has `meta.page`, `meta.last_page`, `meta.total`.
- `updated_since=2026-11-30T08:00:00Z` gives only what changed since then.
- `status=...` filters by status. Orders and invoices also take `not_synced=1`: only documents you have not marked as booked.

Money is a string with two decimals in the currency of the document (`"1180.00"`). Quantities are strings with up to three decimals.

## 3. What can be written

Mark a document as booked, with your own number:

```
curl -X POST -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" \
  -d '{"external_ref":"1C-00004512"}' \
  https://<your-48source>/api/v1/invoices/INV-2026-0007/synced
```

The same call exists for `suppliers/{id}` and `purchase-orders/{number}`. `external_ref` is up to 80 characters.

Mark an approved invoice as paid:

```
curl -X POST -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" \
  -d '{"paid_at":"2026-12-04","external_ref":"PAY-000981"}' \
  https://<your-48source>/api/v1/invoices/INV-2026-0007/paid
```

- Only an invoice in status `approved` can be paid. Another status answers `409`.
- Calling it again for an invoice that is already paid answers `200` and changes nothing, so a retry is safe.
- The supplier is told, and the payment shows in the history of the order.

## 4. The usual exchange

Run this on a schedule, for example every 15 minutes:

1. `GET /invoices?status=approved&not_synced=1` and page through the answer.
2. For each invoice, create the purchase document in the accounting system. Use `supplier.external_ref` to find the counterparty, and the `cost_centre`, `ledger_account`, `tax_code` of each line.
3. `POST /invoices/{number}/synced` with the number of the created document.
4. When the bank payment is booked, `POST /invoices/{number}/paid`.

Suppliers are matched once: read `GET /suppliers?status=approved`, find or create the counterparty, then `POST /suppliers/{id}/synced` with the counterparty code.

## 5. Being told instead of asking (webhooks)

System > Integrations > Webhooks. 48Source sends a `POST` with JSON to your address when something happens:
`order.issued`, `order.cancelled`, `receipt.posted`, `invoice.approved`, `invoice.paid`, `supplier.approved`.

Headers:

- `X-48Source-Event`: the event name
- `X-48Source-Delivery`: the number of this delivery, the same on every retry
- `X-48Source-Signature`: `sha256=` followed by the HMAC-SHA256 of the raw body with the secret of the webhook

Check the signature before trusting the body:

```php
$expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
if (! hash_equals($expected, $_SERVER['HTTP_X_48SOURCE_SIGNATURE'] ?? '')) { http_response_code(401); exit; }
```

Answer with any `2xx` within 8 seconds. Otherwise the delivery is tried again after 1, 5, 30 and 120 minutes and then
marked as failed; it can be sent again by hand from the Log tab. Deliveries are sent by the scheduler
(`php artisan schedule:run` every minute, or `php artisan integrations:send`).

## 6. Errors and limits

| Code | Meaning |
| --- | --- |
| 401 | The key is missing, wrong, revoked or expired |
| 403 | The key has no `write` scope |
| 404 | The document was not found |
| 409 | The document is in a status that does not allow the action |
| 422 | A value is missing or wrong; `message` says which |
| 429 | Too many calls. Wait for the number of seconds in `Retry-After` |

Errors have the shape `{"error":"...","message":"..."}`.

## 7. 1C

`1c/Source48Exchange.bsl` is a sample common module for 1C:Enterprise 8.3 that does steps 1 to 4 above.

It is a starting point, not a finished extension: it was written against this API but **was not run inside 1C**,
because document and catalogue names differ between configurations (Accounting 3.0, Trade Management, ERP, a local
Azerbaijani configuration). Your 1C developer has to fill in the two procedures marked `TODO` - how a purchase
document is created and how a counterparty is found - and test it on a copy of the database.
