<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneOperations;
use Omega\Mcp\Mcp\EditsScenes;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for inspecting and editing entities inside an Omega .scene. */
final class EntityTools
{
    use EditsScenes;

    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'entity_get', description: 'Get full details of an entity in a scene by entity UUID or exact name, when only one entity has it (summarizing large mesh/terrain buffers).')]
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
    #[EditTool(name: 'entity_create', description: 'Create an entity (SceneEntity, Camera, Light, DirectionalLight, PointLight, SpotLight) in a scene.')]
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
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->create($name, $className, $parentEntity, $position, $rotation, $scale, $properties));
    }

    /**
     * @param list<float>               $position
     * @param list<float>               $rotation Euler angles in degrees
     * @param list<float>               $scale
     * @param array<string, mixed>|null $material Material options: color ([r,g,b,a]), roughness, specularStrength, mainTex, normalTex, shaderType ("lit"|"unlit")
     * @return array<string, mixed>
     */
    #[EditTool(name: 'entity_create_primitive', description: 'Create a 3D primitive entity (cube, plane, quad, sphere, cylinder, cone, capsule, torus, pin, vase) with MeshRendererBehaviour and optional ColliderBehaviour / RigidBodyBehaviour.')]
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
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->createPrimitive($primitive, $name, $parentEntity, $position, $rotation, $scale, $material, $addCollider, $rigidBodyType));
    }

    /**
     * @param array<string, mixed> $updates Fields to update: name, active, show, tag, position, rotation, scale, isMain, fieldOfView, color, range, castShadows, etc.
     * @return array<string, mixed>
     */
    #[EditTool(name: 'entity_update', description: 'Update fields of an entity: name, active, show, tag, position, rotation (Euler degrees), scale, and those of a Camera or Light (isMain, fieldOfView, color, range...). Only the fields given change; an unknown one is refused with the list of fields.')]
    public function updateEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        array $updates,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->update($entity, $updates));
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'entity_reparent', description: 'Reparent an entity under another entity (or pass null/empty newParentEntity to move to scene root).')]
    public function reparentEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        ?string $newParentEntity = null,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->reparent($entity, $newParentEntity));
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'entity_duplicate', description: 'Duplicate an entity and its descendant subtree with fresh UUIDs.')]
    public function duplicateEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        ?string $newName = null,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->duplicate($entity, $newName));
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'entity_delete', description: 'Delete an entity from a scene, with its descendants. With includeDescendants=false its children stay, under its parent, with their local transforms unchanged.')]
    public function deleteEntity(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        bool $includeDescendants = true,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->delete($entity, $includeDescendants));
    }
}
