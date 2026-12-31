<?php

namespace Omega\Mcp\Schema;

use Symfony\Component\Uid\Uuid;

/**
 * Pure factory for Omega Engine JsonSerializable value objects.
 */
final class EngineValueFactory
{
    public static function uuid(): string
    {
        return Uuid::v4()->toRfc4122();
    }

    /** @return array<string, mixed> */
    public static function base(string $className, string $name = '', ?string $type = null): array
    {
        return [
            'type' => $type ?? $className,
            'name' => $name,
            'className' => $className,
            'uuid' => self::uuid(),
        ];
    }

    /**
     * Linear RGBA color (0..1).
     *
     * @return array<string, mixed>
     */
    public static function color(float $r = 1.0, float $g = 1.0, float $b = 1.0, float $a = 1.0): array
    {
        return [
            ...self::base('Color'),
            'r' => $r,
            'g' => $g,
            'b' => $b,
            'a' => $a,
        ];
    }

    /**
     * Accepts either [r, g, b, a?] array or already-formatted Color object.
     *
     * @param array<int|string, mixed> $input
     * @return array<string, mixed>
     */
    public static function normalizeColor(array $input): array
    {
        if (isset($input['r'], $input['g'], $input['b'])) {
            return self::color(
                (float) $input['r'],
                (float) $input['g'],
                (float) $input['b'],
                (float) ($input['a'] ?? 1.0),
            );
        }

        return self::color(
            (float) ($input[0] ?? 1.0),
            (float) ($input[1] ?? 1.0),
            (float) ($input[2] ?? 1.0),
            (float) ($input[3] ?? 1.0),
        );
    }

    /** @return array<string, mixed> */
    public static function vector3(float $x = 0.0, float $y = 0.0, float $z = 0.0): array
    {
        return [
            'type' => 'Vector3',
            'className' => 'Vector3',
            'x' => $x,
            'y' => $y,
            'z' => $z,
        ];
    }

    /** @return array<string, mixed> */
    public static function numberRange(float $value, float $min, float $max, float $step = 1.0): array
    {
        return [
            ...self::base('Range', '', 'Range'),
            'min' => $min,
            'max' => $max,
            'step' => $step,
            'value' => $value,
        ];
    }

    /** @return array<string, mixed> */
    public static function texture(
        string $url = 'builtin://white',
        int $minFilter = 9987, // LINEAR_MIPMAP_LINEAR
        int $magFilter = 9729, // LINEAR
        int $wrapS = 10497,    // REPEAT
        int $wrapT = 10497,    // REPEAT
    ): array {
        return [
            ...self::base('Texture'),
            'url' => $url,
            'minFilter' => $minFilter,
            'magFilter' => $magFilter,
            'wrapS' => $wrapS,
            'wrapT' => $wrapT,
        ];
    }

    /**
     * Local Transform (rotation in Euler degrees).
     * Note: parent is the PARENT TRANSFORM'S UUID (not the parent entity UUID).
     *
     * @param list<float> $position
     * @param list<float> $rotation
     * @param list<float> $scale
     * @return array<string, mixed>
     */
    public static function transform(
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?string $parentTransformUuid = null,
    ): array {
        $t = [
            ...self::base('Transform'),
            'position' => [(float) ($position[0] ?? 0.0), (float) ($position[1] ?? 0.0), (float) ($position[2] ?? 0.0)],
            'rotation' => [(float) ($rotation[0] ?? 0.0), (float) ($rotation[1] ?? 0.0), (float) ($rotation[2] ?? 0.0)],
            'scale' => [(float) ($scale[0] ?? 1.0), (float) ($scale[1] ?? 1.0), (float) ($scale[2] ?? 1.0)],
        ];
        if ($parentTransformUuid !== null && $parentTransformUuid !== '') {
            $t['parent'] = $parentTransformUuid;
        }

        return $t;
    }

    /** @return array<string, mixed> */
    public static function renderPipeline(): array
    {
        return [
            ...self::base('RenderPipeline'),
            'settings' => [
                ...self::base('RenderPipelineSettings'),
                'shadowsEnabled' => true,
                'shadowDistance' => self::numberRange(60.0, 5.0, 500.0, 1.0),
                'hdr' => true,
                'toneMapping' => 2, // ACES
                'exposure' => self::numberRange(1.0, 0.0, 8.0, 0.01),
                'saturation' => self::numberRange(1.0, 0.0, 2.0, 0.01),
                'contrast' => self::numberRange(1.0, 0.5, 2.0, 0.01),
                'retroEffect' => false,
                'renderScale' => self::numberRange(1.0, 0.25, 2.0, 0.05),
                'dynamicResolution' => false,
                'targetFrameRate' => self::numberRange(30.0, 15.0, 120.0, 1.0),
                'shadowMapSize' => 2048,
                'shadowFilter' => 4,
                'maxSpotShadows' => self::numberRange(4.0, 0.0, 10.0, 1.0),
                'maxPointShadows' => self::numberRange(2.0, 0.0, 2.0, 1.0),
                'cacheShadows' => true,
                'terrainDetailDistance' => self::numberRange(150.0, 20.0, 1000.0, 10.0),
                'reflections' => 2, // ReflectionQuality.Screen
                'clouds' => 1,      // CloudQuality.Volume
                'postEffects' => 3, // PostQuality.Full
                'antiAliasing' => 0, // AntiAliasing.None
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function sceneFog(): array
    {
        return [
            ...self::base('SceneFog', 'Scene Fog'),
            'enabled' => false,
            'fogType' => 0,
            'distance' => 0.01,
            'density' => 0.001,
            'heightFalloff' => 0.0,
            'baseHeight' => 0.0,
            'color' => self::color(0.5, 0.5, 0.5, 1.0),
            'colorFromSky' => true,
        ];
    }
}
