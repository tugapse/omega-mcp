<?php

namespace Omega\Mcp\Domain\Terrain;

use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;

/**
 * Pure domain helper for inspecting and editing TerrainBehaviour and its companion
 * vegetation/grass/pebbles/outcrops/erosion behaviours inside a SceneDocument,
 * always preserving Base64 chunk buffers intact.
 */
final class TerrainHelper
{
    public const MAX_LAYERS = 8;
    public const MAX_BIOMES = 4;
    public const MAX_PROP_ENTRIES = 16;

    private const COMPANION_CLASSES = [
        'TerrainVegetationBehaviour',
        'TerrainGrassBehaviour',
        'TerrainPebblesBehaviour',
        'TerrainOutcropsBehaviour',
        'TerrainErosionBehaviour',
    ];

    /** @return array<string, mixed> */
    public static function inspect(SceneDocument $scene, string $terrainEntity): array
    {
        $entity = $scene->getEntity($terrainEntity, true);
        $terrain = null;
        $companions = [];

        foreach ($entity['behaviours'] ?? [] as $b) {
            $cls = (string) ($b['className'] ?? '');
            if ($cls === 'TerrainBehaviour') {
                $terrain = $b;
            } elseif (in_array($cls, self::COMPANION_CLASSES, true)) {
                $companions[$cls] = $b;
            }
        }

        if ($terrain === null) {
            throw new \InvalidArgumentException("Entity '$terrainEntity' does not have a TerrainBehaviour.");
        }

        $chunks = array_map(static fn (array $c) => [
            'cx' => $c['cx'] ?? 0,
            'cz' => $c['cz'] ?? 0,
            'hasHeights' => isset($c['heights']),
            'hasSplat' => isset($c['splat']),
            'hasHoles' => isset($c['holes']),
            'hasPlants' => isset($c['plants']),
            'hasPlantKinds' => isset($c['plantKinds']),
            'biome' => $c['biome'] ?? null,
        ], (array) ($terrain['chunks'] ?? []));

        return [
            'entityUuid' => $entity['uuid'],
            'entityName' => $entity['name'] ?? '',
            'settings' => $terrain['settings'] ?? null,
            'lodBias' => $terrain['lodBias'] ?? 1.0,
            'castShadows' => $terrain['castShadows'] ?? true,
            'colliders' => $terrain['colliders'] ?? true,
            'friction' => $terrain['friction'] ?? 0.8,
            'caveSpacing' => $terrain['caveSpacing'] ?? 0.5,
            'material' => $terrain['material'] ?? null,
            'relief' => $terrain['relief'] ?? null,
            'caves' => $terrain['caves'] ?? [],
            'chunkCount' => count($chunks),
            'chunks' => $chunks,
            'companions' => $companions,
        ];
    }

    /**
     * @param array<string, mixed>      $settings
     * @param array<string, mixed>|null $materialSettings
     */
    public static function updateSettings(SceneDocument $scene, string $terrainEntity, array $settings, ?array $materialSettings = null): void
    {
        $scene->mutateEntity($terrainEntity, static function (array &$entity) use ($settings, $materialSettings): void {
            $bi = self::findTerrainBehaviourIndex($entity);
            foreach (['lodBias', 'castShadows', 'colliders', 'friction', 'caveSpacing'] as $field) {
                if (array_key_exists($field, $settings) && $settings[$field] !== null) {
                    $entity['behaviours'][$bi][$field] = $settings[$field];
                }
            }
            if ($materialSettings !== null) {
                $entity['behaviours'][$bi]['material'] ??= [];
                foreach (['heightBlend', 'macroVariation', 'triplanar', 'textureSize', 'parallax'] as $mField) {
                    if (array_key_exists($mField, $materialSettings) && $materialSettings[$mField] !== null) {
                        $entity['behaviours'][$bi]['material'][$mField] = $materialSettings[$mField];
                    }
                }
            }
        });
    }

    /** @param list<array<string, mixed>> $layers */
    public static function setLayers(SceneDocument $scene, string $terrainEntity, array $layers): void
    {
        if (count($layers) > self::MAX_LAYERS) {
            throw new \InvalidArgumentException('Terrain supports at most '.self::MAX_LAYERS.' layers.');
        }

        $scene->mutateEntity($terrainEntity, static function (array &$entity) use ($layers): void {
            $bi = self::findTerrainBehaviourIndex($entity);
            $entity['behaviours'][$bi]['material'] ??= [];
            $entity['behaviours'][$bi]['material']['layers'] = array_values($layers);
        });
    }

    /**
     * @param array<string, mixed>|null          $biomeOptions
     * @param list<array{cx: int, cz: int, biome: int|null}> $chunkOverrides
     */
    public static function setBiomes(SceneDocument $scene, string $terrainEntity, ?array $biomeOptions, array $chunkOverrides = []): void
    {
        if ($biomeOptions !== null && isset($biomeOptions['biomes']) && is_array($biomeOptions['biomes']) && count($biomeOptions['biomes']) > self::MAX_BIOMES) {
            throw new \InvalidArgumentException('Terrain supports at most '.self::MAX_BIOMES.' biomes.');
        }

        $scene->mutateEntity($terrainEntity, static function (array &$entity) use ($biomeOptions, $chunkOverrides): void {
            $bi = self::findTerrainBehaviourIndex($entity);
            if ($biomeOptions !== null) {
                $entity['behaviours'][$bi]['relief'] ??= [];
                $entity['behaviours'][$bi]['relief']['biomes'] = $biomeOptions;
            }
            if ($chunkOverrides !== [] && isset($entity['behaviours'][$bi]['chunks']) && is_array($entity['behaviours'][$bi]['chunks'])) {
                foreach ($chunkOverrides as $ov) {
                    $cx = (int) $ov['cx'];
                    $cz = (int) $ov['cz'];
                    foreach ($entity['behaviours'][$bi]['chunks'] as &$chunk) {
                        if ((int) ($chunk['cx'] ?? 0) === $cx && (int) ($chunk['cz'] ?? 0) === $cz) {
                            if ($ov['biome'] === null || (int) $ov['biome'] < 0) {
                                unset($chunk['biome']);
                            } else {
                                $chunk['biome'] = (int) $ov['biome'];
                            }
                        }
                    }
                    unset($chunk);
                }
            }
        });
    }

    /**
     * Configures entries[] and scatter parameters on one of the 4 terrain scatter behaviours
     * (creating the companion behaviour if not yet present on the terrain entity).
     *
     * @param list<array<string, mixed>>|null $entries
     * @param array<string, mixed>            $options
     */
    public static function setProps(
        SceneDocument $scene,
        string $terrainEntity,
        string $behaviourClass,
        ?array $entries = null,
        array $options = [],
    ): void {
        $allowed = [
            'TerrainVegetationBehaviour',
            'TerrainGrassBehaviour',
            'TerrainPebblesBehaviour',
            'TerrainOutcropsBehaviour',
        ];
        if (!in_array($behaviourClass, $allowed, true)) {
            throw new \InvalidArgumentException("Invalid terrain scatter behaviour '$behaviourClass'. Expected: ".implode(', ', $allowed).'.');
        }
        if ($entries !== null && count($entries) > self::MAX_PROP_ENTRIES) {
            throw new \InvalidArgumentException('A terrain scatter behaviour supports at most '.self::MAX_PROP_ENTRIES.' entries.');
        }

        $scene->mutateEntity($terrainEntity, static function (array &$entity) use ($behaviourClass, $entries, $options): void {
            self::findTerrainBehaviourIndex($entity);
            $idx = null;
            foreach ($entity['behaviours'] ?? [] as $i => $b) {
                if (($b['className'] ?? null) === $behaviourClass) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                $entity['behaviours'][] = BehaviourFactory::create($behaviourClass, $options);
                $idx = count($entity['behaviours']) - 1;
            } else {
                foreach ($options as $k => $v) {
                    if (!in_array($k, ['type', 'className', 'uuid'], true)) {
                        $entity['behaviours'][$idx][$k] = $v;
                    }
                }
            }
            if ($entries !== null) {
                $entity['behaviours'][$idx]['entries'] = array_values($entries);
            }
        });
    }

    /** @param list<array<string, mixed>> $caves */
    public static function setCaves(SceneDocument $scene, string $terrainEntity, array $caves): void
    {
        $scene->mutateEntity($terrainEntity, static function (array &$entity) use ($caves): void {
            $bi = self::findTerrainBehaviourIndex($entity);
            if ($caves === []) {
                unset($entity['behaviours'][$bi]['caves']);
            } else {
                $entity['behaviours'][$bi]['caves'] = array_values($caves);
            }
        });
    }

    /** @param array<string, mixed> $entity */
    private static function findTerrainBehaviourIndex(array $entity): int
    {
        foreach ($entity['behaviours'] ?? [] as $i => $b) {
            if (($b['className'] ?? null) === 'TerrainBehaviour') {
                return $i;
            }
        }

        throw new \InvalidArgumentException('Entity does not have a TerrainBehaviour.');
    }
}
