<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Creates valid Omega Engine SceneEntity / Camera / Light JSON structures.
 */
final class EntityFactory
{
    /** @var list<string> */
    public const SUPPORTED_CLASSES = [
        'SceneEntity',
        'Camera',
        'Light',
        'DirectionalLight',
        'PointLight',
        'SpotLight',
    ];

    /**
     * @param list<float>          $position
     * @param list<float>          $rotation
     * @param list<float>          $scale
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public static function create(
        string $className,
        string $name,
        array $position = [0.0, 0.0, 0.0],
        array $rotation = [0.0, 0.0, 0.0],
        array $scale = [1.0, 1.0, 1.0],
        ?string $parentTransformUuid = null,
        array $properties = [],
    ): array {
        if (!in_array($className, self::SUPPORTED_CLASSES, true)) {
            throw new \InvalidArgumentException(sprintf(
                "Unknown entity className '%s'. Supported: %s.",
                $className,
                implode(', ', self::SUPPORTED_CLASSES),
            ));
        }

        $entityType = match ($className) {
            'Light' => 0,
            'DirectionalLight' => 1,
            'PointLight' => 2,
            'SpotLight' => 3,
            'Camera' => 4,
            default => -1,
        };

        $entity = [
            ...EngineValueFactory::base($className, $name),
            'active' => (bool) ($properties['active'] ?? true),
            'show' => (bool) ($properties['show'] ?? true),
            'tag' => (string) ($properties['tag'] ?? ($className === 'Camera' ? 'Camera' : 'Entity')),
            'updateInEditor' => (bool) ($properties['updateInEditor'] ?? false),
            'transient' => false,
            'entityType' => $entityType,
            'transform' => EngineValueFactory::transform($position, $rotation, $scale, $parentTransformUuid),
            'behaviours' => [],
            'prefabUri' => '',
            'prefabHash' => '',
        ];

        return match ($className) {
            'Camera' => [
                ...$entity,
                'cameraType' => (int) ($properties['cameraType'] ?? 0),
                'orthoSize' => (float) ($properties['orthoSize'] ?? 10.0),
                'fieldOfView' => (float) ($properties['fieldOfView'] ?? 45.0),
                'nearPlane' => (float) ($properties['nearPlane'] ?? 0.01),
                'farPlane' => (float) ($properties['farPlane'] ?? 2000.0),
                'aspectRatio' => (float) ($properties['aspectRatio'] ?? 1.0),
                'targetTexture' => (string) ($properties['targetTexture'] ?? ''),
                'targetWidth' => (int) ($properties['targetWidth'] ?? 512),
                'targetHeight' => (int) ($properties['targetHeight'] ?? 512),
                'isMain' => (bool) ($properties['isMain'] ?? false),
                'drawSkybox' => (bool) ($properties['drawSkybox'] ?? true),
                'postProcessing' => (bool) ($properties['postProcessing'] ?? true),
                'background' => isset($properties['background']) && is_array($properties['background'])
                    ? [
                        (float) ($properties['background'][0] ?? 0.0),
                        (float) ($properties['background'][1] ?? 0.0),
                        (float) ($properties['background'][2] ?? 0.0),
                        (float) ($properties['background'][3] ?? 1.0),
                    ]
                    : null,
            ],
            'Light' => self::lightFields($entity, $properties, [0.2, 0.2, 0.2, 1.0], false),
            'DirectionalLight' => [
                ...self::lightFields($entity, $properties, [1.0, 0.98, 0.95, 0.7], true),
                'invertLightDirection' => (bool) ($properties['invertLightDirection'] ?? false),
            ],
            'PointLight' => [
                ...self::lightFields($entity, $properties, [1.0, 0.85, 0.57, 1.0], false),
                'range' => (float) ($properties['range'] ?? 25.0),
                'attenuation' => self::attenuation($properties['attenuation'] ?? []),
            ],
            'SpotLight' => [
                ...self::lightFields($entity, $properties, [1.0, 0.96, 0.89, 1.0], false),
                'range' => (float) ($properties['range'] ?? 25.0),
                'attenuation' => self::attenuation($properties['attenuation'] ?? []),
                'coneAngles' => [
                    ...EngineValueFactory::base('LightConeAngles'),
                    'inner' => (float) ($properties['innerAngle'] ?? $properties['coneAngles']['inner'] ?? 20.0),
                    'outer' => (float) ($properties['outerAngle'] ?? $properties['coneAngles']['outer'] ?? 30.0),
                ],
            ],
            default => $entity,
        };
    }

    /**
     * @param array<string, mixed> $entity
     * @param array<string, mixed> $properties
     * @param list<float>          $defaultColor
     * @return array<string, mixed>
     */
    private static function lightFields(array $entity, array $properties, array $defaultColor, bool $defaultShadows): array
    {
        $color = isset($properties['color']) && is_array($properties['color'])
            ? EngineValueFactory::normalizeColor($properties['color'])
            : EngineValueFactory::color(...$defaultColor);

        return [
            ...$entity,
            'color' => $color,
            'castShadows' => (bool) ($properties['castShadows'] ?? $defaultShadows),
            'shadowDepthBias' => (float) ($properties['shadowDepthBias'] ?? 0.5),
            'shadowNormalBias' => (float) ($properties['shadowNormalBias'] ?? 1.0),
            'shadowStrength' => (float) ($properties['shadowStrength'] ?? 0.75),
        ];
    }

    /**
     * @param mixed $input
     * @return array<string, mixed>
     */
    private static function attenuation(mixed $input): array
    {
        $a = is_array($input) ? $input : [];

        return [
            ...EngineValueFactory::base('LightAttenuation'),
            'constant' => (float) ($a['constant'] ?? 0.2),
            'linear' => (float) ($a['linear'] ?? 0.01),
            'quadratic' => (float) ($a['quadratic'] ?? 0.001),
        ];
    }
}
