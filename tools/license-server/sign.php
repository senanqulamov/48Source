<?php

/* Sign one license token manually. Usage: php sign.php <instance> <plan> <seats> <days> */
require __DIR__.'/lib.php';
[$self, $instance, $plan, $seats, $days] = $argv + [null, null, null, null, 30];
if (! $instance || ! $plan) {
    fwrite(STDERR, "Usage: php sign.php <instance> <plan> <seats> <days>\n");
    exit(1);
}
echo license_sign(['instance' => $instance, 'plan' => $plan, 'seats' => (int) $seats, 'issued' => time(), 'exp' => time() + ((int) $days) * 86400])."\n";
