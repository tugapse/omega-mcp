<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\PrimitiveMeshFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for inspecting and editing entities inside an Omega .scene. */
final class EntityTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'entity_get', description: 'Get full details of an entity in a scene by entity UUID or exact name (summarizing large mesh/terrain buffers).')]
    public function getEntity(string $projectId, string $sceneAssetId, string $entity): array
    {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));

        return $scene->getEntity($entity);
    }

    /**
     * @param list<float>               $position
     * @param list<float>               $rotation Euler angles in degrees
     * @param list<float>               $scale
     * @param array<string, mixed>|null $properties Extra fields for Camera/Light/SceneEntity
     * @return array<string, mixed>
     */
    #[McpTool(name: 'entity_create', description: 'Create an entity (SceneEntity, Camera, Light, DirectionalLight, PointLight, SpotLight) in a scene.')]
    public function createEntity(
        string $projectId,
        string $sceneAssetId,
        string $name,
        string $className = 'SceneEntity',
        ?string $parentEntity = null,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?array $properties = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $parentTransformUuid = $parentEntity !== null && $parentEntity !== ''
            ? $scene->getTransformUuidForEntity($parentEntity)
            : null;

        $entity = EntityFactory::create($className, $name, $position, $rotation, $scale, $parentTransformUuid, $properties ?? []);
        $scene->addEntity($entity);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $scene->getEntity((string) $entity['uuid']),
        ];
    }

    /**
     * @param list<float>               $position
     * @param list<float>               $rotation Euler angles in degrees
     * @param list<float>               $scale
     * @param array<string, mixed>|null $material Material options: color ([r,g,b,a]), roughness, specularStrength, mainTex, normalTex, shaderType ("lit"|"unlit")
     * @return array<string, mixed>
     */
    #[McpTool(name: 'entity_create_primitive', description: 'Create a 3D primitive entity (cube, plane, quad, sphere, cylinder, cone, capsule, torus, pin, vase) with MeshRendererBehaviour and optional ColliderBehaviour / RigidBodyBehaviour.')]
    public function createPrimitive(
        string $projectId,
        string $sceneAssetId,
        string $primitive,
        ?string $name = null,
        ?string $parentEntity = null,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?array $material = null,
        bool $addCollider = false,
        ?string $rigidBodyType = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $parentTransformUuid = $parentEntity !== null && $parentEntity !== ''
            ? $scene->getTransformUuidForEntity($parentEntity)
            : null;

        $built = PrimitiveMeshFactory::create($primitive);
        $scene->registerMeshData($built['meshData']);

        $entity = EntityFactory::create(
            'SceneEntity',
            $name ?? ucfirst(strtolower($primitive)),
            $position,
            $rotation,
            $scale,
            $parentTransformUuid,
        );

        $renderer = BehaviourFactory::create('MeshRendererBehaviour', [
            'mesh' => $built['mesh'],
            'shaderType' => $material['shaderType'] ?? 'lit',
            'material' => $material ?? [],
        ]);
        $entity['behaviours'][] = $renderer;

        if ($addCollider || $rigidBodyType !== null) {
            $entity['behaviours'][] = BehaviourFactory::create('ColliderBehaviour', ['shape' => $built['defaultCollider']]);
        }
        if ($rigidBodyType !== null && $rigidBodyType !== '') {
            $entity['behaviours'][] = BehaviourFactory::create('RigidBodyBehaviour', ['bodyType' => $rigidBodyType]);
        }

        $scene->addEntity($entity);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $scene->getEntity((string) $entity['uuid']),
        ];
    }

    /**
     * @param array<string, mixed> $updates Fields to update: name, active, show, tag, position, rotation, scale, isMain, fieldOfView, color, range, castShadows, etc.
     * @return array<string, mixed>
     */
    #[McpTool(name: 'entity_update', description: 'Update an entity transform, flags, or Camera/Light properties.')]
    public function updateEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        array $updates,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $updated = $scene->updateEntity($entity, $updates);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $updated,
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'entity_reparent', description: 'Reparent an entity under another entity (or pass null/empty newParentEntity to move to scene root).')]
    public function reparentEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        ?string $newParentEntity = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $scene->reparentEntity($entity, $newParentEntity);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $scene->getEntity($entity),
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'entity_duplicate', description: 'Duplicate an entity and its descendant subtree with fresh UUIDs.')]
    public function duplicateEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        ?string $newName = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $clone = $scene->duplicateEntity($entity, $newName);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'entity' => $clone,
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'entity_delete', description: 'Delete an entity (and its descendants by default) from a scene, pruning orphaned meshMaps.')]
    public function deleteEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        bool $includeDescendants = true,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $deletedUuids = $scene->deleteEntity($entity, $includeDescendants);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'deletedEntityUuids' => $deletedUuids,
        ];
    }
}
