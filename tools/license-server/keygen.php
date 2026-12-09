<?php

/** One time: make a keypair. Keep keys.php secret; put public_key in the app's LICENSE_PUBLIC_KEY env. */
if (is_file(__DIR__.'/keys.php')) {
    fwrite(STDERR, "keys.php already exists. Delete it first only if you really want new keys (this invalidates every issued license).\n");
    exit(1);
}
$kp = sodium_crypto_sign_keypair();
$pub = base64_encode(sodium_crypto_sign_publickey($kp));
$sec = base64_encode(sodium_crypto_sign_secretkey($kp));
file_put_contents(__DIR__.'/keys.php', "<?php\n\nreturn ".var_export(['public' => $pub, 'secret' => $sec], true).";\n");
chmod(__DIR__.'/keys.php', 0600);
echo "Keypair written to keys.php (keep it secret).\n\n";
echo "Put this in the 48Source environment of every deployment:\n  LICENSE_PUBLIC_KEY=$pub\n";
