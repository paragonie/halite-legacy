<?php
declare(strict_types=1);
namespace ParagonIE\HaliteLegacy;

use ParagonIE\ConstantTime\Binary;

final class VersionHelper
{
    const LATEST = 6;

    // Wire versions are independent of the installed Halite release.
    private const VERSIONS = [
        "\x01\x00" => 1,
        "\x02\x01" => 2,
        "\x03\x00" => 3,
        "\x04\x00" => 4,
        "\x05\x00","\x05\x01" => 5,
        "\x06\x00" => self::LATEST,
    ];

    /**
     * Inspect the raw header of a message, file or key before authentication.
     *
     * @throws InvalidVersionException
     */
    public static function inferVersionFromCiphertext(string $data): int
    {
        $type = Binary::safeSubstr($data, 0, 2);
        $version = Binary::safeSubstr($data, 2, 2);
        if (in_array($type, ["\x31\x40", "\x31\x41", "\x31\x42"], true)
            && isset(self::VERSIONS[$version])) {
            return self::VERSIONS[$version];
        }

        throw new InvalidVersionException('Could not infer version from ciphertext');
    }
}
