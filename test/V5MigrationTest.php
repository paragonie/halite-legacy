<?php
declare(strict_types=1);

use ParagonIE\ConstantTime\Base64UrlSafe;
use ParagonIE\Halite\Halite;
use ParagonIE\Halite\KeyFactory;
use ParagonIE\Halite\Symmetric\Crypto;
use ParagonIE\HaliteLegacy\InvalidVersionException;
use ParagonIE\HaliteLegacy\V5\Alerts\InvalidMessage;
use ParagonIE\HaliteLegacy\V5\KeyFactory as V5KeyFactory;
use ParagonIE\HaliteLegacy\V5\Symmetric\Crypto as V5Crypto;
use ParagonIE\HaliteLegacy\V5\Symmetric\EncryptionKey;
use ParagonIE\HaliteLegacy\VersionHelper;
use ParagonIE\HiddenString\HiddenString;
use PHPUnit\Framework\TestCase;

final class V5MigrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Halite 5.2.0 requires PHP 8.1 or newer.');
        }
    }

    public function testVersionHeaders(): void
    {
        self::assertSame(6, VersionHelper::LATEST);
        foreach (["\x31\x40", "\x31\x41", "\x31\x42"] as $type) {
            foreach ([1 => 0, 2 => 1, 3 => 0, 4 => 0, 5 => 1, 6 => 0] as $major => $minor) {
                $header = $type . chr($major) . chr($minor);
                self::assertSame($major, VersionHelper::inferVersionFromCiphertext($header . 'data'));
            }
            self::assertSame(5, VersionHelper::inferVersionFromCiphertext($type . "\x05\x00"));
        }
    }

    public function testUnsupportedHeaders(): void
    {
        foreach (['', "\x31\x42\x05", "\x31\x43\x05\x01", "\x31\x42\x05\x02", "\x31\x42\x06\x01"] as $header) {
            try {
                VersionHelper::inferVersionFromCiphertext($header);
                self::fail('Accepted unsupported header ' . bin2hex($header));
            } catch (InvalidVersionException $ex) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testReadBothV5Formats(): void
    {
        // Halite's VersionMigrationTest fixtures generated with 5.1.4 and 5.1.5.
        $messages = [
            'MUIFAB4TXM4eRJIlWfxQXXmN4hwbh0qns7XtQ5YjtuZgtra_yuRS2eSKk8CHpat89x_qMk9CWDHeXwfoNib8i2YerPPngWKCM_QDzcHxq6eNZkR5ehCjV56s1mo7Nsu5XntzLOLnaXkv7cUAIRfF2htKlJhMuYD6jzn8A7OIUkfWFMPEljTuzi9h',
            'MUIFAe0r8tL0atTQQb6N3MOqKf3K4HGEQLHl4HwbN3QsJnqODIefO-D_lt7u9LOmovAX_4P-eA_L2jhAOTD21wKBlZ5izc1Nzxp_Ophu4wq-OlKNuzDdAmQgIEjG1aUxkaeQWWg_vOSZhRBXouqYUUsHWXrAXyeQxRzkcTY2bY-dHtGruxxgFoGw',
        ];
        $key = new EncryptionKey(new HiddenString(str_repeat('A', 32)));
        foreach ($messages as $ciphertext) {
            $raw = Base64UrlSafe::decode($ciphertext);
            self::assertSame(5, VersionHelper::inferVersionFromCiphertext($raw));
            $plaintext = V5Crypto::decryptWithAD($raw, $key, 'migration aad', true);
            self::assertSame('migration test', $plaintext->getString());
        }
    }

    public function testWrongAssociatedDataFails(): void
    {
        $key = V5KeyFactory::generateEncryptionKey();
        $message = V5Crypto::encryptWithAD(new HiddenString('secret'), $key, 'record 1');
        $this->expectException(InvalidMessage::class);
        V5Crypto::decryptWithAD($message, $key, 'record 2');
    }

    public function testMigrateToV6(): void
    {
        if (Halite::HALITE_VERSION !== "\x31\x42\x06\x00") {
            self::markTestSkipped('Install Halite v6 to exercise the migration.');
        }
        $oldKey = V5KeyFactory::generateEncryptionKey();
        $newKey = KeyFactory::generateEncryptionKey();
        $message = V5Crypto::encryptWithAD(new HiddenString('secret'), $oldKey, 'record 1');
        $plaintext = V5Crypto::decryptWithAD($message, $oldKey, 'record 1');
        $replacement = Crypto::encryptWithAD($plaintext, $newKey, 'record 1');
        self::assertSame(VersionHelper::LATEST, VersionHelper::inferVersionFromCiphertext(
            Base64UrlSafe::decode($replacement)
        ));
        self::assertSame('secret', Crypto::decryptWithAD($replacement, $newKey, 'record 1')->getString());
    }
}
