<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Build\AssetClosureCalculator;
use Omega\Mcp\Domain\Build\BuildSettingsDocument;
use Omega\Mcp\Domain\Script\ScriptPathHelper;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Build/settings.json, game build asset closure preview, and project reference auditing. */
final class BuildTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'build_settings_get', description: 'Read Build/settings.json (excludedScenes, include, background), or defaults if not created yet.')]
    public function getBuildSettings(string $projectId): array
    {
        $asset = $this->findBuildSettingsAsset($projectId);
        if ($asset === null) {
            return [
                'exists' => false,
                'virtualPath' => BuildSettingsDocument::VIRTUAL_PATH,
                'settings' => BuildSettingsDocument::defaults()->raw(),
            ];
        }

        $doc = BuildSettingsDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));

        return [
            'exists' => true,
            'assetId' => $asset['id'],
            'sha256' => $asset['sha256'] ?? null,
            'virtualPath' => BuildSettingsDocument::VIRTUAL_PATH,
            'settings' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, mixed> $settings Fields: excludedScenes (string[]), include (string[]), background (hex string or null)
     * @return array<string, mixed>
     */
    #[EditTool(name: 'build_settings_update', description: 'Create or update Build/settings.json.')]
    public function updateBuildSettings(
        string $projectId,
        array $settings,
        ?string $expectedSha256 = null,
    ): array {
        $existing = $this->findBuildSettingsAsset($projectId);
        $doc = $existing !== null
            ? BuildSettingsDocument::fromJson($this->backend->readAssetText($projectId, $existing['id']))
            : BuildSettingsDocument::defaults();

        $doc->update($settings);
        $saved = $existing !== null
            ? $this->backend->writeAssetText($projectId, $existing['id'], $doc->toJson(), $expectedSha256)
            : $this->backend->uploadAsset($projectId, BuildSettingsDocument::VIRTUAL_PATH, $doc->toJson(), 'text', 'replace');

        return [
            'assetId' => $saved['id'] ?? $existing['id'] ?? null,
            'sha256' => $saved['sha256'] ?? null,
            'settings' => $doc->raw(),
        ];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'build_closure_preview', description: 'Compute the game build asset closure (included scenes + transitive asset:// dependencies), missing references, and Build/scripts.js status.')]
    public function previewBuildClosure(string $projectId): array
    {
        $index = $this->backend->listAssets($projectId);
        $settingsAsset = null;
        $bundleAsset = null;
        $hasScripts = false;

        foreach ($index['assets'] as $a) {
            $path = (string) ($a['virtualPath'] ?? '');
            if ($path === BuildSettingsDocument::VIRTUAL_PATH) {
                $settingsAsset = $a;
            } elseif ($path === ScriptPathHelper::BUNDLE_PATH) {
                $bundleAsset = $a;
            } elseif (str_starts_with($path, ScriptPathHelper::SCRIPTS_DIR) && str_ends_with($path, '.ts')) {
                $hasScripts = true;
            }
        }

        $settings = $settingsAsset !== null
            ? BuildSettingsDocument::fromJson($this->backend->readAssetText($projectId, $settingsAsset['id']))->raw()
            : BuildSettingsDocument::defaults()->raw();

        $closure = AssetClosureCalculator::computeClosure(
            $index['assets'],
            $settings,
            fn (string $id) => $this->backend->readAssetText($projectId, $id),
        );

        return [
            ...$closure,
            'scriptsBundle' => [
                'hasScripts' => $hasScripts,
                'bundleExists' => $bundleAsset !== null,
                'bundleUpdatedAt' => $bundleAsset['updatedAt'] ?? null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'asset_audit_references', description: 'Scan all text assets in a project to report broken asset:// references, missing files on disk, and unreferenced orphan assets.')]
    public function auditReferences(string $projectId): array
    {
        $index = $this->backend->listAssets($projectId);
        $byId = [];
        $missingOnDisk = [];
        foreach ($index['assets'] as $a) {
            $byId[strtolower((string) $a['id'])] = $a;
            if (!empty($a['missing'])) {
                $missingOnDisk[] = ['id' => $a['id'], 'virtualPath' => $a['virtualPath']];
            }
        }

        $referenced = [];
        $broken = [];
        foreach ($index['assets'] as $a) {
            $path = (string) ($a['virtualPath'] ?? '');
            if (!AssetClosureCalculator::shouldScanText($path)) {
                continue;
            }
            $text = $this->backend->readAssetText($projectId, (string) $a['id']);
            foreach (AssetClosureCalculator::extractAssetRefs($text) as $refId) {
                if (isset($byId[$refId])) {
                    $referenced[$refId] = true;
                } else {
                    $broken[] = [
                        'sourceAssetId' => $a['id'],
                        'sourcePath' => $path,
                        'missingAssetId' => $refId,
                    ];
                }
            }
        }

        $orphans = [];
        foreach ($byId as $id => $a) {
            $type = (string) ($a['assetType'] ?? '');
            $path = (string) ($a['virtualPath'] ?? '');
            if ($type === 'scene' || AssetClosureCalculator::isEditorOnly($path)) {
                continue;
            }
            if (!isset($referenced[$id])) {
                $orphans[] = ['id' => $a['id'], 'virtualPath' => $path, 'assetType' => $type];
            }
        }

        return [
            'projectId' => $projectId,
            'totalAssets' => count($index['assets']),
            'brokenReferences' => $broken,
            'missingFilesOnDisk' => $missingOnDisk,
            'orphanAssets' => $orphans,
        ];
    }

    /** @return array<string, mixed>|null */
    private function findBuildSettingsAsset(string $projectId): ?array
    {
        $index = $this->backend->listAssets($projectId);
        foreach ($index['assets'] as $a) {
            if (($a['virtualPath'] ?? null) === BuildSettingsDocument::VIRTUAL_PATH) {
                return $a;
            }
        }

        return null;
    }
}
