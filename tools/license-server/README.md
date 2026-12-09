# 48Source license server (vendor only)

Runs on your own server (the HPE box), never on a customer machine. It proves a deployment has a paid
license by handing it a short, signed token. The app can check the signature but can never forge a token.

## Setup (once)
1. `php keygen.php` - makes `keys.php` (keep it secret). It prints `LICENSE_PUBLIC_KEY=...`.
2. Put that public key in every deployment's `.env`.

## Each deployment's `.env`
```
LICENSE_ENFORCE=true
LICENSE_SERVER=https://license.48team.space
LICENSE_INSTANCE=inst_9fQ2
LICENSE_KEY=<a long random secret, one per customer>
LICENSE_PUBLIC_KEY=<from keygen>
LICENSE_GRACE_DAYS=7
```

## Issuing / stopping
- `server.php` is the `/license/verify` endpoint the app calls. Replace `lookup()` with a read from your
  billing database: return a record while the customer is paid, `null` to refuse. On refusal the deployment
  runs for `LICENSE_GRACE_DAYS`, then locks itself.
- Manual offline token: `php sign.php inst_9fQ2 "Business - 50 seats" 50 30`, paste into the deployment's
  `license.token` setting.

## The honest limit
A customer who holds the source can, with effort, remove the check. This raises the effort and lets you
detect tampering, but the real enforcement is your signed license agreement. For customers who will not
accept that, host them on your own servers (SaaS) so they never get the code.
