<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Schema\EngineValueFactory;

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
    private function __construct(array $data)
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
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid scene JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Scene JSON must be an object.');
        }

        return new self($decoded);
    }

    public function toJson(): string
    {
        $this->syncTextureMaps();

        $out = $this->data;
        // SceneManager calls Object.values(meshMaps) -> empty maps MUST serialize as {} not [].
        if ($out['meshMaps'] === []) {
            $out['meshMaps'] = new \stdClass();
        }
        if ($out['textureMaps'] === []) {
            $out['textureMaps'] = new \stdClass();
        }

        return json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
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

        foreach ($entity['behaviours'] ?? [] as $bi => $b) {
            if (($b['className'] ?? '') === 'TerrainBehaviour' && isset($b['chunks']) && is_array($b['chunks'])) {
                $entity['behaviours'][$bi]['chunks'] = array_map(static fn (array $c) => [
                    'cx' => $c['cx'] ?? 0,
                    'cz' => $c['cz'] ?? 0,
                    'hasHeights' => isset($c['heights']),
                    'hasSplat' => isset($c['splat']),
                    'hasHoles' => isset($c['holes']),
                    'hasPlants' => isset($c['plants']),
                    'hasPlantKinds' => isset($c['plantKinds']),
                    'biome' => $c['biome'] ?? null,
                ], $b['chunks']);
            } elseif (($b['className'] ?? '') === 'MeshRendererBehaviour' && isset($b['mesh']['meshData']['vertices'])) {
                $md = $b['mesh']['meshData'];
                $entity['behaviours'][$bi]['mesh'] = [
                    'uuid' => $b['mesh']['uuid'] ?? null,
                    'meshDataUuid' => $md['uuid'] ?? null,
                    'vertexCount' => is_array($md['vertices']) ? count($md['vertices']) : 0,
                    'triangleCount' => is_array($md['indices'] ?? null) ? intdiv(count($md['indices']), 3) : 0,
                ];
            }
        }

        return $entity;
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
        $entity = &$this->data['objects'][$idx];

        foreach (['name', 'active', 'show', 'tag', 'updateInEditor'] as $field) {
            if (array_key_exists($field, $updates) && $updates[$field] !== null) {
                $entity[$field] = $updates[$field];
            }
        }
        foreach (['position', 'rotation', 'scale'] as $tField) {
            if (isset($updates[$tField]) && is_array($updates[$tField])) {
                $entity['transform'][$tField] = [
                    (float) ($updates[$tField][0] ?? 0.0),
                    (float) ($updates[$tField][1] ?? 0.0),
                    (float) ($updates[$tField][2] ?? 0.0),
                ];
            }
        }
        // Camera/Light-specific updates
        foreach (['isMain', 'fieldOfView', 'nearPlane', 'farPlane', 'orthoSize', 'cameraType', 'drawSkybox', 'postProcessing', 'castShadows', 'range', 'shadowStrength', 'invertLightDirection'] as $extra) {
            if (array_key_exists($extra, $updates) && $updates[$extra] !== null && array_key_exists($extra, $entity)) {
                $entity[$extra] = $updates[$extra];
            }
        }
        if (array_key_exists('background', $updates) && array_key_exists('background', $entity)) {
            $entity['background'] = is_array($updates['background'])
                ? [
                    (float) ($updates['background'][0] ?? 0.0),
                    (float) ($updates['background'][1] ?? 0.0),
                    (float) ($updates['background'][2] ?? 0.0),
                    (float) ($updates['background'][3] ?? 1.0),
                ]
                : null;
        }
        if (isset($updates['color']) && is_array($updates['color']) && array_key_exists('color', $entity)) {
            $entity['color'] = EngineValueFactory::normalizeColor($updates['color']);
        }

        return $this->getEntity((string) $entity['uuid']);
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

        foreach ($clones as &$clone) {
            $parent = $clone['transform']['parent'] ?? null;
            if (is_string($parent) && isset($uuidMap[$parent])) {
                $clone['transform']['parent'] = $uuidMap[$parent];
            }
            $this->data['objects'][] = $clone;
        }
        unset($clone);

        return $this->getEntity($uuidMap[$rootUuid]);
    }

    /** @return list<string> deleted entity UUIDs */
    public function deleteEntity(string $identifier, bool $includeDescendants = true): array
    {
        $idx = $this->findEntityIndex($identifier);
        $rootUuid = (string) $this->data['objects'][$idx]['uuid'];
        $toRemove = $includeDescendants ? $this->collectSubtreeEntityUuids($rootUuid) : [$rootUuid];

        $this->data['objects'] = array_values(array_filter(
            $this->data['objects'],
            static fn (array $e) => !in_array($e['uuid'], $toRemove, true),
        ));

        $this->pruneOrphanMeshMaps();

        return $toRemove;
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
        $eIdx = $this->findEntityIndex($entityIdentifier);
        $behaviours = &$this->data['objects'][$eIdx]['behaviours'];

        foreach ($behaviours as $bi => $b) {
            if (($b['uuid'] ?? null) === $behaviourIdentifier || ($b['className'] ?? null) === $behaviourIdentifier) {
                $protected = ['type', 'className', 'uuid'];
                foreach ($patch as $k => $v) {
                    if (in_array($k, $protected, true)) {
                        continue;
                    }
                    $behaviours[$bi][$k] = $v;
                }

                return $behaviours[$bi];
            }
        }

        throw new \InvalidArgumentException("Behaviour '$behaviourIdentifier' not found on entity.");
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
            $settings = &$this->data['renderPipeline']['settings'];
            foreach ($renderSettings as $key => $val) {
                if (isset($settings[$key]) && is_array($settings[$key]) && ($settings[$key]['className'] ?? null) === 'Range') {
                    $settings[$key]['value'] = (float) $val;
                } else {
                    $settings[$key] = $val;
                }
            }
        }

        if ($fogSettings !== null) {
            $this->data['sceneFog'] ??= EngineValueFactory::sceneFog();
            foreach ($fogSettings as $key => $val) {
                if ($key === 'color' && is_array($val)) {
                    $this->data['sceneFog']['color'] = EngineValueFactory::normalizeColor($val);
                } else {
                    $this->data['sceneFog'][$key] = $val;
                }
            }
        }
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

    private function findEntityIndex(string $identifier): int
    {
        foreach ($this->data['objects'] as $i => $entity) {
            if (($entity['uuid'] ?? null) === $identifier || ($entity['name'] ?? null) === $identifier) {
                return $i;
            }
        }

        throw new \InvalidArgumentException("Entity '$identifier' not found in scene.");
    }
}
