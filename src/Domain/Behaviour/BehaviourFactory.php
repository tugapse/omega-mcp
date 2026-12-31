<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Facade creating valid Omega Engine 10.x EntityBehaviour JSON structures
 * (delegating to domain-focused factories for core, rendering, UI, 2D, and terrain).
 */
final class BehaviourFactory
{
    /** @var list<string> */
    public const BUILTIN_BEHAVIOURS = [
        ...RenderBehaviourFactory::CLASSES,
        ...CoreBehaviourFactory::CLASSES,
        ...TerrainBehaviourFactory::CLASSES,
        ...UiBehaviourFactory::CLASSES,
        ...TwoDBehaviourFactory::CLASSES,
    ];

    /** @return array<string, list<string>> */
    public static function catalogByCategory(): array
    {
        return [
            'rendering' => RenderBehaviourFactory::CLASSES,
            'core' => CoreBehaviourFactory::CLASSES,
            'terrain' => TerrainBehaviourFactory::CLASSES,
            'ui' => UiBehaviourFactory::CLASSES,
            '2d' => TwoDBehaviourFactory::CLASSES,
        ];
    }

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

        $builtIn = RenderBehaviourFactory::create($className, $base, $properties)
            ?? CoreBehaviourFactory::create($className, $base, $properties)
            ?? TerrainBehaviourFactory::create($className, $base, $properties)
            ?? UiBehaviourFactory::create($className, $base, $properties)
            ?? TwoDBehaviourFactory::create($className, $base, $properties);

        if ($builtIn !== null) {
            return $builtIn;
        }

        // Custom user script behaviour (extends EntityBehaviour, registered in ObjectInstanciator)
        $extra = $properties;
        unset($extra['type'], $extra['className'], $extra['uuid'], $extra['name'], $extra['active']);

        return [...$base, ...$extra];
    }
}
