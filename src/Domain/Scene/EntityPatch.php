<?php

namespace Omega\Mcp\Domain\Scene;

use Omega\Mcp\Schema\ValueShape;

/** Changes the fields of an entity of a scene or prefab; a field the entity does not have is an error. */
final class EntityPatch
{
    private const ALWAYS = ['name', 'active', 'show', 'tag', 'updateInEditor'];
    private const TRANSFORM = ['position', 'rotation', 'scale'];
    /** Kept by the engine and by other tools. */
    private const PROTECTED = ['uuid', 'type', 'className', 'transform', 'behaviours', 'prefabUri', 'prefabIds', 'prefabHash', 'prefabOverrides', 'entityType', 'transient'];

    /**
     * @param array<string, mixed> $entity
     * @param array<string, mixed> $updates
     * @return array<string, mixed>
     */
    public static function apply(array $entity, array $updates): array
    {
        $own = array_diff(array_keys($entity), self::PROTECTED, self::ALWAYS);
        $unknown = array_diff(array_keys($updates), self::ALWAYS, self::TRANSFORM, $own);
        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf(
                "Entity '%s' (%s) has no field to update named %s. Fields: %s. Fields of a behaviour are changed with behaviour_update, the parent with entity_reparent.",
                $entity['name'] ?? '',
                $entity['className'] ?? 'SceneEntity',
                implode(', ', array_map(strval(...), $unknown)),
                implode(', ', [...self::ALWAYS, ...self::TRANSFORM, ...$own]),
            ));
        }

        foreach ($updates as $field => $value) {
            if (in_array($field, self::TRANSFORM, true)) {
                if ($value !== null) {
                    $entity['transform'][$field] = ValueShape::vector3($value, $field);
                }
            } elseif ($field === 'background') {
                $entity[$field] = $value === null ? null : self::background($value);
            } elseif ($value !== null) {
                $entity[$field] = ValueShape::fit($entity[$field] ?? null, $value, $field);
            }
        }

        return $entity;
    }

    /** @return list<float> */
    private static function background(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || !in_array(count($value), [3, 4], true)) {
            throw new \InvalidArgumentException('background must be [r, g, b, a], or null for none.');
        }

        return [...array_map(floatval(...), $value), ...(count($value) === 3 ? [1.0] : [])];
    }
}
