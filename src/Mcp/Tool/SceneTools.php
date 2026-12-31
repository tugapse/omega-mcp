<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneValidator;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for Omega .scene lifecycle, inspection, settings, and validation. */
final class SceneTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'scene_create', description: 'Create a new .scene file under Scenes/ with default Ambient + DirectionalLight and optional Main Camera.')]
    public function createScene(
        string $projectId,
        string $name,
        ?string $virtualPath = null,
        bool $withMainCamera = true,
    ): array {
        $path = $virtualPath !== null && trim($virtualPath) !== ''
            ? ltrim($virtualPath, '/')
            : 'Scenes/'.trim($name).'.scene';
        if (!str_ends_with($path, '.scene')) {
            $path .= '.scene';
        }

        $scene = SceneDocument::createDefault($name, $withMainCamera);
        $asset = $this->backend->uploadAsset($projectId, $path, $scene->toJson(), 'scene', 'fail');

        return [
            'asset' => $asset,
            'summary' => $scene->summary(),
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'scene_summary', description: 'Get a compact hierarchical summary of a .scene (entities, behaviours, lights, cameras, render settings, fog) without meshMaps or terrain Base64 dumps.')]
    public function sceneSummary(string $projectId, string $sceneAssetId): array
    {
        $json = $this->backend->readAssetText($projectId, $sceneAssetId);
        $scene = SceneDocument::fromJson($json);

        return [
            'sceneAssetId' => $sceneAssetId,
            ...$scene->summary(),
        ];
    }

    /**
     * @param array<string, mixed>|null $renderSettings
     * @param array<string, mixed>|null $fogSettings
     * @return array<string, mixed>
     */
    #[McpTool(name: 'scene_update_settings', description: 'Update renderPipeline.settings (shadowsEnabled, shadowDistance, hdr, toneMapping, exposure, renderScale, shadowMapSize, terrainDetailDistance, etc.) and/or sceneFog (enabled, fogType, distance, density, color).')]
    public function updateSceneSettings(
        string $projectId,
        string $sceneAssetId,
        ?array $renderSettings = null,
        ?array $fogSettings = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $scene->updateSettings($renderSettings, $fogSettings);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'renderPipelineSettings' => $scene->raw()['renderPipeline']['settings'] ?? null,
            'sceneFog' => $scene->raw()['sceneFog'] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'scene_validate', description: 'Validate a .scene for structural integrity (meshMaps, transform hierarchy cycles/orphans, main camera, and broken asset:// references).')]
    public function validateScene(string $projectId, string $sceneAssetId): array
    {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $index = $this->backend->listAssets($projectId);
        $assetIds = array_map(static fn (array $a) => strtolower((string) ($a['id'] ?? '')), $index['assets']);

        return [
            'sceneAssetId' => $sceneAssetId,
            ...SceneValidator::validate($scene, $assetIds),
        ];
    }
}
