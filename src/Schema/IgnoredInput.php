<?php

namespace Omega\Mcp\Schema;

/** Finds the input a factory took no notice of: a misspelt or unknown property must not pass in silence. */
final class IgnoredInput
{
    /**
     * @param array<string, mixed>                          $input
     * @param callable(array<string, mixed>): array<mixed>  $build
     * @return list<string> names whose presence changes nothing in what is built
     */
    public static function of(array $input, callable $build): array
    {
        $whole = self::withoutIds($build($input));
        $ignored = [];
        foreach (array_keys($input) as $name) {
            if (array_key_exists($name, $whole)) {
                continue;
            }
            $rest = $input;
            unset($rest[$name]);
            if (self::withoutIds($build($rest)) === $whole) {
                $ignored[] = (string) $name;
            }
        }

        return $ignored;
    }

    /**
     * @param array<mixed> $value
     * @return array<mixed>
     */
    private static function withoutIds(array $value): array
    {
        unset($value['uuid']);
        foreach ($value as $key => $child) {
            if (is_array($child)) {
                $value[$key] = self::withoutIds($child);
            }
        }

        return $value;
    }
}
