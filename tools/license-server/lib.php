<?php

/** Shared signing helpers. Needs the PHP sodium extension (bundled with PHP 8). */
function license_keys(): array
{
    $path = __DIR__.'/keys.php';
    if (! is_file($path)) {
        fwrite(STDERR, "keys.php not found. Run: php keygen.php\n");
        exit(1);
    }

    return require $path;
}

function license_sign(array $claims): string
{
    $secret = base64_decode(license_keys()['secret']);
    $payload = json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $sig = sodium_crypto_sign_detached($payload, $secret);

    return license_b64url($payload).'.'.license_b64url($sig);
}

function license_b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}
