<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for adding, updating, and removing behaviours on scene entities. */
final class BehaviourTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /**
     * @param array<string, mixed>|null $properties
     * @return array<string, mixed>
     */
    #[McpTool(name: 'behaviour_add', description: 'Add a built-in behaviour (RigidBodyBehaviour, ColliderBehaviour, AudioEmitterBehaviour, AudioListenerBehaviour, MeshRendererBehaviour, Animator, RotateBehaviour, SunBehaviour, SkyboxRenderer, Terrain*Behaviour) or custom script behaviour class to an entity.')]
    public function addBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $className,
        ?array $properties = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $behaviour = BehaviourFactory::create($className, $properties ?? []);
        $added = $scene->addBehaviour($entity, $behaviour);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'behaviour' => $added,
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    #[McpTool(name: 'behaviour_update', description: 'Update properties of an existing behaviour on an entity (matched by behaviour UUID or className).')]
    public function updateBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $behaviour,
        array $properties,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $updated = $scene->updateBehaviour($entity, $behaviour, $properties);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'behaviour' => $updated,
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'behaviour_remove', description: 'Remove a behaviour from an entity (matched by behaviour UUID or className).')]
    public function removeBehaviour(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        string $behaviour,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        if (!$scene->removeBehaviour($entity, $behaviour)) {
            throw new \InvalidArgumentException("Behaviour '$behaviour' not found on entity '$entity'.");
        }
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'removed' => $behaviour,
        ];
    }
}
