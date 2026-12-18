<?php

namespace App\Domain\Behaviour;

use App\Schema\EngineValueFactory;

/**
 * Creates valid Omega Engine EntityBehaviour JSON structures (built-in or custom script classes).
 */
final class BehaviourFactory
{
    /** @var list<string> */
    public const BUILTIN_BEHAVIOURS = [
        'MeshRendererBehaviour',
        'SkinnedMeshRendererBehaviour',
        'SkyboxRenderer',
        'RigidBodyBehaviour',
        'ColliderBehaviour',
        'AudioEmitterBehaviour',
        'AudioListenerBehaviour',
        'Animator',
        'RotateBehaviour',
        'CameraFlyBehaviour',
        'SunBehaviour',
        'TerrainVegetationBehaviour',
        'TerrainGrassBehaviour',
        'TerrainPebblesBehaviour',
        'TerrainOutcropsBehaviour',
        'TerrainErosionBehaviour',
    ];

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public static function create(string $className, array $properties = []): array
    {
        $base = [
            ...EngineValueFactory::base($className, (string) ($properties['name'] ?? $className)),
            'active' => (bool) ($properties['active'] ?? true),
        ];

        return match ($className) {
            'MeshRendererBehaviour' => self::meshRenderer($base, $properties),
            'SkinnedMeshRendererBehaviour' => self::skinnedMeshRenderer($base, $properties),
            'SkyboxRenderer' => [
                ...$base,
                'shader' => MaterialFactory::skyboxShader(is_array($properties['material'] ?? null) ? $properties['material'] : $properties),
            ],
            'RigidBodyBehaviour' => self::rigidBody($base, $properties),
            'ColliderBehaviour' => self::collider($base, $properties),
            'AudioEmitterBehaviour' => self::audioEmitter($base, $properties),
            'AudioListenerBehaviour' => self::audioListener($base, $properties),
            'Animator' => [
                ...$base,
                'clipUris' => array_values(array_map('strval', (array) ($properties['clipUris'] ?? []))),
                'defaultClip' => (string) ($properties['defaultClip'] ?? ''),
                'playOnStart' => (bool) ($properties['playOnStart'] ?? true),
                'speed' => (float) ($properties['speed'] ?? 1.0),
                'loop' => (bool) ($properties['loop'] ?? true),
                'playInEditor' => (bool) ($properties['playInEditor'] ?? false),
                'inPlace' => (bool) ($properties['inPlace'] ?? false),
            ],
            'RotateBehaviour' => [
                ...$base,
                'rotationAngle' => is_array($properties['rotationAngle'] ?? null)
                    ? EngineValueFactory::vector3(
                        (float) ($properties['rotationAngle']['x'] ?? $properties['rotationAngle'][0] ?? 0.0),
                        (float) ($properties['rotationAngle']['y'] ?? $properties['rotationAngle'][1] ?? 1.0),
                        (float) ($properties['rotationAngle']['z'] ?? $properties['rotationAngle'][2] ?? 0.0),
                    )
                    : EngineValueFactory::vector3(0.0, 1.0, 0.0),
                'speed' => (float) ($properties['speed'] ?? 0.005),
            ],
            'CameraFlyBehaviour' => $base,
            'SunBehaviour' => self::sun($base, $properties),
            'TerrainVegetationBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 0.5),
                'cell' => (float) ($properties['cell'] ?? 6.0),
                'water' => isset($properties['water']) ? (float) $properties['water'] : null,
                'woods' => (float) ($properties['woods'] ?? 110.0),
                'open' => (float) ($properties['open'] ?? 0.12),
                'autoFill' => (bool) ($properties['autoFill'] ?? false),
                'perFrame' => (int) ($properties['perFrame'] ?? 1),
                'holdDuringStrokes' => (bool) ($properties['holdDuringStrokes'] ?? true),
                'castShadows' => (bool) ($properties['castShadows'] ?? true),
                'wind' => $properties['wind'] ?? [0.8, 0.6, 0.25, 0.9],
                'entries' => $properties['entries'] ?? [],
            ],
            'TerrainGrassBehaviour' => [
                ...$base,
                'seed' => (int) ($properties['seed'] ?? 1),
                'density' => (float) ($properties['density'] ?? 2.5),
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
            // Custom user script behaviour (extends EntityBehaviour, registered in ObjectInstanciator)
            default => self::customBehaviour($base, $properties),
        };
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function meshRenderer(array $base, array $properties): array
    {
        $shaderType = strtolower((string) ($properties['shaderType'] ?? 'lit'));
        $matOptions = is_array($properties['material'] ?? null) ? $properties['material'] : $properties;
        $shader = $shaderType === 'unlit'
            ? MaterialFactory::unlitShader($matOptions)
            : MaterialFactory::litShader($matOptions);

        $b = [
            ...$base,
            'shader' => $shader,
        ];
        if (isset($properties['meshUri']) && is_string($properties['meshUri']) && $properties['meshUri'] !== '') {
            $b['meshUri'] = $properties['meshUri'];
        } elseif (isset($properties['mesh']) && is_array($properties['mesh'])) {
            $b['mesh'] = $properties['mesh'];
        }

        return $b;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function skinnedMeshRenderer(array $base, array $properties): array
    {
        $matOptions = is_array($properties['material'] ?? null) ? $properties['material'] : $properties;

        return [
            ...$base,
            'shader' => MaterialFactory::litShader($matOptions),
            'meshUri' => (string) ($properties['meshUri'] ?? ''),
            'skinUri' => (string) ($properties['skinUri'] ?? ''),
            'boneIds' => array_values(array_map('strval', (array) ($properties['boneIds'] ?? []))),
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function rigidBody(array $base, array $properties): array
    {
        $bodyType = (string) ($properties['bodyType'] ?? 'dynamic');
        if (!in_array($bodyType, ['dynamic', 'fixed', 'kinematic'], true)) {
            throw new \InvalidArgumentException("Invalid bodyType '$bodyType'. Expected: dynamic, fixed, kinematic.");
        }

        return [
            ...$base,
            'bodyType' => $bodyType,
            'mass' => (float) ($properties['mass'] ?? 0.0),
            'linearDamping' => (float) ($properties['linearDamping'] ?? 0.0),
            'angularDamping' => (float) ($properties['angularDamping'] ?? 0.05),
            'ccd' => (bool) ($properties['ccd'] ?? false),
            'gravityScale' => (float) ($properties['gravityScale'] ?? 1.0),
            'canSleep' => (bool) ($properties['canSleep'] ?? true),
            'freezePosition' => self::boolTriple($properties['freezePosition'] ?? [false, false, false]),
            'freezeRotation' => self::boolTriple($properties['freezeRotation'] ?? [false, false, false]),
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function collider(array $base, array $properties): array
    {
        $shape = is_array($properties['shape'] ?? null)
            ? $properties['shape']
            : ['type' => 'box', 'halfExtents' => [0.5, 0.5, 0.5]];

        $offset = is_array($properties['offset'] ?? null)
            ? [(float) ($properties['offset'][0] ?? 0.0), (float) ($properties['offset'][1] ?? 0.0), (float) ($properties['offset'][2] ?? 0.0)]
            : [0.0, 0.0, 0.0];

        return [
            ...$base,
            'shape' => $shape,
            'offset' => $offset,
            'friction' => (float) ($properties['friction'] ?? 0.5),
            'restitution' => (float) ($properties['restitution'] ?? 0.0),
            'density' => (float) ($properties['density'] ?? 1.0),
            'mass' => (float) ($properties['mass'] ?? 0.0),
            'sensor' => (bool) ($properties['sensor'] ?? false),
            'contactEvents' => (bool) ($properties['contactEvents'] ?? false),
            'contactForceThreshold' => (float) ($properties['contactForceThreshold'] ?? -1.0),
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function audioEmitter(array $base, array $properties): array
    {
        $filters = [];
        foreach ((array) ($properties['filters'] ?? []) as $filter) {
            if (is_array($filter) && isset($filter['className'])) {
                $filters[] = AudioFilterFactory::create((string) $filter['className'], $filter);
            }
        }

        return [
            ...$base,
            'clips' => array_values((array) ($properties['clips'] ?? [])),
            'volume' => (float) ($properties['volume'] ?? 1.0),
            'pitch' => (float) ($properties['pitch'] ?? 1.0),
            'pitchVariation' => (float) ($properties['pitchVariation'] ?? 0.0),
            'loop' => (bool) ($properties['loop'] ?? false),
            'playOnStart' => (bool) ($properties['playOnStart'] ?? true),
            'bus' => (string) ($properties['bus'] ?? 'sfx'),
            'spatial' => (float) ($properties['spatial'] ?? 1.0),
            'minDistance' => (float) ($properties['minDistance'] ?? 1.0),
            'maxDistance' => (float) ($properties['maxDistance'] ?? 50.0),
            'rolloff' => (string) ($properties['rolloff'] ?? 'natural'),
            'cone' => (bool) ($properties['cone'] ?? false),
            'coneInner' => (float) ($properties['coneInner'] ?? 60.0),
            'coneOuter' => (float) ($properties['coneOuter'] ?? 120.0),
            'coneVolume' => (float) ($properties['coneVolume'] ?? 0.2),
            'reverb' => (float) ($properties['reverb'] ?? 0.0),
            'filters' => $filters,
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function audioListener(array $base, array $properties): array
    {
        $filters = [];
        foreach ((array) ($properties['filters'] ?? []) as $filter) {
            if (is_array($filter) && isset($filter['className'])) {
                $filters[] = AudioFilterFactory::create((string) $filter['className'], $filter);
            }
        }

        return [
            ...$base,
            'volume' => min(2.0, max(0.0, (float) ($properties['volume'] ?? 1.0))),
            'orientation' => (string) ($properties['orientation'] ?? 'camera'),
            'filters' => $filters,
        ];
    }

    /**
     * Note: preserves engine's exact "lighColor" key spelling.
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function sun(array $base, array $properties): array
    {
        return [
            ...$base,
            'dayCycleSettings' => [
                'speed' => EngineValueFactory::numberRange((float) ($properties['speed'] ?? 0.0), 0.0, 100.0, 1.0),
                'timeOfDay' => EngineValueFactory::numberRange((float) ($properties['timeOfDay'] ?? 11.0), 0.0, 24.01, 0.5),
            ],
            'hours' => ['sunrise' => 6.0, 'noon' => 12.0, 'sunset' => 18.5, 'night' => 20.0],
            'lighColor' => [
                'sunriseColor' => EngineValueFactory::color(1.0, 0.55, 0.3, 1.0),
                'noonColor' => EngineValueFactory::color(1.0, 0.98, 0.95, 1.0),
                'sunsetColor' => EngineValueFactory::color(1.0, 0.45, 0.25, 1.0),
                'nightColor' => EngineValueFactory::color(0.15, 0.2, 0.35, 1.0),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function customBehaviour(array $base, array $properties): array
    {
        $extra = $properties;
        unset($extra['type'], $extra['className'], $extra['uuid'], $extra['name'], $extra['active']);

        return [...$base, ...$extra];
    }

    /**
     * @param mixed $input
     * @return list<bool>
     */
    private static function boolTriple(mixed $input): array
    {
        if (!is_array($input)) {
            return [false, false, false];
        }

        return [(bool) ($input[0] ?? false), (bool) ($input[1] ?? false), (bool) ($input[2] ?? false)];
    }
}
