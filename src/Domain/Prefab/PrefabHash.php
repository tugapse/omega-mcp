<?php

namespace Omega\Mcp\Domain\Prefab;

/**
 * Computes the 8-char lowercase hex FNV-1a 32-bit hash matching omega-engine's PrefabOverrides.contentHash.
 */
final class PrefabHash
{
    /** @param list<array<string, mixed>> $objects */
    public static function contentHash(array $objects): string
    {
        $json = json_encode($objects, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $hash = 0x811C9DC5;
        $len = strlen($json);
        for ($i = 0; $i < $len; ++$i) {
            $hash ^= ord($json[$i]);
            $hash = ($hash * 0x01000193) & 0xFFFFFFFF;
        }

        return sprintf('%08x', $hash);
    }
}
