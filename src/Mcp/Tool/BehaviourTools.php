<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Scene\SceneOperations;
use Omega\Mcp\Mcp\EditsScenes;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;

/** MCP tools for adding, updating, and removing behaviours on scene entities. */
final class BehaviourTools
{
    use EditsScenes;

    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /**
     * @param array<string, mixed>|null $properties
     * @return array<string, mixed>
     */
    #[EditTool(name: 'behaviour_add', description: 'Add a built-in behaviour (RigidBodyBehaviour, ColliderBehaviour, AudioEmitterBehaviour, AudioListenerBehaviour, MeshRendererBehaviour, Animator, RotateBehaviour, SunBehaviour, SkyboxRenderer, Terrain*Behaviour) or custom script behaviour class to an entity. The answer has warnings when a property had no effect. omega://docs/behaviours lists the built-in classes.')]
    public function addBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $className,
        ?array $properties = null,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->addBehaviour($entity, $className, $properties));
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    #[EditTool(name: 'behaviour_update', description: 'Update properties of an existing behaviour on an entity (matched by behaviour UUID, or className when it has only one). Values keep the shape of the field: a colour takes [r, g, b, a], a range takes its number, some fields of an object change only those.')]
    public function updateBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $behaviour,
        array $properties,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->updateBehaviour($entity, $behaviour, $properties));
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'behaviour_remove', description: 'Remove a behaviour from an entity (matched by behaviour UUID or className).')]
    public function removeBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $behaviour,
        ?string $expectedSha256 = null,
    ): array {
        return $this->editScene($projectId, $sceneAssetId, $expectedSha256, static fn (SceneOperations $scene) => $scene->removeBehaviour($entity, $behaviour));
    }
}
