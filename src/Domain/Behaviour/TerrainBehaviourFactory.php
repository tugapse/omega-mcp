<?php

namespace Omega\Mcp\Domain\Behaviour;

/**
 * Factory for Omega Engine 10.0 terrain companion behaviours (vegetation, grass, pebbles, outcrops, erosion).
 */
final class TerrainBehaviourFactory
{
    /** @var list<string> */
    public const CLASSES = [
        'TerrainVegetationBehaviour',
        'TerrainGrassBehaviour',
        'TerrainPebblesBehaviour',
        'TerrainOutcropsBehaviour',
        'TerrainErosionBehaviour',
    ];

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>|null
     */
    public static function create(string $className, array $base, array $properties): ?array
    {
        return match ($className) {
            'TerrainVegetationBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 0.5),
                'cell' => (float) ($properties['cell'] ?? 12.0),
                'water' => isset($properties['water']) ? (float) $properties['water'] : null,
                'woods' => (float) ($properties['woods'] ?? 110.0),
                'open' => (float) ($properties['open'] ?? 0.12),
                'autoFill' => (bool) ($properties['autoFill'] ?? false),
                'perFrame' => (int) ($properties['perFrame'] ?? 1),
                'holdDuringStrokes' => (bool) ($properties['holdDuringStrokes'] ?? true),
                'castShadows' => (bool) ($properties['castShadows'] ?? true),
                'roundLight' => (bool) ($properties['roundLight'] ?? true),
                'impostors' => (bool) ($properties['impostors'] ?? true),
                'drawDistance' => (float) ($properties['drawDistance'] ?? 500.0),
                'wind' => $properties['wind'] ?? [0.8, 0.6, 0.25, 0.9],
                'entries' => $properties['entries'] ?? [],
            ],
            'TerrainGrassBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 8.0),
                'layers' => $properties['layers'] ?? [0],
                'height' => (float) ($properties['height'] ?? 0.45),
                'width' => (float) ($properties['width'] ?? 0.3),
                'water' => isset($properties['water']) ? (float) $properties['water'] : null,
                'autoFill' => (bool) ($properties['autoFill'] ?? false),
                'radius' => (float) ($properties['radius'] ?? 60.0),
                'tile' => (float) ($properties['tile'] ?? 16.0),
                'perFrame' => (int) ($properties['perFrame'] ?? 1),
                'wind' => $properties['wind'] ?? [0.8, 0.6, 0.12, 1.6],
                'tipShade' => (float) ($properties['tipShade'] ?? 0.55),
                'patches' => (float) ($properties['patches'] ?? 0.7),
                'carpet' => (float) ($properties['carpet'] ?? 0.5),
                'carpetRadius' => (float) ($properties['carpetRadius'] ?? 22.0),
                'holdDuringStrokes' => (bool) ($properties['holdDuringStrokes'] ?? true),
                'kinds' => $properties['kinds'] ?? [],
                'entries' => $properties['entries'] ?? [],
            ],
            'TerrainPebblesBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 1.2),
                'layers' => $properties['layers'] ?? [],
                'size' => $properties['size'] ?? [0.06, 0.3],
                'maxSlope' => (float) ($properties['maxSlope'] ?? 40.0),
                'clusters' => (float) ($properties['clusters'] ?? 0.5),
                'water' => isset($properties['water']) ? (float) $properties['water'] : null,
                'variation' => (float) ($properties['variation'] ?? 0.5),
                'autoFill' => (bool) ($properties['autoFill'] ?? false),
                'color' => $properties['color'] ?? [0.36, 0.34, 0.31],
                'radius' => (float) ($properties['radius'] ?? 35.0),
                'tile' => (float) ($properties['tile'] ?? 16.0),
                'perFrame' => (int) ($properties['perFrame'] ?? 1),
                'holdDuringStrokes' => (bool) ($properties['holdDuringStrokes'] ?? true),
                'colliders' => (bool) ($properties['colliders'] ?? true),
                'entries' => $properties['entries'] ?? [],
            ],
            'TerrainOutcropsBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 0.35),
                'cell' => (float) ($properties['cell'] ?? 40.0),
                'size' => $properties['size'] ?? [8.0, 30.0],
                'slope' => $properties['slope'] ?? [18.0, 55.0],
                'heights' => $properties['heights'] ?? [-1000.0, 1000.0],
                'layers' => $properties['layers'] ?? [],
                'clusters' => (float) ($properties['clusters'] ?? 0.5),
                'sink' => (float) ($properties['sink'] ?? 0.4),
                'water' => isset($properties['water']) ? (float) $properties['water'] : null,
                'autoFill' => (bool) ($properties['autoFill'] ?? false),
                'terrainTextures' => (bool) ($properties['terrainTextures'] ?? true),
                'color' => $properties['color'] ?? [0.42, 0.4, 0.37],
                'castShadows' => (bool) ($properties['castShadows'] ?? true),
                'colliderReach' => (float) ($properties['colliderReach'] ?? 40.0),
                'radius' => (float) ($properties['radius'] ?? 250.0),
                'tile' => (float) ($properties['tile'] ?? 128.0),
                'perFrame' => (int) ($properties['perFrame'] ?? 2),
                'holdDuringStrokes' => (bool) ($properties['holdDuringStrokes'] ?? true),
                'entries' => $properties['entries'] ?? [],
            ],
            'TerrainErosionBehaviour' => [
                ...$base,
                'afterGenerate' => (bool) ($properties['afterGenerate'] ?? false),
                'onGrow' => (bool) ($properties['onGrow'] ?? false),
                'rules' => array_merge([
                    'seed' => 1,
                    'drops' => 0.6,
                    'strength' => 1.0,
                    'thermal' => 6,
                    'talus' => 40.0,
                    'slope' => [0.0, 90.0],
                    'heights' => [-10000.0, 10000.0],
                    'layers' => [],
                    'biomes' => [],
                    'fade' => 4.0,
                ], is_array($properties['rules'] ?? null) ? $properties['rules'] : []),
            ],
            default => null,
        };
    }
}
