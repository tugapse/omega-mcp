<?php

namespace Omega\Mcp\Domain\Behaviour;

/**
 * Factory for Omega Engine 2D behaviours (sprites, sprite animations, tilemaps, sprite shapes).
 */
final class TwoDBehaviourFactory
{
    /** @var list<string> */
    public const CLASSES = [
        'SpriteRendererBehaviour',
        'SpriteAnimatorBehaviour',
        'TilemapBehaviour',
        'SpriteShapeBehaviour',
    ];

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>|null
     */
    public static function create(string $className, array $base, array $properties): ?array
    {
        if (!in_array($className, self::CLASSES, true)) {
            return null;
        }

        $defaults = match ($className) {
            'SpriteRendererBehaviour' => [
                'shader' => MaterialFactory::spriteShader(is_array($properties['material'] ?? null) ? $properties['material'] : $properties),
                'imageUri' => (string) ($properties['imageUri'] ?? ''),
                'pixelsPerUnit' => (float) ($properties['pixelsPerUnit'] ?? 100.0),
                'sortingLayer' => (string) ($properties['sortingLayer'] ?? 'Default'),
                'sortingOrder' => (int) ($properties['sortingOrder'] ?? 0),
                'flipX' => (bool) ($properties['flipX'] ?? false),
                'flipY' => (bool) ($properties['flipY'] ?? false),
                'pivot' => is_array($properties['pivot'] ?? null)
                    ? [(float) ($properties['pivot'][0] ?? 0.5), (float) ($properties['pivot'][1] ?? 0.5)]
                    : [0.5, 0.5],
            ],
            'SpriteAnimatorBehaviour' => [
                'clips' => is_array($properties['clips'] ?? null) ? array_values($properties['clips']) : [],
                'defaultClip' => (string) ($properties['defaultClip'] ?? ''),
                'playOnStart' => (bool) ($properties['playOnStart'] ?? true),
                'speed' => (float) ($properties['speed'] ?? 1.0),
            ],
            'TilemapBehaviour' => [
                'tileSize' => (float) ($properties['tileSize'] ?? 1.0),
                'sortingLayer' => (string) ($properties['sortingLayer'] ?? 'Default'),
                'sortingOrder' => (int) ($properties['sortingOrder'] ?? 0),
                'colliders' => (bool) ($properties['colliders'] ?? true),
                'tilesetUri' => (string) ($properties['tilesetUri'] ?? ''),
            ],
            'SpriteShapeBehaviour' => [
                'points' => is_array($properties['points'] ?? null) ? array_values($properties['points']) : [],
                'closed' => (bool) ($properties['closed'] ?? true),
                'sortingLayer' => (string) ($properties['sortingLayer'] ?? 'Default'),
                'sortingOrder' => (int) ($properties['sortingOrder'] ?? 0),
                'colliders' => (bool) ($properties['colliders'] ?? true),
            ],
        };

        $extra = $properties;
        unset($extra['type'], $extra['className'], $extra['uuid'], $extra['name'], $extra['active'], $extra['material']);

        return [...$base, ...$extra, ...$defaults];
    }
}
