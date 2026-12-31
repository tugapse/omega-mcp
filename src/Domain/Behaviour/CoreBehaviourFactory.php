<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Factory for core gameplay, physics, audio, animation, camera, and sun behaviours.
 */
final class CoreBehaviourFactory
{
    /** @var list<string> */
    public const CLASSES = [
        'RigidBodyBehaviour',
        'ColliderBehaviour',
        'AudioEmitterBehaviour',
        'AudioListenerBehaviour',
        'Animator',
        'RotateBehaviour',
        'CameraFlyBehaviour',
        'CameraOrbitBehaviour',
        'SunBehaviour',
    ];

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>|null
     */
    public static function create(string $className, array $base, array $properties): ?array
    {
        return match ($className) {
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
            'CameraOrbitBehaviour' => self::cameraOrbit($base, $properties),
            'SunBehaviour' => self::sun($base, $properties),
            default => null,
        };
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
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function cameraOrbit(array $base, array $properties): array
    {
        $target = is_array($properties['target'] ?? null)
            ? [(float) ($properties['target'][0] ?? 0.0), (float) ($properties['target'][1] ?? 0.0), (float) ($properties['target'][2] ?? 0.0)]
            : [0.0, 0.0, 0.0];

        return [
            ...$base,
            'target' => $target,
            'distance' => (float) ($properties['distance'] ?? 4.0),
            'minDistance' => (float) ($properties['minDistance'] ?? 0.2),
            'maxDistance' => (float) ($properties['maxDistance'] ?? 200.0),
            'yaw' => (float) ($properties['yaw'] ?? 0.0),
            'pitch' => (float) ($properties['pitch'] ?? 0.25),
            'orbitSpeed' => (float) ($properties['orbitSpeed'] ?? 0.008),
            'panSpeed' => (float) ($properties['panSpeed'] ?? 0.0018),
            'zoomSpeed' => (float) ($properties['zoomSpeed'] ?? 0.0015),
            'damping' => (float) ($properties['damping'] ?? 0.2),
            'autoRotateSpeed' => (float) ($properties['autoRotateSpeed'] ?? 0.0),
            'orbitButton' => (int) ($properties['orbitButton'] ?? 0),
            'panButton' => (int) ($properties['panButton'] ?? 2),
        ];
    }

    /**
     * Engine 9.0+ SunBehaviour structure (preserves exact "lighColor" key spelling).
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function sun(array $base, array $properties): array
    {
        $sunProps = is_array($properties['sun'] ?? null) ? $properties['sun'] : [];
        $moonProps = is_array($properties['moon'] ?? null) ? $properties['moon'] : [];
        $shadowProps = is_array($properties['shadows'] ?? null) ? $properties['shadows'] : [];

        return [
            ...$base,
            'dayCycleSettings' => [
                'speed' => EngineValueFactory::numberRange((float) ($properties['speed'] ?? 0.0), 0.0, 100.0, 1.0),
                'timeOfDay' => EngineValueFactory::numberRange((float) ($properties['timeOfDay'] ?? 11.0), 0.0, 24.01, 0.5),
            ],
            'hours' => is_array($properties['hours'] ?? null)
                ? $properties['hours']
                : ['sunrise' => 6.0, 'noon' => 12.0, 'sunset' => 18.5, 'night' => 20.0],
            'lighColor' => [
                'sunriseColor' => EngineValueFactory::color(1.0, 0.745, 0.471, 1.0),
                'noonColor' => EngineValueFactory::color(1.0, 0.98, 0.961, 1.0),
                'sunsetColor' => EngineValueFactory::color(1.0, 0.588, 0.314, 1.0),
                'nightColor' => EngineValueFactory::color(0.118, 0.157, 0.235, 1.0),
            ],
            'dayPhaseColors' => [
                'sunriseSkyColor' => EngineValueFactory::color(0.43, 0.47, 0.57, 1.0),
                'sunriseHorizonColor' => EngineValueFactory::color(0.34, 0.35, 0.35, 1.0),
                'noonSkyColor' => EngineValueFactory::color(0.53, 0.81, 0.92, 1.0),
                'noonHorizonColor' => EngineValueFactory::color(0.86, 0.92, 0.98, 1.0),
                'sunsetSkyColor' => EngineValueFactory::color(0.19, 0.21, 0.34, 1.0),
                'sunsetHorizonColor' => EngineValueFactory::color(0.32, 0.29, 0.28, 1.0),
                'nightSkyColor' => EngineValueFactory::color(0.04, 0.06, 0.12, 1.0),
                'nightHorizonColor' => EngineValueFactory::color(0.08, 0.12, 0.2, 1.0),
            ],
            'sun' => [
                'colorFromSky' => (bool) ($sunProps['colorFromSky'] ?? true),
                'sunHeight' => EngineValueFactory::numberRange((float) ($sunProps['sunHeight'] ?? 0.725), 0.0, 0.9, 0.015),
            ],
            'moon' => [
                'phaseSpeed' => (float) ($moonProps['phaseSpeed'] ?? 0.0005),
                'followsPhase' => (bool) ($moonProps['followsPhase'] ?? true),
                'useDirectionalLight' => (bool) ($moonProps['useDirectionalLight'] ?? false),
            ],
            'shadows' => [
                'nightStrength' => EngineValueFactory::numberRange((float) ($shadowProps['nightStrength'] ?? 0.2), 0.0, 1.0, 0.01),
                'dayStrength' => EngineValueFactory::numberRange((float) ($shadowProps['dayStrength'] ?? 0.75), 0.0, 1.0, 0.01),
                'fadeDuration' => EngineValueFactory::numberRange((float) ($shadowProps['fadeDuration'] ?? 1.2), 0.0, 2.0, 0.1),
            ],
        ];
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
