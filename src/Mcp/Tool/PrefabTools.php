<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Prefab\PrefabDocument;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for inspecting, creating, instantiating, unlinking, and editing Omega .prefab assets. */
final class PrefabTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'prefab_inspect', description: 'Inspect the entity hierarchy, behaviours, source metadata, and contentHash of a .prefab asset.')]
    public function inspectPrefab(string $projectId, string $prefabAssetId): array
    {
        $prefab = PrefabDocument::fromJson($this->backend->readAssetText($projectId, $prefabAssetId));

        return [
            'prefabAssetId' => $prefabAssetId,
            ...$prefab->inspect(),
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'prefab_create_from_entity', description: 'Extract an entity and its descendant subtree from a scene and save it as a .prefab asset.')]
    public function createPrefabFromEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $prefabName,
        ?string $virtualPath = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $subtree = $scene->extractSubtree($entity);
        $prefab = PrefabDocument::fromSubtree($prefabName, $subtree, (array) ($scene->raw()['textureMaps'] ?? []));

        $path = $virtualPath !== null && trim($virtualPath) !== ''
            ? ltrim($virtualPath, '/')
            : 'Prefabs/'.trim($prefabName).'.prefab';
        if (!str_ends_with($path, '.prefab')) {
            $path .= '.prefab';
        }

        $asset = $this->backend->uploadAsset($projectId, $path, $prefab->toJson(), 'prefab', 'fail');

        return [
            'asset' => $asset,
            'prefab' => $prefab->inspect(),
        ];
    }

    /**
     * @param list<float> $position
     * @param list<float> $rotation
     * @param list<float> $scale
     * @return array<string, mixed>
     */
    #[McpTool(name: 'prefab_instantiate', description: 'Instantiate a .prefab into a .scene with remapped UUIDs, prefabUri, prefabIds, and FNV-1a prefabHash.')]
    public function instantiatePrefab(
        string $projectId,
        string $sceneAssetId,
        string $prefabAssetId,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?string $parentEntity = null,
        bool $linked = true,
        ?string $name = null,
        ?string $expectedSha256 = null,
    ): array {
        $prefab = PrefabDocument::fromJson($this->backend->readAssetText($projectId, $prefabAssetId));
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $parentTransformUuid = $parentEntity !== null && $parentEntity !== ''
            ? $scene->getTransformUuidForEntity($parentEntity)
            : null;

        $rootEntity = $prefab->instantiateInto($scene, $prefabAssetId, $position, $rotation, $scale, $parentTransformUuid, $linked, $name);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $rootEntity,
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'prefab_unlink', description: 'Unlink a prefab instance in a scene so it becomes a standalone entity hierarchy.')]
    public function unlinkPrefab(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $scene->unlinkPrefabInstance($entity);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $scene->getEntity($entity),
        ];
    }

    /**
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    #[McpTool(name: 'prefab_update_entity', description: 'Update an entity (name, active, transform) directly inside a .prefab asset.')]
    public function updatePrefabEntity(
        string $projectId,
        string $prefabAssetId,
        string $entity,
        array $updates,
        ?string $expectedSha256 = null,
    ): array {
        $prefab = PrefabDocument::fromJson($this->backend->readAssetText($projectId, $prefabAssetId));
        $updated = $prefab->updateEntity($entity, $updates);
        $saved = $this->backend->writeAssetText($projectId, $prefabAssetId, $prefab->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'contentHash' => $prefab->contentHash(),
            'entity' => $updated,
        ];
    }
}
