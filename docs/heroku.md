# Running 48Source on Heroku

## Database

48Source is developed and tested on MySQL (and MariaDB). Heroku has no MySQL of its own, so add a MySQL add-on from the Heroku marketplace and point the application at it:

```
heroku config:set DB_CONNECTION=mysql DB_HOST=... DB_PORT=3306 DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
```

The add-on shows these values on its page. Then run the migrations once:

```
heroku run php artisan migrate --force
```

## Uploaded files

A Heroku dyno forgets everything written to its disk whenever it restarts, which happens at least once a day. Uploaded documents (attachments, contract documents, supplier documents, service acts) must therefore live outside the dyno, in an S3 bucket or a service with the same API.

1. Add the storage library to the project, once, on your own machine, then commit and push:

```
composer require league/flysystem-aws-s3-v3 "^3.0"
```

2. Tell the application to use the bucket:

```
heroku config:set FILES_DISK=s3 AWS_ACCESS_KEY_ID=... AWS_SECRET_ACCESS_KEY=... AWS_DEFAULT_REGION=... AWS_BUCKET=...
```

For a service that is not Amazon, also set `AWS_ENDPOINT` and, when the service asks for it, `AWS_USE_PATH_STYLE_ENDPOINT=true`.

Without `FILES_DISK=s3` the files stay in `storage/app/private`, as they do on your own computer. Files uploaded there before the switch are not copied to the bucket by themselves.

## Sessions, cache and the queue

Keep `SESSION_DRIVER=database`, `CACHE_STORE=database` and `QUEUE_CONNECTION=database`: they use the database, not the disk.

## Scheduled work

Reminders, contract expiry, deadline closing, delivery schedule reminders (07:00) and supplier risk alerts (07:10) run from the scheduler. Add the Heroku Scheduler add-on and let it run this every ten minutes:

```
php artisan schedule:run
```

## Mail

Set the `MAIL_` values of your mail service. Emails are written in the language of the person who receives them.
