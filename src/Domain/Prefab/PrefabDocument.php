<?php

namespace Omega\Mcp\Domain\Prefab;

use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Pure domain model for an Omega Engine .prefab (PrefabData v1) document.
 */
final class PrefabDocument
{
    /** @var array<string, mixed> */
    private array $data;

    /** @param array<string, mixed> $data */
    private function __construct(array $data)
    {
        if (($data['type'] ?? null) !== 'Prefab' || !is_array($data['objects'] ?? null) || !is_string($data['root'] ?? null)) {
            throw new \InvalidArgumentException('Invalid PrefabData JSON: expected type="Prefab", string root, and objects[].');
        }
        $this->data = $data;
        $this->data['textureMaps'] = is_array($this->data['textureMaps'] ?? null) ? $this->data['textureMaps'] : [];
    }

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid prefab JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Prefab JSON must be an object.');
        }

        return new self($decoded);
    }

    /**
     * Builds a PrefabData v1 document from an entity subtree extracted from a SceneDocument.
     *
     * @param list<array<string, mixed>> $entities depth-first subtree (root first)
     * @param array<string, mixed>       $sceneTextureMaps
     */
    public static function fromSubtree(string $name, array $entities, array $sceneTextureMaps = []): self
    {
        if ($entities === []) {
            throw new \InvalidArgumentException('Cannot create prefab from an empty entity subtree.');
        }

        $objects = $entities;
        // Root of a prefab has no parent and no prefab link metadata.
        unset($objects[0]['transform']['parent'], $objects[0]['prefabIds'], $objects[0]['prefabOverrides']);
        $objects[0]['prefabUri'] = '';
        $objects[0]['prefabHash'] = '';

        $textureMaps = [];
        $walk = static function (mixed $node) use (&$walk, &$textureMaps, $sceneTextureMaps): void {
            if (!is_array($node)) {
                return;
            }
            if (($node['className'] ?? null) === 'Texture' && isset($node['url']) && is_string($node['url'])) {
                $textureMaps[$node['url']] = $sceneTextureMaps[$node['url']] ?? $node;
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($objects);

        return new self([
            'type' => 'Prefab',
            'version' => 1,
            'name' => $name,
            'root' => (string) $objects[0]['uuid'],
            'objects' => $objects,
            'textureMaps' => $textureMaps,
        ]);
    }

    public function toJson(): string
    {
        $out = $this->data;
        if ($out['textureMaps'] === []) {
            $out['textureMaps'] = new \stdClass();
        }

        return json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function contentHash(): string
    {
        return PrefabHash::contentHash($this->data['objects']);
    }

    /** @return array<string, mixed> */
    public function inspect(): array
    {
        $byTransform = [];
        foreach ($this->data['objects'] as $e) {
            if (isset($e['transform']['uuid'])) {
                $byTransform[$e['transform']['uuid']] = $e['uuid'];
            }
        }

        $entities = [];
        foreach ($this->data['objects'] as $e) {
            $parentT = $e['transform']['parent'] ?? null;
            $entities[] = [
                'uuid' => $e['uuid'],
                'name' => $e['name'] ?? '',
                'className' => $e['className'] ?? 'SceneEntity',
                'active' => (bool) ($e['active'] ?? true),
                'parentEntityUuid' => is_string($parentT) ? ($byTransform[$parentT] ?? null) : null,
                'position' => $e['transform']['position'] ?? [0, 0, 0],
                'behaviours' => array_map(
                    static fn (array $b) => (string) ($b['className'] ?? $b['type'] ?? 'Unknown'),
                    (array) ($e['behaviours'] ?? []),
                ),
            ];
        }

        return [
            'name' => $this->data['name'] ?? '',
            'version' => $this->data['version'] ?? 1,
            'root' => $this->data['root'],
            'contentHash' => $this->contentHash(),
            'source' => $this->data['source'] ?? null,
            'textureCount' => count($this->data['textureMaps']),
            'entities' => $entities,
        ];
    }

    /**
     * Instantiates this prefab into a SceneDocument with fresh UUIDs and optional linking.
     *
     * @param list<float> $position
     * @param list<float> $rotation
     * @param list<float> $scale
     * @return array<string, mixed> summary of the instantiated root entity
     */
    public function instantiateInto(
        SceneDocument $scene,
        string $prefabAssetId,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?string $parentTransformUuid = null,
        bool $linked = true,
        ?string $overrideName = null,
    ): array {
        $prefabIds = [];
        $clones = [];
        $rootPrefabUuid = (string) $this->data['root'];

        foreach ($this->data['objects'] as $src) {
            $clone = $src;
            $oldEntityUuid = (string) $clone['uuid'];
            $newEntityUuid = EngineValueFactory::uuid();
            $prefabIds[$oldEntityUuid] = $newEntityUuid;
            $clone['uuid'] = $newEntityUuid;

            $oldTransformUuid = (string) $clone['transform']['uuid'];
            $newTransformUuid = EngineValueFactory::uuid();
            $prefabIds[$oldTransformUuid] = $newTransformUuid;
            $clone['transform']['uuid'] = $newTransformUuid;

            foreach ($clone['behaviours'] ?? [] as $bi => $b) {
                $oldBUuid = (string) ($b['uuid'] ?? '');
                $newBUuid = EngineValueFactory::uuid();
                if ($oldBUuid !== '') {
                    $prefabIds[$oldBUuid] = $newBUuid;
                }
                $clone['behaviours'][$bi]['uuid'] = $newBUuid;

                // Register inline MeshData into scene.meshMaps if present.
                if (isset($b['mesh']['meshData']) && is_array($b['mesh']['meshData'])) {
                    $scene->registerMeshData($b['mesh']['meshData']);
                }
            }

            $clones[] = [$oldEntityUuid, $clone];
        }

        $rootInstanceUuid = $prefabIds[$rootPrefabUuid] ?? $clones[0][1]['uuid'];

        foreach ($clones as [$oldEntityUuid, $clone]) {
            // Remap transform.parent and boneIds using $prefabIds
            if ($oldEntityUuid === $rootPrefabUuid) {
                $clone['transform']['position'] = [(float) ($position[0] ?? 0.0), (float) ($position[1] ?? 0.0), (float) ($position[2] ?? 0.0)];
                $clone['transform']['rotation'] = [(float) ($rotation[0] ?? 0.0), (float) ($rotation[1] ?? 0.0), (float) ($rotation[2] ?? 0.0)];
                $clone['transform']['scale'] = [(float) ($scale[0] ?? 1.0), (float) ($scale[1] ?? 1.0), (float) ($scale[2] ?? 1.0)];
                if ($parentTransformUuid !== null && $parentTransformUuid !== '') {
                    $clone['transform']['parent'] = $parentTransformUuid;
                } else {
                    unset($clone['transform']['parent']);
                }
                if ($overrideName !== null && $overrideName !== '') {
                    $clone['name'] = $overrideName;
                }
                if ($linked) {
                    $clone['prefabUri'] = 'asset://'.$prefabAssetId;
                    $clone['prefabIds'] = $prefabIds;
                    $clone['prefabHash'] = $this->contentHash();
                }
            } else {
                $parent = $clone['transform']['parent'] ?? null;
                if (is_string($parent) && isset($prefabIds[$parent])) {
                    $clone['transform']['parent'] = $prefabIds[$parent];
                }
            }

            foreach ($clone['behaviours'] ?? [] as $bi => $b) {
                if (isset($b['boneIds']) && is_array($b['boneIds'])) {
                    $clone['behaviours'][$bi]['boneIds'] = array_map(
                        static fn (string $id) => $prefabIds[$id] ?? $id,
                        array_map('strval', $b['boneIds']),
                    );
                }
            }

            $scene->addEntity($clone);
        }

        $scene->syncTextureMaps();

        return $scene->getEntity($rootInstanceUuid);
    }

    /**
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    public function updateEntity(string $identifier, array $updates): array
    {
        foreach ($this->data['objects'] as $i => $entity) {
            if (($entity['uuid'] ?? null) === $identifier || ($entity['name'] ?? null) === $identifier) {
                foreach (['name', 'active', 'show', 'tag', 'updateInEditor'] as $field) {
                    if (array_key_exists($field, $updates) && $updates[$field] !== null) {
                        $this->data['objects'][$i][$field] = $updates[$field];
                    }
                }
                foreach (['position', 'rotation', 'scale'] as $tField) {
                    if (isset($updates[$tField]) && is_array($updates[$tField])) {
                        $this->data['objects'][$i]['transform'][$tField] = [
                            (float) ($updates[$tField][0] ?? 0.0),
                            (float) ($updates[$tField][1] ?? 0.0),
                            (float) ($updates[$tField][2] ?? 0.0),
                        ];
                    }
                }

                return $this->data['objects'][$i];
            }
        }

        throw new \InvalidArgumentException("Entity '$identifier' not found in prefab.");
    }
}
