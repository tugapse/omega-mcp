<?php

namespace Omega\Mcp\Schema;

/**
 * Reads and writes the JSON of engine documents without losing empty objects.
 *
 * PHP decodes both `{}` and `[]` to an empty array. The engine keeps maps in some of those
 * objects (`prefabIds` of an entity, for one) and what it puts in a list by name is lost on the
 * next save. So the places where `{}` was read are remembered, by class and field, and written
 * back as `{}`.
 */
final class EngineJson
{
    private const MARK = "\u{1}empty";
    /** Maps in every document, also in a new one. */
    private const ALWAYS_OBJECTS = '#/(prefabIds|meshMaps|textureMaps)$#';

    /** @var array<string, true> places ("class/field/field") that hold an object */
    private array $objectPlaces = [];

    /** @return array<mixed> */
    public function decode(string $json, string $what): array
    {
        try {
            $decoded = json_decode(self::markEmptyObjects($json), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException("Invalid $what JSON: ".$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException("$what JSON must be an object.");
        }

        return $this->unmark($decoded, '') ?? $decoded;
    }

    /**
     * Compact, as the editor saves scenes and prefabs; its settings files are indented.
     *
     * @param array<mixed> $data
     */
    public function encode(array $data, bool $pretty = false): string
    {
        return json_encode($this->withObjects($data), ($pretty ? JSON_PRETTY_PRINT : 0) | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * The same data, with an object in each empty place that held one.
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public function withObjects(array $data): array
    {
        return self::eachChild($data, '', $this->restore(...)) ?? $data;
    }

    /** Puts a marked field in every `{}` that is not inside a string. */
    private static function markEmptyObjects(string $json): string
    {
        $marked = preg_replace('/"(?:[^"\\\\]++|\\\\.)*+"(*SKIP)(*FAIL)|\{\s*+\}/s', '{"\u0001empty":true}', $json);

        return $marked ?? throw new \InvalidArgumentException('The JSON could not be read: '.preg_last_error_msg());
    }

    /**
     * @param array<mixed> $node
     * @return array<mixed>|null null when nothing in it changed
     */
    private function unmark(array $node, string $place): ?array
    {
        if (isset($node[self::MARK])) {
            $this->objectPlaces[$place] = true;

            return [];
        }

        return self::eachChild($node, $place, $this->unmark(...));
    }

    /** @param array<mixed> $node */
    private function restore(array $node, string $place): array|\stdClass|null
    {
        if ($node === []) {
            return isset($this->objectPlaces[$place]) || preg_match(self::ALWAYS_OBJECTS, $place) === 1 ? new \stdClass() : null;
        }

        return self::eachChild($node, $place, $this->restore(...));
    }

    /**
     * @param array<mixed>                                              $node
     * @param callable(array<mixed>, string): (array<mixed>|\stdClass|null) $visit
     * @return array<mixed>|null
     */
    private static function eachChild(array $node, string $place, callable $visit): ?array
    {
        if (is_string($node['className'] ?? null)) {
            $place = $node['className'];
        }
        $changed = null;
        foreach ($node as $key => $child) {
            if (!is_array($child)) {
                continue;
            }
            $new = $visit($child, $place.'/'.(is_int($key) ? '#' : $key));
            if ($new !== null) {
                $changed ??= $node;
                $changed[$key] = $new;
            }
        }

        return $changed;
    }
}
