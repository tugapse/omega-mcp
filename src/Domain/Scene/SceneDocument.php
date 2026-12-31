<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Schema\EngineJson;
use Omega\Mcp\Schema\EngineValueFactory;
use Omega\Mcp\Schema\KnownFields;
use Omega\Mcp\Schema\ValueShape;

/**
 * Pure domain model for an Omega Engine .scene JSON document.
 * Enforces engine serialization invariants (meshMaps object, transform.parent = parent transform UUID,
 * textureMaps preloading, terrain Base64 preservation).
 */
final class SceneDocument
{
    /** @var array<string, mixed> */
    private array $data;

    /** @param array<string, mixed> $data */
    private function __construct(array $data, private readonly EngineJson $json = new EngineJson())
    {
        $this->data = $data;
        $this->data['objects'] = array_values((array) ($this->data['objects'] ?? []));
        $this->data['meshMaps'] = is_array($this->data['meshMaps'] ?? null) ? $this->data['meshMaps'] : [];
        $this->data['textureMaps'] = is_array($this->data['textureMaps'] ?? null) ? $this->data['textureMaps'] : [];
    }

    public static function createDefault(string $name, bool $withMainCamera = true): self
    {
        $objects = [
            EntityFactory::create('Light', 'Ambient Light'),
            EntityFactory::create('DirectionalLight', 'Directional Light', [0.0, 10.0, 0.0], [50.0, -30.0, 0.0]),
        ];
        if ($withMainCamera) {
            $objects[] = EntityFactory::create('Camera', 'Main Camera', [0.0, 3.0, 8.0], [15.0, 180.0, 0.0], [1.0, 1.0, 1.0], null, ['isMain' => true]);
        }

        return new self([
            ...EngineValueFactory::base('Scene', $name),
            'renderPipeline' => EngineValueFactory::renderPipeline(),
            'sceneFog' => EngineValueFactory::sceneFog(),
            'objects' => $objects,
            'meshMaps' => [],
            'textureMaps' => [],
        ]);
    }

    public static function fromJson(string $json): self
    {
        $reader = new EngineJson();

        return new self($reader->decode($json, 'scene'), $reader);
    }

    public function toJson(): string
    {
        $this->syncTextureMaps();

        return $this->json->encode($this->data);
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->data;
    }

    /**
     * Compact scene overview without meshMaps or terrain Base64 payloads.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $byTransform = [];
        foreach ($this->data['objects'] as $entity) {
            $tUuid = $entity['transform']['uuid'] ?? null;
            if (is_string($tUuid)) {
                $byTransform[$tUuid] = $entity['uuid'];
            }
        }

        $children = array_count_values(array_filter(array_map(static fn (array $e) => $e['transform']['parent'] ?? null, $this->data['objects']), is_string(...)));
        $nodes = [];
        $lights = $cameras = $terrains = 0;
        foreach ($this->data['objects'] as $entity) {
            $cls = (string) ($entity['className'] ?? 'SceneEntity');
            if ($cls === 'Camera') {
                ++$cameras;
            } elseif (str_contains($cls, 'Light')) {
                ++$lights;
            }
            $behaviours = [];
            foreach ((array) ($entity['behaviours'] ?? []) as $b) {
                $bCls = (string) ($b['className'] ?? $b['type'] ?? 'Unknown');
                $behaviours[] = $bCls;
                if ($bCls === 'TerrainBehaviour') {
                    ++$terrains;
                }
            }
            $parentT = $entity['transform']['parent'] ?? null;
            $nodes[] = [
                'uuid' => $entity['uuid'],
                'name' => $entity['name'] ?? '',
                'className' => $cls,
                'active' => (bool) ($entity['active'] ?? true),
                'parentEntityUuid' => is_string($parentT) ? ($byTransform[$parentT] ?? null) : null,
                'position' => $entity['transform']['position'] ?? [0, 0, 0],
                'behaviours' => $behaviours,
                'children' => $children[$entity['transform']['uuid'] ?? ''] ?? 0,
                'prefabUri' => ($entity['prefabUri'] ?? '') !== '' ? $entity['prefabUri'] : null,
            ];
        }

        return [
            'name' => $this->data['name'] ?? '',
            'uuid' => $this->data['uuid'] ?? '',
            'counts' => [
                'entities' => count($this->data['objects']),
                'lights' => $lights,
                'cameras' => $cameras,
                'terrains' => $terrains,
                'inlineMeshes' => count($this->data['meshMaps']),
                'textures' => count($this->data['textureMaps']),
            ],
            'renderPipelineSettings' => $this->data['renderPipeline']['settings'] ?? null,
            'sceneFog' => $this->data['sceneFog'] ?? null,
            'entities' => $nodes,
        ];
    }

    /**
     * Returns a sanitized view of an entity (summarizing TerrainBehaviour chunks to avoid huge Base64).
     *
     * @return array<string, mixed>
     */
    public function getEntity(string $identifier, bool $includeRawBuffers = false): array
    {
        $idx = $this->findEntityIndex($identifier);
        $entity = $this->data['objects'][$idx];
        if ($includeRawBuffers) {
            return $entity;
        }

        $entity['behaviours'] = array_map(self::withoutBuffers(...), $entity['behaviours'] ?? []);

        return $entity;
    }

    /**
     * A behaviour as a client should see it: counts in place of mesh and terrain data.
     *
     * @param array<string, mixed> $behaviour
     * @return array<string, mixed>
     */
    public static function withoutBuffers(array $behaviour): array
    {
        if (($behaviour['className'] ?? '') === 'TerrainBehaviour' && is_array($behaviour['chunks'] ?? null)) {
            $behaviour['chunks'] = array_map(static fn (array $c) => [
                'cx' => $c['cx'] ?? 0,
                'cz' => $c['cz'] ?? 0,
                'hasHeights' => isset($c['heights']),
                'hasSplat' => isset($c['splat']),
                'hasHoles' => isset($c['holes']),
                'hasPlants' => isset($c['plants']),
                'hasPlantKinds' => isset($c['plantKinds']),
                'biome' => $c['biome'] ?? null,
            ], $behaviour['chunks']);
        } elseif (isset($behaviour['mesh']['meshData']['vertices'])) {
            $data = $behaviour['mesh']['meshData'];
            $behaviour['mesh'] = [
                'uuid' => $behaviour['mesh']['uuid'] ?? null,
                'meshDataUuid' => $data['uuid'] ?? null,
                'vertexCount' => is_array($data['vertices']) ? count($data['vertices']) : 0,
                'triangleCount' => is_array($data['indices'] ?? null) ? intdiv(count($data['indices']), 3) : 0,
            ];
        }

        return $behaviour;
    }

    public function entityUuid(string $entityIdentifier): string
    {
        return (string) $this->data['objects'][$this->findEntityIndex($entityIdentifier)]['uuid'];
    }

    public function getTransformUuidForEntity(string $entityIdentifier): string
    {
        $idx = $this->findEntityIndex($entityIdentifier);

        return (string) $this->data['objects'][$idx]['transform']['uuid'];
    }

    /** @param array<string, mixed> $entity */
    public function addEntity(array $entity): void
    {
        $this->data['objects'][] = $entity;
    }

    /** @param array<string, mixed> $meshData */
    public function registerMeshData(array $meshData): void
    {
        $uuid = (string) ($meshData['uuid'] ?? '');
        if ($uuid !== '') {
            $this->data['meshMaps'][$uuid] = $meshData;
        }
    }

    /**
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    public function updateEntity(string $identifier, array $updates): array
    {
        $idx = $this->findEntityIndex($identifier);
        $this->data['objects'][$idx] = EntityPatch::apply($this->data['objects'][$idx], $updates);

        return $this->getEntity((string) $this->data['objects'][$idx]['uuid']);
    }

    /** Reparents an entity by updating transform.parent to the new parent's Transform UUID (prevents cycles). */
    public function reparentEntity(string $entityIdentifier, ?string $newParentEntityIdentifier): void
    {
        $idx = $this->findEntityIndex($entityIdentifier);
        $entityUuid = (string) $this->data['objects'][$idx]['uuid'];

        if ($newParentEntityIdentifier === null || $newParentEntityIdentifier === '') {
            unset($this->data['objects'][$idx]['transform']['parent']);

            return;
        }

        $parentIdx = $this->findEntityIndex($newParentEntityIdentifier);
        $parentEntityUuid = (string) $this->data['objects'][$parentIdx]['uuid'];
        $subtree = $this->collectSubtreeEntityUuids($entityUuid);
        if (in_array($parentEntityUuid, $subtree, true)) {
            throw new \InvalidArgumentException('Cannot reparent an entity under itself or one of its descendants.');
        }

        $this->data['objects'][$idx]['transform']['parent'] = (string) $this->data['objects'][$parentIdx]['transform']['uuid'];
    }

    /**
     * Duplicates an entity and its entire descendant subtree with remapped UUIDs.
     *
     * @return array<string, mixed> the new root entity summary
     */
    public function duplicateEntity(string $identifier, ?string $newName = null): array
    {
        $rootIdx = $this->findEntityIndex($identifier);
        $rootUuid = (string) $this->data['objects'][$rootIdx]['uuid'];
        $subtreeUuids = $this->collectSubtreeEntityUuids($rootUuid);

        $uuidMap = [];
        $clones = [];
        foreach ($this->data['objects'] as $entity) {
            if (!in_array($entity['uuid'], $subtreeUuids, true)) {
                continue;
            }
            $clone = $entity;
            $oldEntityUuid = (string) $clone['uuid'];
            $newEntityUuid = EngineValueFactory::uuid();
            $uuidMap[$oldEntityUuid] = $newEntityUuid;
            $clone['uuid'] = $newEntityUuid;

            $oldTransformUuid = (string) $clone['transform']['uuid'];
            $newTransformUuid = EngineValueFactory::uuid();
            $uuidMap[$oldTransformUuid] = $newTransformUuid;
            $clone['transform']['uuid'] = $newTransformUuid;

            foreach ($clone['behaviours'] ?? [] as $bi => $b) {
                $oldBUuid = (string) ($b['uuid'] ?? '');
                $newBUuid = EngineValueFactory::uuid();
                if ($oldBUuid !== '') {
                    $uuidMap[$oldBUuid] = $newBUuid;
                }
                $clone['behaviours'][$bi]['uuid'] = $newBUuid;
            }

            if ($oldEntityUuid === $rootUuid && $newName !== null && $newName !== '') {
                $clone['name'] = $newName;
            }
            $clones[] = $clone;
        }

        // Parents, bones, prefab ids and entity fields of the copy point at the copy.
        foreach ($clones as $clone) {
            $this->data['objects'][] = self::remap($clone, $uuidMap);
        }

        return $this->getEntity($uuidMap[$rootUuid]);
    }

    /**
     * @param array<mixed>          $node
     * @param array<string, string> $uuids old => new
     * @return array<mixed>
     */
    private static function remap(array $node, array $uuids): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                if ($key !== 'meshData') {
                    $node[$key] = self::remap($value, $uuids);
                }
            } elseif (is_string($value) && isset($uuids[$value])) {
                $node[$key] = $uuids[$value];
            }
        }

        return $node;
    }

    /** @return list<string> deleted entity UUIDs; children that stay go to the parent of what was deleted */
    public function deleteEntity(string $identifier, bool $includeDescendants = true): array
    {
        $idx = $this->findEntityIndex($identifier);
        $rootUuid = (string) $this->data['objects'][$idx]['uuid'];
        $toRemove = $includeDescendants ? $this->collectSubtreeEntityUuids($rootUuid) : [$rootUuid];
        if (!$includeDescendants) {
            $this->handOverChildren($this->data['objects'][$idx]['transform']);
        }

        $this->data['objects'] = array_values(array_filter(
            $this->data['objects'],
            static fn (array $e) => !in_array($e['uuid'], $toRemove, true),
        ));

        $this->pruneOrphanMeshMaps();

        return $toRemove;
    }

    /** @param array<string, mixed> $from transform of an entity that goes away */
    private function handOverChildren(array $from): void
    {
        foreach ($this->data['objects'] as $i => $entity) {
            if (($entity['transform']['parent'] ?? null) !== ($from['uuid'] ?? '')) {
                continue;
            }
            unset($this->data['objects'][$i]['transform']['parent']);
            if (($from['parent'] ?? '') !== '') {
                $this->data['objects'][$i]['transform']['parent'] = $from['parent'];
            }
        }
    }

    /**
     * @param array<string, mixed> $behaviour
     * @return array<string, mixed>
     */
    public function addBehaviour(string $entityIdentifier, array $behaviour): array
    {
        $idx = $this->findEntityIndex($entityIdentifier);
        $this->data['objects'][$idx]['behaviours'][] = $behaviour;

        return $behaviour;
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    public function updateBehaviour(string $entityIdentifier, string $behaviourIdentifier, array $patch): array
    {
        [$eIdx, $bIdx] = $this->findBehaviour($entityIdentifier, $behaviourIdentifier);
        $behaviour = $this->data['objects'][$eIdx]['behaviours'][$bIdx];
        foreach (array_diff_key($patch, ['type' => 0, 'className' => 0, 'uuid' => 0]) as $field => $value) {
            $behaviour[$field] = ValueShape::fit($behaviour[$field] ?? null, $value, (string) $field);
        }

        return $this->data['objects'][$eIdx]['behaviours'][$bIdx] = $behaviour;
    }

    public function hasBehaviour(string $entityIdentifier, string $className): bool
    {
        $behaviours = $this->data['objects'][$this->findEntityIndex($entityIdentifier)]['behaviours'] ?? [];

        return in_array($className, array_column($behaviours, 'className'), true);
    }

    /** @return array<string, mixed> */
    public function behaviour(string $entityIdentifier, string $behaviourIdentifier): array
    {
        [$eIdx, $bIdx] = $this->findBehaviour($entityIdentifier, $behaviourIdentifier);

        return $this->data['objects'][$eIdx]['behaviours'][$bIdx];
    }

    /** @return array{0: int, 1: int} index of the entity and of its behaviour, by uuid or by a class it has only once */
    private function findBehaviour(string $entityIdentifier, string $behaviourIdentifier): array
    {
        $eIdx = $this->findEntityIndex($entityIdentifier);
        $behaviours = $this->data['objects'][$eIdx]['behaviours'] ?? [];
        $sameClass = [];
        foreach ($behaviours as $i => $b) {
            if (($b['uuid'] ?? null) === $behaviourIdentifier) {
                return [$eIdx, $i];
            }
            if (($b['className'] ?? null) === $behaviourIdentifier) {
                $sameClass[] = $i;
            }
        }
        if (count($sameClass) === 1) {
            return [$eIdx, $sameClass[0]];
        }
        if ($sameClass !== []) {
            throw new \InvalidArgumentException("The entity has more than one $behaviourIdentifier; use the uuid of one: ".implode(', ', array_map(static fn (int $i) => (string) ($behaviours[$i]['uuid'] ?? ''), $sameClass)).'.');
        }

        throw new \InvalidArgumentException("Behaviour '$behaviourIdentifier' not found on entity '$entityIdentifier'. It has: ".(implode(', ', array_map(static fn (array $b) => (string) ($b['className'] ?? ''), $behaviours)) ?: 'none').'.');
    }

    public function removeBehaviour(string $entityIdentifier, string $behaviourIdentifier): bool
    {
        $eIdx = $this->findEntityIndex($entityIdentifier);
        $before = count($this->data['objects'][$eIdx]['behaviours']);
        $this->data['objects'][$eIdx]['behaviours'] = array_values(array_filter(
            $this->data['objects'][$eIdx]['behaviours'],
            static fn (array $b) => ($b['uuid'] ?? null) !== $behaviourIdentifier && ($b['className'] ?? null) !== $behaviourIdentifier,
        ));

        return count($this->data['objects'][$eIdx]['behaviours']) < $before;
    }

    /**
     * Updates renderPipeline.settings and/or sceneFog.
     *
     * @param array<string, mixed>|null $renderSettings
     * @param array<string, mixed>|null $fogSettings
     */
    public function updateSettings(?array $renderSettings, ?array $fogSettings): void
    {
        if ($renderSettings !== null) {
            $this->data['renderPipeline'] ??= EngineValueFactory::renderPipeline();
            $settings = [...EngineValueFactory::renderPipeline()['settings'], ...($this->data['renderPipeline']['settings'] ?? [])];
            $this->data['renderPipeline']['settings'] = self::changeKnown($settings, $renderSettings, 'renderSettings');
        }

        if ($fogSettings !== null) {
            $this->data['sceneFog'] ??= EngineValueFactory::sceneFog();
            $this->data['sceneFog'] = self::changeKnown([...EngineValueFactory::sceneFog(), ...$this->data['sceneFog']], $fogSettings, 'fogSettings');
        }
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private static function changeKnown(array $settings, array $changes, string $what): array
    {
        KnownFields::require($changes, array_values(array_diff(array_keys($settings), ['type', 'name', 'className', 'uuid'])), $what);
        foreach ($changes as $name => $value) {
            $settings[$name] = ValueShape::fit($settings[$name], $value, $name);
        }

        return $settings;
    }

    /**
     * Returns raw entities belonging to a subtree (depth-first, root first) for prefab extraction.
     *
     * @return list<array<string, mixed>>
     */
    public function extractSubtree(string $rootIdentifier): array
    {
        $idx = $this->findEntityIndex($rootIdentifier);
        $rootUuid = (string) $this->data['objects'][$idx]['uuid'];
        $uuids = $this->collectSubtreeEntityUuids($rootUuid);

        $byUuid = [];
        foreach ($this->data['objects'] as $e) {
            $byUuid[$e['uuid']] = $e;
        }

        $result = [];
        foreach ($uuids as $u) {
            if (isset($byUuid[$u])) {
                $result[] = $byUuid[$u];
            }
        }

        return $result;
    }

    public function unlinkPrefabInstance(string $entityIdentifier): void
    {
        $idx = $this->findEntityIndex($entityIdentifier);
        $this->data['objects'][$idx]['prefabUri'] = '';
        $this->data['objects'][$idx]['prefabHash'] = '';
        unset($this->data['objects'][$idx]['prefabIds'], $this->data['objects'][$idx]['prefabOverrides']);
    }

    /**
     * Applies an in-place mutation to a raw entity array (used by domain helpers such as TerrainHelper).
     *
     * @param callable(array<string, mixed>&): mixed $mutator
     */
    public function mutateEntity(string $entityIdentifier, callable $mutator): mixed
    {
        $idx = $this->findEntityIndex($entityIdentifier);

        return $mutator($this->data['objects'][$idx]);
    }

    /** Scans all entities for Texture objects and ensures they exist in scene.textureMaps. */
    public function syncTextureMaps(): void
    {
        $found = [];
        $walk = static function (mixed $node) use (&$walk, &$found): void {
            if (!is_array($node)) {
                return;
            }
            if (($node['className'] ?? null) === 'Texture' && isset($node['url']) && is_string($node['url']) && $node['url'] !== '') {
                $found[$node['url']] = $node;
            } elseif (($node['className'] ?? null) === 'CubemapTexture' && isset($node['uris']) && is_array($node['uris'])) {
                $key = implode('|', array_map('strval', $node['uris']));
                if ($key !== '') {
                    $found[$key] = $node;
                }
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($this->data['objects']);

        foreach ($found as $key => $tex) {
            $this->data['textureMaps'][$key] ??= $tex;
        }
    }

    /** @return list<string> */
    private function collectSubtreeEntityUuids(string $rootEntityUuid): array
    {
        $childrenByParentTransform = [];
        $transformByEntity = [];
        foreach ($this->data['objects'] as $e) {
            $eUuid = (string) $e['uuid'];
            $tUuid = (string) ($e['transform']['uuid'] ?? '');
            $transformByEntity[$eUuid] = $tUuid;
            $parentT = $e['transform']['parent'] ?? null;
            if (is_string($parentT) && $parentT !== '') {
                $childrenByParentTransform[$parentT][] = $eUuid;
            }
        }

        $result = [];
        $stack = [$rootEntityUuid];
        while ($stack !== []) {
            $curr = array_pop($stack);
            if (in_array($curr, $result, true)) {
                continue;
            }
            $result[] = $curr;
            $tUuid = $transformByEntity[$curr] ?? '';
            foreach (array_reverse($childrenByParentTransform[$tUuid] ?? []) as $childUuid) {
                $stack[] = $childUuid;
            }
        }

        return $result;
    }

    private function pruneOrphanMeshMaps(): void
    {
        $referenced = [];
        foreach ($this->data['objects'] as $e) {
            foreach ($e['behaviours'] ?? [] as $b) {
                $mdUuid = $b['mesh']['meshData']['uuid'] ?? null;
                if (is_string($mdUuid) && $mdUuid !== '') {
                    $referenced[$mdUuid] = true;
                }
            }
        }
        foreach (array_keys($this->data['meshMaps']) as $key) {
            if (!isset($referenced[$key])) {
                unset($this->data['meshMaps'][$key]);
            }
        }
    }

    /** By uuid, or by a name that only one entity has. */
    private function findEntityIndex(string $identifier): int
    {
        $sameName = [];
        foreach ($this->data['objects'] as $i => $entity) {
            if (($entity['uuid'] ?? null) === $identifier) {
                return $i;
            }
            if (($entity['name'] ?? null) === $identifier) {
                $sameName[] = $i;
            }
        }
        if (count($sameName) === 1) {
            return $sameName[0];
        }
        if ($sameName !== []) {
            $places = array_map(fn (int $i) => $this->data['objects'][$i]['uuid'].' at '.$this->pathOf($i), array_slice($sameName, 0, 8));
            throw new \InvalidArgumentException(sprintf("%d entities are named '%s'; use a uuid: %s%s.", count($sameName), $identifier, implode('; ', $places), count($sameName) > 8 ? '; ...' : ''));
        }

        throw new \InvalidArgumentException("Entity '$identifier' not found in scene. scene_summary lists the entities.");
    }

    /** "Parent/Child/Name" */
    private function pathOf(int $index): string
    {
        $byTransform = array_flip(array_map(static fn (array $e) => (string) ($e['transform']['uuid'] ?? ''), $this->data['objects']));
        $names = $seen = [];
        while ($index !== null && !isset($seen[$index])) {
            $seen[$index] = true;
            array_unshift($names, (string) ($this->data['objects'][$index]['name'] ?? ''));
            $index = $byTransform[$this->data['objects'][$index]['transform']['parent'] ?? "\0"] ?? null;
        }

        return implode('/', $names);
    }
}
