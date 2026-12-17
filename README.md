# Halite-Legacy

See [Halite](https://github.com/paragonie/halite) for documentation, etc.

This library allows you to side-load an unsupported legacy version of Halite
into your application in order to migrate data to the newest version.

> ### Important
> 
> **This library is out of scope for any bug bounty programs!**
>
> Please refer to Halite for a library that is in-scope.

## Installing

Use Composer.

```
composer require paragonie/halite-legacy
```

## Migrating from Halite v5 to v6

The `ParagonIE\HaliteLegacy\V5` namespace contains Halite 5.2.0 and requires
PHP 8.1 or newer. It can read both v5 formats, including data written by
5.1.6 and earlier. Halite v6 requires PHP 8.5 or newer.

If any readers still run 5.1.4 or earlier, upgrade them to 5.1.6 first.
The bundled V5 writer emits the newer 5.2.0 format, which those older
readers cannot decrypt.

1. Deploy readers that handle both v5 and v6 everywhere, including background
   workers. Keep writing v5 until every reader can decrypt v6 messages.
2. Switch writers to v6. Re-encrypt old records as you read them or in a batch.
   Keep the v5 key available until all old records and backups have been migrated.

### Migrating a symmetric message

This example assumes Halite v6 is installed alongside this library. Load each
key with its own version of `KeyFactory`. Use the same associated data that was
supplied when the message was encrypted, or an empty string if none was used.

```php
<?php
use ParagonIE\ConstantTime\Base64UrlSafe;
use ParagonIE\Halite\KeyFactory;
use ParagonIE\Halite\Symmetric\Crypto;
use ParagonIE\HaliteLegacy\V5\KeyFactory as V5KeyFactory;
use ParagonIE\HaliteLegacy\V5\Symmetric\Crypto as V5Crypto;
use ParagonIE\HaliteLegacy\VersionHelper;

$v5Key = V5KeyFactory::loadEncryptionKey($v5KeyPath);
$v6Key = KeyFactory::loadEncryptionKey($v6KeyPath);

// Halite encodes messages as URL-safe Base64 by default.
$raw = Base64UrlSafe::decode($ciphertext);
$version = VersionHelper::inferVersionFromCiphertext($raw);
if ($version === 5) {
    $plaintext = V5Crypto::decryptWithAD($raw, $v5Key, $aad, true);
    // Enable this write only after every reader supports v6.
    $replacement = Crypto::encryptWithAD($plaintext, $v6Key, $aad);
} elseif ($version === 6) {
    $plaintext = Crypto::decryptWithAD($raw, $v6Key, $aad, true);
} else {
    throw new RuntimeException('Unexpected Halite version');
}
```

`VersionHelper` reads the first four raw bytes of a message, file, or key.
Decode hex key exports before passing them to the helper. Unknown headers
raise `InvalidVersionException`. The header only selects a reader. Always
authenticate the data by successfully decrypting it before using the plaintext.

For files written with the original v5 format, check the associated data
against a trusted source before re-encrypting. Those files did not reliably
authenticate its contents.

For v1 or v2 migrations, use `paragonie/sodium_compat` 1.x for the old
`Sodium` namespace before moving to Halite v6.

## Support Contracts

If your company uses this library in their products or services, you may be
interested in [purchasing a support contract from Paragon Initiative Enterprises](https://paragonie.com/enterprise).

Unpaid support will not be provided for `halite-legacy`.
