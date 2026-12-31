<?php

namespace Omega\Mcp\Domain\Prop;

/**
 * Reads the binary OPRP v1 header of a baked .prop.bin file without needing WebGL.
 */
final class PropBinHeaderReader
{
    public const MAGIC = 'OPRP';

    /** @return array<string, mixed> */
    public static function read(string $binary): array
    {
        $totalBytes = strlen($binary);
        if ($totalBytes < 12) {
            throw new \InvalidArgumentException('Invalid .prop.bin: file shorter than 12-byte header.');
        }

        $magic = substr($binary, 0, 4);
        if ($magic !== self::MAGIC) {
            throw new \InvalidArgumentException("Invalid .prop.bin magic '$magic' (expected 'OPRP').");
        }

        $unpacked = unpack('Vversion/VheaderLength', substr($binary, 4, 8));
        $version = (int) ($unpacked['version'] ?? 0);
        $headerLength = (int) ($unpacked['headerLength'] ?? 0);

        if ($version !== 1) {
            throw new \InvalidArgumentException("Unsupported .prop.bin version $version (expected 1).");
        }
        if ($headerLength <= 0 || 12 + $headerLength > $totalBytes) {
            throw new \InvalidArgumentException("Corrupt .prop.bin headerLength ($headerLength).");
        }

        $headerJson = rtrim(substr($binary, 12, $headerLength), " \0");
        try {
            $header = json_decode($headerJson, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .prop.bin JSON header: '.$e->getMessage(), 0, $e);
        }

        return [
            'format' => self::MAGIC,
            'version' => $version,
            'sizeBytes' => $totalBytes,
            'summary' => [
                'metres' => $header['metres'] ?? null,
                'repeatsUp' => $header['repeatsUp'] ?? false,
                'hasHull' => isset($header['hull']),
                'tint' => $header['tint'] ?? null,
            ],
            'header' => $header,
        ];
    }
}
