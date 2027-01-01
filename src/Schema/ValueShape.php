<?php

namespace Omega\Mcp\Schema;

/** Fits a value sent by a client to the shape the engine already keeps in that field, or says why it cannot. */
final class ValueShape
{
    /** @return array{0: float, 1: float, 2: float} */
    public static function vector3(mixed $value, string $field): array
    {
        if (is_array($value) && isset($value['x'], $value['y'], $value['z'])) {
            $value = [$value['x'], $value['y'], $value['z']];
        }
        if (!is_array($value) || !array_is_list($value) || count($value) !== 3 || !self::allNumbers($value)) {
            throw new \InvalidArgumentException("$field must be three numbers [x, y, z]; got ".self::describe($value).'.');
        }

        return [(float) $value[0], (float) $value[1], (float) $value[2]];
    }

    /** $value in the shape of $current: a Range, Color or Vector3 object keeps being one, a number stays a number. */
    public static function fit(mixed $current, mixed $value, string $field): mixed
    {
        if ($value === null || $current === null) {
            return $value;
        }
        if (is_array($current)) {
            return self::fitObject($current, $value, $field);
        }
        if (is_bool($current)) {
            return match ($value) {
                true, 1 => true,
                false, 0 => false,
                default => throw self::mismatch($field, 'true or false', $value),
            };
        }
        if (is_int($current) || is_float($current)) {
            return is_numeric($value) ? $value + 0 : throw self::mismatch($field, 'a number', $value);
        }

        return is_scalar($value) && !is_bool($value) ? (string) $value : throw self::mismatch($field, 'a text', $value);
    }

    /** @param array<mixed> $current */
    private static function fitObject(array $current, mixed $value, string $field): mixed
    {
        $class = $current['className'] ?? null;
        if ($class === 'Range' && !is_array($value)) {
            return [...$current, 'value' => self::fit(0.0, $value, $field)];
        }
        if (!is_array($value)) {
            throw self::mismatch($field, is_string($class) ? "a $class" : 'a list or an object', $value);
        }
        if ($class === 'Color' && array_is_list($value)) {
            if (!in_array(count($value), [3, 4], true) || !self::allNumbers($value)) {
                throw self::mismatch($field, 'a colour [r, g, b] or [r, g, b, a]', $value);
            }

            return [...$current, 'r' => (float) $value[0], 'g' => (float) $value[1], 'b' => (float) $value[2], 'a' => (float) ($value[3] ?? $current['a'] ?? 1.0)];
        }
        if ($class === 'Vector3' && array_is_list($value)) {
            [$x, $y, $z] = self::vector3($value, $field);

            return [...$current, 'x' => $x, 'y' => $y, 'z' => $z];
        }
        // A whole object replaces the old one; some fields of it change only those.
        if (!is_string($class) || isset($value['className']) || $value === []) {
            return $value;
        }
        if (array_is_list($value)) {
            throw self::mismatch($field, "a $class", $value);
        }
        foreach ($value as $key => $part) {
            $current[$key] = self::fit($current[$key] ?? null, $part, "$field.$key");
        }

        return $current;
    }

    /** @param array<mixed> $values */
    private static function allNumbers(array $values): bool
    {
        return array_filter($values, static fn (mixed $v) => !is_int($v) && !is_float($v)) === [];
    }

    private static function mismatch(string $field, string $expected, mixed $value): \InvalidArgumentException
    {
        return new \InvalidArgumentException("$field must be $expected; got ".self::describe($value).'.');
    }

    private static function describe(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: get_debug_type($value);

        return mb_strlen($json) > 80 ? mb_substr($json, 0, 77).'...' : $json;
    }
}
