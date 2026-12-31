<?php

namespace Omega\Mcp\Domain\Scene;

/** Picks entities out of the summary of a scene. */
final class SceneSearch
{
    /**
     * @param list<array<string, mixed>> $entities rows of SceneDocument::summary()
     * @param string|null                $parent    uuid or name; '' for the entities without a parent
     * @return list<array<string, mixed>>
     */
    public static function filter(array $entities, ?string $parent, ?string $search, ?string $behaviour): array
    {
        $parentUuid = $parent === null || $parent === '' ? null : self::uuidOf($entities, $parent);

        return array_values(array_filter($entities, static fn (array $e) => ($parent === null || $e['parentEntityUuid'] === $parentUuid)
            && (($search ?? '') === '' || mb_stripos($e['name'], $search) !== false)
            && (($behaviour ?? '') === '' || in_array($behaviour, $e['behaviours'], true))));
    }

    /** @param list<array<string, mixed>> $entities */
    private static function uuidOf(array $entities, string $identifier): string
    {
        $named = [];
        foreach ($entities as $entity) {
            if ($entity['uuid'] === $identifier) {
                return $identifier;
            }
            if ($entity['name'] === $identifier) {
                $named[] = $entity['uuid'];
            }
        }

        return match (count($named)) {
            1 => $named[0],
            0 => throw new \InvalidArgumentException("Entity '$identifier' not found in scene."),
            default => throw new \InvalidArgumentException(count($named)." entities are named '$identifier'; use a uuid: ".implode(', ', array_slice($named, 0, 8)).'.'),
        };
    }
}
