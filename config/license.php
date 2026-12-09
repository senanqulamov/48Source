<?php

/*
 | License validation. Each deployment carries a license key and checks it with the vendor's license
 | server. The check is signed: the server holds the private key, this application carries only the
 | public key and can verify but never forge a license. If the server cannot be reached, the last good
 | license keeps it running for the grace period, then it locks. Off until you configure it below.
 */
return [
    'enforce' => env('LICENSE_ENFORCE', false),
    'server' => rtrim((string) env('LICENSE_SERVER', ''), '/'),
    'instance' => env('LICENSE_INSTANCE', ''),
    'key' => env('LICENSE_KEY', ''),
    'public_key' => env('LICENSE_PUBLIC_KEY', ''),
    'grace_days' => (int) env('LICENSE_GRACE_DAYS', 7),
    'check_minutes' => (int) env('LICENSE_CHECK_MINUTES', 180),
];
