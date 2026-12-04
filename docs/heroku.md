# Running 48Source on Heroku

## Database

48Source runs on MySQL or MariaDB. Add a MySQL add-on from the Heroku marketplace and set:

```
heroku config:set DB_CONNECTION=mysql DB_HOST=... DB_PORT=3306 DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
```

The add-on shows these values on its page. Then run the migrations once:

```
heroku run php artisan migrate --force
```

## Uploaded files

A Heroku dyno loses its disk on every restart, at least once a day. Uploaded documents have to be kept in an S3 bucket or a service with the same API.

1. Add the storage library, commit and push:

```
composer require league/flysystem-aws-s3-v3 "^3.0"
```

2. Point the application at the bucket:

```
heroku config:set FILES_DISK=s3 AWS_ACCESS_KEY_ID=... AWS_SECRET_ACCESS_KEY=... AWS_DEFAULT_REGION=... AWS_BUCKET=...
```

For a service that is not Amazon, also set `AWS_ENDPOINT` and, when the service asks for it, `AWS_USE_PATH_STYLE_ENDPOINT=true`.

Without `FILES_DISK=s3` files stay in `storage/app/private`. Files uploaded before the switch are not copied to the bucket.

## Sessions, cache and the queue

Keep `SESSION_DRIVER=database`, `CACHE_STORE=database` and `QUEUE_CONNECTION=database`: they use the database, not the disk.

## Scheduled work

Reminders, contract expiry, deadline closing, delivery schedule reminders (07:00) and supplier risk alerts (07:10) run from the scheduler. Add the Heroku Scheduler add-on and let it run this every ten minutes:

```
php artisan schedule:run
```

## Mail

Set the `MAIL_` values of your mail service. Emails are written in the language of the person who receives them.
