<?php

/*
 | Minimal license endpoint for the vendor server (the HPE box). Deploy behind HTTPS at, for example,
 | https://license.48team.space/license/verify . The app POSTs {instance, key}; when your billing records
 | say the customer is paid, return a freshly signed token. Replace lookup() with your real billing read.
 */
require __DIR__.'/lib.php';
header('Content-Type: application/json');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$record = lookup((string) ($in['instance'] ?? ''), (string) ($in['key'] ?? ''));
if (! $record) {
    http_response_code(402);
    echo json_encode(['error' => 'no active license']);
    exit;
}
echo json_encode(['token' => license_sign(['instance' => $in['instance'], 'plan' => $record['plan'], 'seats' => $record['seats'], 'issued' => time(), 'exp' => $record['paid_until']])]);

/** DEMO: reads customers.json next to this script. Swap for your database. Return null to refuse (then the instance locks after its grace period). */
function lookup(string $instance, string $key): ?array
{
    $db = @json_decode(@file_get_contents(__DIR__.'/customers.json'), true) ?: [];
    $row = $db[$instance] ?? null;
    if (! $row || ! hash_equals((string) ($row['key'] ?? ''), $key) || ($row['paid_until'] ?? 0) < time()) {
        return null;
    }

    return ['plan' => $row['plan'], 'seats' => (int) $row['seats'], 'paid_until' => (int) $row['paid_until']];
}
