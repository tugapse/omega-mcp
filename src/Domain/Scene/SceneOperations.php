<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Prefab\PrefabDocument;
use Omega\Mcp\Schema\IgnoredInput;

/** The edits a client can make to the entities of a scene. Each returns what the client should see of it. */
final class SceneOperations
{
    /** @var list<string> */
    private array $warnings = [];
    /** @var array<string, true> behaviour classes that the engine does not bring */
    private array $customClasses = [];

    /** @var array<string, PrefabDocument> prefabs already read, by asset id */
    private array $prefabs = [];

    /** @param (\Closure(string): string)|null $readAsset text of an asset, for the prefabs */
    public function __construct(private readonly SceneDocument $scene, private readonly ?\Closure $readAsset = null)
    {
    }

    /** @return list<string> */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /** @return list<string> */
    public function customClasses(): array
    {
        return array_keys($this->customClasses);
    }

    /**
     * @param array<mixed>              $position
     * @param array<mixed>              $rotation
     * @param array<mixed>              $scale
     * @param array<string, mixed>|null $properties
     * @return array<string, mixed>
     */
    public function create(
        string $name,
        string $className = 'SceneEntity',
        ?string $parentEntity = null,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?array $properties = null,
    ): array {
        $build = fn (array $given): array => EntityFactory::create($className, $name, $position, $rotation, $scale, $this->parentTransform($parentEntity), $given);
        $entity = $build($properties ?? []);
        $this->warnAboutIgnored($className, IgnoredInput::of($properties ?? [], $build));
        $this->scene->addEntity($entity);

        return ['entity' => $this->scene->getEntity((string) $entity['uuid'])];
    }

    /**
     * @param array<mixed>              $position
     * @param array<mixed>              $rotation
     * @param array<mixed>              $scale
     * @param array<string, mixed>|null $material
     * @return array<string, mixed>
     */
    public function createPrimitive(
        string $primitive,
        ?string $name = null,
        ?string $parentEntity = null,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?array $material = null,
        bool $addCollider = false,
        ?string $rigidBodyType = null,
    ): array {
        $built = PrimitiveMeshFactory::create($primitive);
        $entity = EntityFactory::create('SceneEntity', $name ?? ucfirst(strtolower($primitive)), $position, $rotation, $scale, $this->parentTransform($parentEntity));

        $renderer = static fn (array $given): array => BehaviourFactory::create('MeshRendererBehaviour', [
            'shaderType' => $given['shaderType'] ?? 'lit',
            'material' => $given,
        ]);
        $this->warnAboutIgnored('the material', IgnoredInput::of($material ?? [], $renderer));
        $entity['behaviours'][] = [...$renderer($material ?? []), 'mesh' => $built['mesh']];

        $hasBody = $rigidBodyType !== null && $rigidBodyType !== '';
        if ($addCollider || $hasBody) {
            $entity['behaviours'][] = BehaviourFactory::create('ColliderBehaviour', ['shape' => $built['defaultCollider']]);
        }
        if ($hasBody) {
            $entity['behaviours'][] = BehaviourFactory::create('RigidBodyBehaviour', ['bodyType' => $rigidBodyType]);
        }

        $this->scene->registerMeshData($built['meshData']);
        $this->scene->addEntity($entity);

        return ['entity' => $this->scene->getEntity((string) $entity['uuid'])];
    }

    /**
     * @param array<mixed> $position
     * @param array<mixed> $rotation
     * @param array<mixed> $scale
     * @return array<string, mixed>
     */
    public function instantiatePrefab(
        string $prefabAssetId,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?string $parentEntity = null,
        bool $linked = true,
        ?string $name = null,
    ): array {
        $prefab = $this->prefabs[$prefabAssetId] ??= $this->readPrefab($prefabAssetId);

        return ['entity' => $prefab->instantiateInto($this->scene, $prefabAssetId, $position, $rotation, $scale, $this->parentTransform($parentEntity), $linked, $name)];
    }

    /**
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    public function update(string $entity, array $updates): array
    {
        return ['entity' => $this->scene->updateEntity($entity, $updates)];
    }

    /** @return array<string, mixed> */
    public function reparent(string $entity, ?string $newParentEntity = null): array
    {
        $uuid = $this->scene->entityUuid($entity);
        $this->scene->reparentEntity($uuid, $newParentEntity);

        return ['entity' => $this->scene->getEntity($uuid)];
    }

    /** @return array<string, mixed> */
    public function duplicate(string $entity, ?string $newName = null): array
    {
        return ['entity' => $this->scene->duplicateEntity($entity, $newName)];
    }

    /** @return array<string, mixed> */
    public function delete(string $entity, bool $includeDescendants = true): array
    {
        return ['deletedEntityUuids' => $this->scene->deleteEntity($entity, $includeDescendants)];
    }

    /**
     * @param array<string, mixed>|null $properties
     * @return array<string, mixed>
     */
    public function addBehaviour(string $entity, string $className, ?array $properties = null): array
    {
        $behaviour = BehaviourFactory::createChecked($className, $properties ?? []);
        if (BehaviourFactory::isBuiltIn($className)) {
            $this->warnAboutIgnored($className, IgnoredInput::of($properties ?? [], static fn (array $given): array => BehaviourFactory::create($className, $given)));
        } else {
            $this->customClasses[$className] = true;
        }

        return ['behaviour' => $this->scene->addBehaviour($entity, $behaviour)];
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public function updateBehaviour(string $entity, string $behaviour, array $properties): array
    {
        $before = $this->scene->behaviour($entity, $behaviour);
        $className = (string) ($before['className'] ?? '');
        BehaviourFactory::checkChoices($className, $properties);
        if (BehaviourFactory::isBuiltIn($className)) {
            $known = [...$before, ...BehaviourFactory::create($className)];
            foreach (array_keys(array_diff_key($properties, $known)) as $name) {
                $this->warnings[] = "$className is not known to have a property '$name'; it was written all the same. Known: ".implode(', ', self::ownFields($known)).'.';
            }
        }

        return ['behaviour' => SceneDocument::withoutBuffers($this->scene->updateBehaviour($entity, (string) ($before['uuid'] ?? $behaviour), $properties))];
    }

    /**
     * Changes the behaviour of this class if the entity has one, in the forms create takes.
     *
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public function addOrUpdateBehaviour(string $entity, string $className, array $properties): array
    {
        if (!$this->scene->hasBehaviour($entity, $className)) {
            return $this->addBehaviour($entity, $className, $properties);
        }
        $made = BehaviourFactory::createChecked($className, $properties);

        return $this->updateBehaviour($entity, $className, array_intersect_key($made, $properties));
    }

    /** @return array<string, mixed> */
    public function removeBehaviour(string $entity, string $behaviour): array
    {
        if (!$this->scene->removeBehaviour($entity, $behaviour)) {
            throw new \InvalidArgumentException("Behaviour '$behaviour' not found on entity '$entity'.");
        }

        return ['removed' => $behaviour];
    }

    private function readPrefab(string $prefabAssetId): PrefabDocument
    {
        $read = $this->readAsset ?? throw new \LogicException('These operations cannot read prefabs.');

        return PrefabDocument::fromJson($read($prefabAssetId));
    }

    private function parentTransform(?string $parentEntity): ?string
    {
        return $parentEntity === null || $parentEntity === '' ? null : $this->scene->getTransformUuidForEntity($parentEntity);
    }

    /** @param list<string> $names */
    private function warnAboutIgnored(string $of, array $names): void
    {
        if ($names !== []) {
            $this->warnings[] = sprintf('No effect on %s: %s (unknown there, or already the default).', $of, implode(', ', $names));
        }
    }

    /**
     * @param array<string, mixed> $behaviour
     * @return list<string>
     */
    private static function ownFields(array $behaviour): array
    {
        return array_values(array_diff(array_keys($behaviour), ['type', 'className', 'uuid']));
    }
}
