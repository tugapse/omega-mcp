<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;
use Omega\Mcp\Schema\ValueShape;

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

    public static function isBuiltIn(string $className): bool
    {
        return in_array($className, self::BUILTIN_BEHAVIOURS, true);
    }

    /**
     * Like create(), but a value of the wrong type is an error and not a zero.
     *
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public static function createChecked(string $className, array $properties): array
    {
        if (preg_match('/^[A-Za-z_$][\w$]*$/', $className) !== 1) {
            throw new \InvalidArgumentException("'$className' is not a class name.");
        }
        if (self::isBuiltIn($className)) {
            $defaults = self::create($className);
            foreach (array_intersect_key($properties, $defaults) as $name => $value) {
                if (is_scalar($defaults[$name])) {
                    $properties[$name] = ValueShape::fit($defaults[$name], $value, $name);
                }
            }
        }

        return self::create($className, $properties);
    }

    /**
     * Refuses a text the engine has no such choice for ("bodyType": "flying").
     *
     * @param array<string, mixed> $properties
     */
    public static function checkChoices(string $className, array $properties): void
    {
        foreach (array_filter($properties, is_string(...)) as $name => $value) {
            self::create($className, [$name => $value]);
        }
    }
}
