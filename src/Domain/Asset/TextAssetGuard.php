<?php

namespace Omega\Mcp\Domain\Asset;

use Omega\Mcp\Schema\EngineJson;

/** Keeps a text that is not a document of its kind from replacing one: the editor could not open it again. */
final class TextAssetGuard
{
    private const JSON_FILES = '/\.(scene|prefab|project|quality|cubemap|prop|relief|material|shadergraph|vscript|json)$/i';

    public static function check(string $virtualPath, string $text): void
    {
        if (preg_match(self::JSON_FILES, $virtualPath, $kind) !== 1) {
            return;
        }
        $kind = strtolower($kind[1]);
        $data = (new EngineJson())->decode($text, ".$kind");
        if (in_array($kind, ['scene', 'prefab'], true) && !is_array($data['objects'] ?? null)) {
            throw new \InvalidArgumentException("A .$kind must have a list of objects. Nothing was saved.");
        }
    }
}
