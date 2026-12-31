<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Factory for 3D rendering, environment, post-processing, particles, water, reflection, and world text behaviours.
 */
final class RenderBehaviourFactory
{
    /** @var list<string> */
    public const CLASSES = [
        'MeshRendererBehaviour',
        'SkinnedMeshRendererBehaviour',
        'PropRendererBehaviour',
        'SkyboxRenderer',
        'ParticleSystemBehaviour',
        'PostProcessVolume',
        'ReflectionProbe',
        'WaterBehaviour',
        'WaterVolumeBehaviour',
        'TextBehaviour',
    ];

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>|null
     */
    public static function create(string $className, array $base, array $properties): ?array
    {
        return match ($className) {
            'MeshRendererBehaviour' => self::meshRenderer($base, $properties),
            'SkinnedMeshRendererBehaviour' => self::skinnedMeshRenderer($base, $properties),
            'PropRendererBehaviour' => self::propRenderer($base, $properties),
            'SkyboxRenderer' => [
                ...$base,
                'shader' => MaterialFactory::skyboxShader(is_array($properties['material'] ?? null) ? $properties['material'] : $properties),
            ],
            'ParticleSystemBehaviour' => self::particleSystem($base, $properties),
            'PostProcessVolume' => self::postProcessVolume($base, $properties),
            'ReflectionProbe' => self::reflectionProbe($base, $properties),
            'WaterBehaviour' => self::water($base, $properties),
            'WaterVolumeBehaviour' => self::waterVolume($base, $properties),
            'TextBehaviour' => self::worldText($base, $properties),
            default => null,
        };
    }

    /**
     * Applies optional Engine 10.0 RendererBehaviour draw settings.
     *
     * @param array<string, mixed> $behaviour
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public static function applyDrawSettings(array $behaviour, array $properties): array
    {
        $fields = [
            'castShadows' => 'bool',
            'renderLayer' => 'int',
            'enableBlend' => 'bool',
            'enableCullFace' => 'bool',
            'cullFace' => 'int',
            'faceWinding' => 'int',
            'enableDepthTest' => 'bool',
            'depthMode' => 'int',
            'writeToDepthBuffer' => 'bool',
            'writeColor' => 'bool',
            'depthOffsetFactor' => 'float',
            'depthOffsetUnits' => 'float',
            'sortOrder' => 'int',
            'drawPrimitiveType' => 'int',
        ];

        foreach ($fields as $key => $type) {
            if (!array_key_exists($key, $properties) || $properties[$key] === null) {
                continue;
            }
            $behaviour[$key] = match ($type) {
                'bool' => (bool) $properties[$key],
                'int' => (int) $properties[$key],
                'float' => (float) $properties[$key],
            };
        }

        return $behaviour;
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
        $shader = match ($shaderType) {
            'unlit' => MaterialFactory::unlitShader($matOptions),
            'graph' => MaterialFactory::graphShader($matOptions, false),
            'graph_unlit', 'graphunlit' => MaterialFactory::graphShader($matOptions, true),
            default => MaterialFactory::litShader($matOptions),
        };

        $b = [
            ...$base,
            'shader' => $shader,
        ];
        if (isset($properties['meshUri']) && is_string($properties['meshUri']) && $properties['meshUri'] !== '') {
            $b['meshUri'] = $properties['meshUri'];
        } elseif (isset($properties['mesh']) && is_array($properties['mesh'])) {
            $b['mesh'] = $properties['mesh'];
        }

        return self::applyDrawSettings($b, $properties);
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function skinnedMeshRenderer(array $base, array $properties): array
    {
        $shaderType = strtolower((string) ($properties['shaderType'] ?? 'lit'));
        $matOptions = is_array($properties['material'] ?? null) ? $properties['material'] : $properties;
        $shader = match ($shaderType) {
            'unlit' => MaterialFactory::unlitShader($matOptions),
            'graph' => MaterialFactory::graphShader($matOptions, false),
            'graph_unlit', 'graphunlit' => MaterialFactory::graphShader($matOptions, true),
            default => MaterialFactory::litShader($matOptions),
        };

        return self::applyDrawSettings([
            ...$base,
            'shader' => $shader,
            'meshUri' => (string) ($properties['meshUri'] ?? ''),
            'skinUri' => (string) ($properties['skinUri'] ?? ''),
            'boneIds' => array_values(array_map('strval', (array) ($properties['boneIds'] ?? []))),
        ], $properties);
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function propRenderer(array $base, array $properties): array
    {
        return self::applyDrawSettings([
            ...$base,
            'propUri' => (string) ($properties['propUri'] ?? ''),
            'variant' => (int) ($properties['variant'] ?? 0),
            'castShadows' => (bool) ($properties['castShadows'] ?? true),
            'windStrength' => (float) ($properties['windStrength'] ?? 0.25),
            'windAngle' => (float) ($properties['windAngle'] ?? 0.0),
            'windSpeed' => (float) ($properties['windSpeed'] ?? 0.9),
        ], $properties);
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function particleSystem(array $base, array $properties): array
    {
        $start = is_array($properties['start'] ?? null) ? $properties['start'] : [];
        $color = isset($start['color']) && is_array($start['color'])
            ? EngineValueFactory::normalizeColor($start['color'])
            : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0);
        $color2 = isset($start['color2']) && is_array($start['color2'])
            ? EngineValueFactory::normalizeColor($start['color2'])
            : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0);

        $b = [
            ...$base,
            'kind' => (string) ($properties['kind'] ?? 'image'),
            'blending' => (string) ($properties['blending'] ?? 'alpha'),
            'playOnStart' => (bool) ($properties['playOnStart'] ?? true),
            'loop' => (bool) ($properties['loop'] ?? true),
            'duration' => (float) ($properties['duration'] ?? 5.0),
            'maxParticles' => (int) ($properties['maxParticles'] ?? 200),
            'seed' => (int) ($properties['seed'] ?? 0),
            'space' => (string) ($properties['space'] ?? 'world'),
            'start' => [
                ...$start,
                'color' => $color,
                'color2' => $color2,
            ],
        ];

        foreach (['emission', 'shape', 'motion', 'noise', 'overLife', 'appearance', 'collision', 'trails', 'subEmitters', 'textureUri', 'modelUri', 'variants', 'castShadows'] as $opt) {
            if (array_key_exists($opt, $properties)) {
                $b[$opt] = $properties[$opt];
            }
        }

        return $b;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function postProcessVolume(array $base, array $properties): array
    {
        $b = [
            ...$base,
            'global' => (bool) ($properties['global'] ?? true),
            'priority' => (float) ($properties['priority'] ?? 0.0),
            'weight' => (float) ($properties['weight'] ?? 1.0),
            'blendDistance' => (float) ($properties['blendDistance'] ?? 2.0),
        ];

        $effects = ['occlusion', 'depthOfField', 'autoExposure', 'bloom', 'grading', 'vignette', 'aberration', 'grain', 'colorTable'];
        foreach ($effects as $effect) {
            if (isset($properties[$effect]) && is_array($properties[$effect])) {
                $b[$effect] = $properties[$effect];
            }
        }

        return $b;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function reflectionProbe(array $base, array $properties): array
    {
        return [
            ...$base,
            'mode' => (string) ($properties['mode'] ?? 'baked'),
            'resolution' => (int) ($properties['resolution'] ?? 128),
            'intensity' => EngineValueFactory::numberRange((float) ($properties['intensity'] ?? 1.0), 0.0, 4.0, 0.05),
            'ambient' => EngineValueFactory::numberRange((float) ($properties['ambient'] ?? 0.0), 0.0, 1.0, 0.05),
            'blend' => EngineValueFactory::numberRange((float) ($properties['blend'] ?? 1.0), 0.0, 20.0, 0.1),
            'range' => EngineValueFactory::numberRange((float) ($properties['range'] ?? 200.0), 1.0, 2000.0, 1.0),
            'everyFrames' => EngineValueFactory::numberRange((float) ($properties['everyFrames'] ?? 60.0), 1.0, 3600.0, 1.0),
            'boxProjection' => (bool) ($properties['boxProjection'] ?? true),
        ];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function water(array $base, array $properties): array
    {
        $b = [
            ...$base,
            'shallowColor' => isset($properties['shallowColor']) && is_array($properties['shallowColor'])
                ? EngineValueFactory::normalizeColor($properties['shallowColor'])
                : EngineValueFactory::color(0.08, 0.42, 0.48, 1.0),
            'deepColor' => isset($properties['deepColor']) && is_array($properties['deepColor'])
                ? EngineValueFactory::normalizeColor($properties['deepColor'])
                : EngineValueFactory::color(0.01, 0.09, 0.18, 1.0),
            'foamColor' => isset($properties['foamColor']) && is_array($properties['foamColor'])
                ? EngineValueFactory::normalizeColor($properties['foamColor'])
                : EngineValueFactory::color(0.95, 0.98, 1.0, 1.0),
            'reflectionSource' => (string) ($properties['reflectionSource'] ?? 'sky'),
        ];

        $passthrough = ['waveHeight', 'waveLength', 'waveSpeed', 'windAngle', 'clarity', 'foamDepth', 'fresnel', 'roughness', 'refraction', 'subdivision', 'underwaterFog'];
        foreach ($passthrough as $key) {
            if (array_key_exists($key, $properties)) {
                $b[$key] = $properties[$key];
            }
        }

        return $b;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function waterVolume(array $base, array $properties): array
    {
        $b = [
            ...$base,
            'underwaterColor' => isset($properties['underwaterColor']) && is_array($properties['underwaterColor'])
                ? EngineValueFactory::normalizeColor($properties['underwaterColor'])
                : EngineValueFactory::color(0.02, 0.16, 0.24, 1.0),
        ];

        foreach (['waveHeight', 'waveLength', 'waveSpeed', 'windAngle', 'density', 'fogDistance'] as $key) {
            if (array_key_exists($key, $properties)) {
                $b[$key] = $properties[$key];
            }
        }

        return $b;
    }

    /**
     * Engine 10.0 TextBehaviour (DrawableBehaviour, no mesh/shader).
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private static function worldText(array $base, array $properties): array
    {
        $b = [
            ...$base,
            'text' => (string) ($properties['text'] ?? 'Text'),
            'fontSize' => (float) ($properties['fontSize'] ?? 1.0),
            'color' => isset($properties['color']) && is_array($properties['color'])
                ? EngineValueFactory::normalizeColor($properties['color'])
                : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            'align' => (string) ($properties['align'] ?? 'center'),
            'billboard' => (bool) ($properties['billboard'] ?? false),
        ];

        foreach (['fontFamily', 'fontUri', 'maxWidth', 'lineHeight', 'outlineColor', 'outlineWidth'] as $key) {
            if (array_key_exists($key, $properties)) {
                $b[$key] = $properties[$key];
            }
        }

        return $b;
    }
}
