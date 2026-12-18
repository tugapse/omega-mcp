<?php

namespace App\Domain\Behaviour;

use App\Schema\EngineValueFactory;

/** Builds Omega Engine Shader + Material JSON structures. */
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

        $material = [
            ...EngineValueFactory::base('LitMaterial', (string) ($options['name'] ?? 'LitMaterial')),
            'color' => $color,
            'uvScale' => $uvScale,
            'uvOffset' => $uvOffset,
            'specularStrength' => (float) ($options['specularStrength'] ?? 0.5),
            'roughness' => (float) ($options['roughness'] ?? 0.5),
            'normalMapStrength' => (float) ($options['normalMapStrength'] ?? 0.1),
        ];

        $shader = [
            ...EngineValueFactory::base('LitShader', 'LitShader'),
            'vertexUri' => 'assets/shaders/vertex/default.vert',
            'fragUri' => 'assets/shaders/frag/default-lit.frag',
            'material' => $material,
        ];

        foreach (['mainTex', 'normalTex', 'specularTex', 'roughnessTex', 'aoTex', 'emissiveTex'] as $slot) {
            if (isset($options[$slot]) && is_string($options[$slot]) && $options[$slot] !== '') {
                $tex = EngineValueFactory::texture($options[$slot]);
                $shader[$slot] = $tex;
                if ($slot === 'mainTex' || $slot === 'normalTex') {
                    $shader['material'][$slot] = $tex;
                }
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

        $material = [
            ...EngineValueFactory::base('UnlitMaterial', (string) ($options['name'] ?? 'UnlitMaterial')),
            'color' => $color,
            'uvScale' => [1.0, 1.0],
            'uvOffset' => [0.0, 0.0],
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
                : EngineValueFactory::color(0.25, 0.52, 0.85, 1.0),
            'horizonColor' => isset($options['horizonColor']) && is_array($options['horizonColor'])
                ? EngineValueFactory::normalizeColor($options['horizonColor'])
                : EngineValueFactory::color(0.75, 0.85, 0.95, 1.0),
            'groundColor' => isset($options['groundColor']) && is_array($options['groundColor'])
                ? EngineValueFactory::normalizeColor($options['groundColor'])
                : EngineValueFactory::color(0.2, 0.18, 0.16, 1.0),
            'exponent' => (float) ($options['exponent'] ?? 0.6),
        ];

        return [
            ...EngineValueFactory::base('SkyboxShader', 'SkyboxShader'),
            'vertexUri' => 'assets/shaders/vertex/skybox.vert',
            'fragUri' => 'assets/shaders/frag/skybox.frag',
            'material' => $material,
        ];
    }
}
