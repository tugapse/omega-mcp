<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/** Builds Omega Engine 10.x Shader + Material JSON structures. */
final class MaterialFactory
{
    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function litShader(array $options = []): array
    {
        $color = isset($options['color']) && is_array($options['color'])
            ? EngineValueFactory::normalizeColor($options['color'])
            : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0);

        $uvScale = isset($options['uvScale']) && is_array($options['uvScale'])
            ? [(float) ($options['uvScale'][0] ?? 1.0), (float) ($options['uvScale'][1] ?? 1.0)]
            : [1.0, 1.0];
        $uvOffset = isset($options['uvOffset']) && is_array($options['uvOffset'])
            ? [(float) ($options['uvOffset'][0] ?? 0.0), (float) ($options['uvOffset'][1] ?? 0.0)]
            : [0.0, 0.0];

        $emissiveColor = isset($options['emissiveColor']) && is_array($options['emissiveColor'])
            ? EngineValueFactory::normalizeColor($options['emissiveColor'])
            : EngineValueFactory::color(0.0, 0.0, 0.0, 1.0);

        $material = [
            ...EngineValueFactory::base('LitMaterial', (string) ($options['name'] ?? 'LitMaterial')),
            'color' => $color,
            'uvScale' => $uvScale,
            'uvOffset' => $uvOffset,
            'specularStrength' => (float) ($options['specularStrength'] ?? 0.5),
            'roughness' => (float) ($options['roughness'] ?? 0.5),
            'metallic' => (float) ($options['metallic'] ?? 0.0),
            'reflection' => (float) ($options['reflection'] ?? 0.0),
            'normalMapStrength' => (float) ($options['normalMapStrength'] ?? 0.1),
            'emissiveColor' => $emissiveColor,
            'emissiveStrength' => (float) ($options['emissiveStrength'] ?? 1.0),
        ];

        $shader = [
            ...EngineValueFactory::base('LitShader', 'LitShader'),
            'vertexUri' => 'assets/shaders/vertex/default.vert',
            'fragUri' => 'assets/shaders/frag/default-lit.frag',
            'material' => $material,
        ];

        foreach (['mainTex', 'normalTex', 'specularTex', 'roughnessTex', 'metallicRoughnessTex', 'aoTex', 'emissiveTex'] as $slot) {
            if (isset($options[$slot]) && is_string($options[$slot]) && $options[$slot] !== '') {
                $tex = EngineValueFactory::texture($options[$slot]);
                $shader['material'][$slot] = $tex;
            }
        }

        return $shader;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function unlitShader(array $options = []): array
    {
        $color = isset($options['color']) && is_array($options['color'])
            ? EngineValueFactory::normalizeColor($options['color'])
            : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0);

        $uvScale = isset($options['uvScale']) && is_array($options['uvScale'])
            ? [(float) ($options['uvScale'][0] ?? 1.0), (float) ($options['uvScale'][1] ?? 1.0)]
            : [1.0, 1.0];
        $uvOffset = isset($options['uvOffset']) && is_array($options['uvOffset'])
            ? [(float) ($options['uvOffset'][0] ?? 0.0), (float) ($options['uvOffset'][1] ?? 0.0)]
            : [0.0, 0.0];

        $material = [
            ...EngineValueFactory::base('UnlitMaterial', (string) ($options['name'] ?? 'UnlitMaterial')),
            'color' => $color,
            'uvScale' => $uvScale,
            'uvOffset' => $uvOffset,
        ];
        if (isset($options['mainTex']) && is_string($options['mainTex']) && $options['mainTex'] !== '') {
            $material['mainTex'] = EngineValueFactory::texture($options['mainTex']);
        }

        return [
            ...EngineValueFactory::base('UnlitShader', 'UnlitShader'),
            'vertexUri' => 'assets/shaders/vertex/default.vert',
            'fragUri' => 'assets/shaders/frag/default-unlit.frag',
            'material' => $material,
        ];
    }

    /**
     * Builds a GraphShader (lit) or GraphUnlitShader (unlit) paired with a GraphMaterial.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function graphShader(array $options = [], bool $unlit = false): array
    {
        $textures = [];
        if (isset($options['textures']) && is_array($options['textures'])) {
            foreach ($options['textures'] as $propName => $texVal) {
                if (is_string($texVal) && $texVal !== '') {
                    $textures[(string) $propName] = EngineValueFactory::texture($texVal);
                } elseif (is_array($texVal)) {
                    $textures[(string) $propName] = $texVal;
                }
            }
        }

        $cubemaps = [];
        if (isset($options['cubemaps']) && is_array($options['cubemaps'])) {
            foreach ($options['cubemaps'] as $propName => $uri) {
                if (is_string($uri) && $uri !== '') {
                    $cubemaps[(string) $propName] = $uri;
                }
            }
        }

        $values = isset($options['values']) && is_array($options['values']) ? $options['values'] : [];

        $material = [
            ...EngineValueFactory::base('GraphMaterial', (string) ($options['name'] ?? 'GraphMaterial')),
            'color' => isset($options['color']) && is_array($options['color'])
                ? EngineValueFactory::normalizeColor($options['color'])
                : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            'roughness' => (float) ($options['roughness'] ?? 0.5),
            'metallic' => (float) ($options['metallic'] ?? 0.0),
            'reflection' => (float) ($options['reflection'] ?? 0.0),
            'specularStrength' => (float) ($options['specularStrength'] ?? 0.5),
            'graphUri' => (string) ($options['graphUri'] ?? ''),
            'values' => $values === [] ? new \stdClass() : $values,
            'textures' => $textures === [] ? new \stdClass() : $textures,
            'cubemaps' => $cubemaps === [] ? new \stdClass() : $cubemaps,
        ];

        $shaderClass = $unlit ? 'GraphUnlitShader' : 'GraphShader';

        return [
            ...EngineValueFactory::base($shaderClass, $shaderClass),
            'material' => $material,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function skyboxShader(array $options = []): array
    {
        $material = [
            ...EngineValueFactory::base('SkyboxMaterial', 'SkyboxMaterial'),
            'color' => EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            'skyColor' => isset($options['skyColor']) && is_array($options['skyColor'])
                ? EngineValueFactory::normalizeColor($options['skyColor'])
                : EngineValueFactory::color(0.35, 0.53, 0.7, 1.0),
            'horizonColor' => isset($options['horizonColor']) && is_array($options['horizonColor'])
                ? EngineValueFactory::normalizeColor($options['horizonColor'])
                : EngineValueFactory::color(0.7, 0.75, 0.8, 1.0),
            'groundColor' => isset($options['groundColor']) && is_array($options['groundColor'])
                ? EngineValueFactory::normalizeColor($options['groundColor'])
                : EngineValueFactory::color(0.2, 0.2, 0.2, 1.0),
            'exponent' => (float) ($options['exponent'] ?? 0.6),
            'atmosphere' => (bool) ($options['atmosphere'] ?? false),
            'turbidity' => EngineValueFactory::numberRange((float) ($options['turbidity'] ?? 2.0), 0.0, 20.0, 0.1),
            'airDensity' => EngineValueFactory::numberRange((float) ($options['airDensity'] ?? 1.0), 0.0, 5.0, 0.05),
            'airColor' => isset($options['airColor']) && is_array($options['airColor'])
                ? EngineValueFactory::normalizeColor($options['airColor'])
                : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            'skyBrightness' => EngineValueFactory::numberRange((float) ($options['skyBrightness'] ?? 1.0), 0.0, 4.0, 0.05),
            'nightColor' => isset($options['nightColor']) && is_array($options['nightColor'])
                ? EngineValueFactory::normalizeColor($options['nightColor'])
                : EngineValueFactory::color(0.01, 0.016, 0.036, 1.0),
            'altitude' => EngineValueFactory::numberRange((float) ($options['altitude'] ?? 200.0), 0.0, 50000.0, 100.0),
            'panorama' => (string) ($options['panorama'] ?? ''),
            'panoramaRotation' => EngineValueFactory::numberRange((float) ($options['panoramaRotation'] ?? 0.0), 0.0, 360.0, 1.0),
            'panoramaExposure' => EngineValueFactory::numberRange((float) ($options['panoramaExposure'] ?? 1.0), 0.0, 8.0, 0.05),
        ];

        $shader = [
            ...EngineValueFactory::base('SkyboxShader', 'SkyboxShader'),
            'vertexUri' => 'assets/shaders/vertex/skybox.vert',
            'fragUri' => 'assets/shaders/frag/skybox.frag',
            'material' => $material,
        ];

        if (isset($options['sky']) && is_array($options['sky'])) {
            $shader['sky'] = $options['sky'];
        }

        return $shader;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function spriteShader(array $options = []): array
    {
        $material = [
            ...EngineValueFactory::base('UnlitMaterial', (string) ($options['name'] ?? 'SpriteMaterial')),
            'color' => isset($options['color']) && is_array($options['color'])
                ? EngineValueFactory::normalizeColor($options['color'])
                : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            'uvScale' => [1.0, 1.0],
            'uvOffset' => [0.0, 0.0],
        ];
        if (isset($options['mainTex']) && is_string($options['mainTex']) && $options['mainTex'] !== '') {
            $material['mainTex'] = EngineValueFactory::texture($options['mainTex']);
        }

        return [
            ...EngineValueFactory::base('SpriteShader', 'SpriteShader'),
            'material' => $material,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function particleShader(array $options = []): array
    {
        return [
            ...EngineValueFactory::base('ParticleShader', 'ParticleShader'),
            'material' => [
                ...EngineValueFactory::base('ColorMaterial', (string) ($options['name'] ?? 'ParticleMaterial')),
                'color' => isset($options['color']) && is_array($options['color'])
                    ? EngineValueFactory::normalizeColor($options['color'])
                    : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
            ],
        ];
    }
}
