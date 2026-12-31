<?php

namespace Omega\Mcp\Domain\Build;

/**
 * Pure reference scanner and transitive asset closure calculator matching omega-editor's src/game-build/.
 */
final class AssetClosureCalculator
{
    private const TEXT_REF_EXTENSIONS = ['scene', 'prefab', 'mat', 'cubemap', 'anim', 'json', 'ts', 'js', 'relief', 'prop', 'quality', 'project', 'shadergraph', 'shadernode', 'vscript'];
    private const CLOSURE_TRAVERSE_TYPES = ['scene', 'prefab', 'material', 'cubemap', 'animation', 'text'];

    /** @return list<string> lowercase asset UUIDs referenced via asset://<uuid> */
    public static function extractAssetRefs(string $text): array
    {
        if (!preg_match_all('#asset:(?://|\\\\/\\\\/)([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})#i', $text, $m)) {
            return [];
        }

        return array_values(array_unique(array_map('strtolower', $m[1])));
    }

    public static function isEditorOnly(string $virtualPath): bool
    {
        $path = ltrim($virtualPath, '/');
        if (str_starts_with($path, 'Scripts/') || str_starts_with($path, 'Build/')) {
            return true;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['ts', 'prop', 'relief', 'quality', 'project', 'shadergraph', 'shadernode', 'vscript'], true);
    }

    public static function shouldScanText(string $virtualPath): bool
    {
        $ext = strtolower(pathinfo($virtualPath, PATHINFO_EXTENSION));

        return in_array($ext, self::TEXT_REF_EXTENSIONS, true);
    }

    /**
     * Computes transitive asset closure for a game build.
     *
     * @param list<array<string, mixed>>            $assets
     * @param array<string, mixed>                  $buildSettings
     * @param callable(string): string              $readText
     * @return array<string, mixed>
     */
    public static function computeClosure(array $assets, array $buildSettings, callable $readText): array
    {
        $byId = [];
        foreach ($assets as $a) {
            $byId[strtolower((string) $a['id'])] = $a;
        }

        $excluded = [];
        foreach ((array) ($buildSettings['excludedScenes'] ?? []) as $ref) {
            foreach (self::extractAssetRefs((string) $ref) as $id) {
                $excluded[$id] = true;
            }
            $excluded[strtolower((string) $ref)] = true;
        }

        $queue = [];
        $scenes = [];
        foreach ($byId as $id => $a) {
            if (($a['assetType'] ?? '') === 'scene' && !isset($excluded[$id])) {
                $queue[] = $id;
                $scenes[] = ['id' => $a['id'], 'virtualPath' => $a['virtualPath']];
            }
        }
        foreach ((array) ($buildSettings['include'] ?? []) as $ref) {
            $refs = self::extractAssetRefs((string) $ref);
            $queue[] = $refs !== [] ? $refs[0] : strtolower((string) $ref);
        }

        $included = [];
        $missing = [];
        while ($queue !== []) {
            $curr = array_shift($queue);
            if (isset($included[$curr]) || isset($missing[$curr])) {
                continue;
            }
            if (!isset($byId[$curr])) {
                $missing[$curr] = true;
                continue;
            }
            $asset = $byId[$curr];
            if (self::isEditorOnly((string) ($asset['virtualPath'] ?? ''))) {
                continue;
            }
            $included[$curr] = $asset;

            if (in_array($asset['assetType'] ?? '', self::CLOSURE_TRAVERSE_TYPES, true)) {
                $text = $readText((string) $asset['id']);
                foreach (self::extractAssetRefs($text) as $depId) {
                    if (!isset($included[$depId])) {
                        $queue[] = $depId;
                    }
                }
            }
        }

        $totalBytes = 0;
        foreach ($included as $a) {
            $totalBytes += (int) ($a['sizeBytes'] ?? 0);
        }

        return [
            'includedScenes' => $scenes,
            'includedAssetCount' => count($included),
            'estimatedSizeBytes' => $totalBytes,
            'includedAssets' => array_values(array_map(static fn (array $a) => [
                'id' => $a['id'],
                'virtualPath' => $a['virtualPath'],
                'assetType' => $a['assetType'],
                'sizeBytes' => $a['sizeBytes'] ?? 0,
            ], $included)),
            'missingReferences' => array_keys($missing),
        ];
    }
}
