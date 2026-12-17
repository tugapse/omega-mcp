<?php

namespace App\Domain\Script;

/** Pure helpers for Omega TypeScript script virtual paths under Scripts/. */
final class ScriptPathHelper
{
    public const SCRIPTS_DIR = 'Scripts/';
    public const BUNDLE_PATH = 'Build/scripts.js';

    public static function normalize(string $path): string
    {
        $clean = str_replace('\\', '/', trim($path));
        $clean = ltrim($clean, '/');
        if (!str_starts_with($clean, self::SCRIPTS_DIR)) {
            $clean = self::SCRIPTS_DIR.$clean;
        }
        if (!str_ends_with($clean, '.ts')) {
            $clean .= '.ts';
        }
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Script path must not contain "..".');
        }

        return $clean;
    }

    public static function deriveClassName(string $virtualPath): string
    {
        $base = pathinfo($virtualPath, PATHINFO_FILENAME);
        $parts = preg_split('/[^a-zA-Z0-9]+/', $base) ?: [];
        $pascal = implode('', array_map(static fn (string $p) => ucfirst($p), array_filter($parts)));
        if ($pascal === '' || ctype_digit($pascal[0])) {
            return 'CustomScript';
        }

        return $pascal;
    }
}
