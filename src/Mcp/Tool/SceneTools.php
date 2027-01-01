<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Scene\SceneBatch;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneOperations;
use Omega\Mcp\Domain\Scene\SceneSearch;
use Omega\Mcp\Domain\Scene\SceneValidator;
use Omega\Mcp\Mcp\EditsScenes;
use Omega\Mcp\Mcp\Page;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Omega .scene lifecycle, inspection, settings, and validation. */
final class SceneTools
{
    use EditsScenes;

    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'scene_create', description: 'Create a new .scene file under Scenes/ with default Ambient + DirectionalLight and optional Main Camera.')]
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
    #[ReadTool(name: 'scene_summary', description: 'What is in a scene: counts, render settings, fog, and its entities (uuid, name, class, parent, position, behaviours, number of children) without mesh or terrain data. Big scenes come in parts of `limit` entities: narrow them with parent (uuid or name: its direct children; "" for the top level only), search (part of the name) or behaviour (class name), or go on at nextOffset.')]
    public function sceneSummary(
        string $projectId,
        string $sceneAssetId,
        ?string $parent = null,
        ?string $search = null,
        ?string $behaviour = null,
        int $limit = 100,
        int $offset = 0,
    ): array {
        $summary = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId))->summary();
        $found = SceneSearch::filter($summary['entities'], $parent, $search, $behaviour);
        $page = Page::of($found, $limit, $offset);

        return [
            'sceneAssetId' => $sceneAssetId,
            ...$summary,
            'foundEntities' => count($found),
            'entities' => $page['items'],
            ...$page['next'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $operations
     * @return array<string, mixed>
     */
    #[DestructiveTool(name: 'scene_edit', description: 'Make many changes to one scene in a single call, in order, saved together: if one fails, nothing is saved and the answer says which and why. Prefer it to many single calls. Each operation is an object with "op" and the arguments of the matching tool: create (name, className, parentEntity, position, rotation, scale, properties), create_primitive (primitive, name, parentEntity, position, rotation, scale, material, addCollider, rigidBodyType), instantiate_prefab (prefabAssetId, position, rotation, scale, parentEntity, linked, name), update (entity, updates), reparent (entity, newParentEntity), duplicate (entity, newName), delete (entity, includeDescendants), add_behaviour (entity, className, properties), update_behaviour (entity, behaviour, properties), remove_behaviour (entity, behaviour). "as": "house" on one that makes an entity lets later ones use "$house" as entity or parentEntity.')]
    public function editSceneInBatch(string $projectId, string $sceneAssetId, array $operations, ?string $expectedSha256 = null): array
    {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => ['results' => (new SceneBatch($scene))->run($operations)]);
    }

    /**
     * @param array<string, mixed>|null $renderSettings
     * @param array<string, mixed>|null $fogSettings
     * @return array<string, mixed>
     */
    #[EditTool(name: 'scene_update_settings', description: 'Update renderPipeline.settings (shadowsEnabled, shadowDistance, hdr, toneMapping, exposure, renderScale, shadowMapSize, terrainDetailDistance, etc.) and/or sceneFog (enabled, fogType, distance, density, color).')]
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
    #[ReadTool(name: 'scene_validate', description: 'Validate a .scene for structural integrity (meshMaps, transform hierarchy cycles/orphans, main camera, and broken asset:// references).')]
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
