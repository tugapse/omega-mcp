<?php

namespace Omega\Mcp\Domain\Graph;

/**
 * Pure inspector for Omega Editor node graph documents (.vscript, .shadergraph, .shadernode).
 */
final class GraphDocumentInspector
{
    /** @return array<string, mixed> */
    public static function inspectVisualScript(string $json): array
    {
        $doc = self::decode($json, 'omega.vscript');
        $data = is_array($doc['data'] ?? null) ? $doc['data'] : [];
        $nodes = is_array($data['nodes'] ?? null) ? $data['nodes'] : [];
        $links = is_array($data['links'] ?? null) ? $data['links'] : [];
        $variables = is_array($data['variables'] ?? null) ? $data['variables'] : [];
        $groups = is_array($data['groups'] ?? null) ? $data['groups'] : [];

        $nodeKinds = [];
        $events = [];
        foreach ($nodes as $n) {
            if (!is_array($n)) {
                continue;
            }
            $kind = (string) ($n['kind'] ?? $n['type'] ?? 'unknown');
            $nodeKinds[$kind] = ($nodeKinds[$kind] ?? 0) + 1;
            if (str_starts_with($kind, 'event.') || str_starts_with($kind, 'Event')) {
                $events[] = $kind;
            }
        }
        ksort($nodeKinds);

        return [
            'format' => $doc['format'],
            'version' => $doc['version'] ?? 1,
            'className' => $data['className'] ?? $data['name'] ?? null,
            'counts' => [
                'nodes' => count($nodes),
                'links' => count($links),
                'variables' => count($variables),
                'groups' => count($groups),
            ],
            'events' => array_values(array_unique($events)),
            'variables' => array_values(array_map(static fn (array $v) => [
                'name' => $v['name'] ?? '',
                'type' => $v['type'] ?? 'any',
                'exposed' => (bool) ($v['exposed'] ?? $v['public'] ?? false),
                'default' => $v['default'] ?? $v['value'] ?? null,
            ], array_filter($variables, 'is_array'))),
            'nodeKinds' => $nodeKinds,
        ];
    }

    /** @return array<string, mixed> */
    public static function inspectShaderGraph(string $json): array
    {
        $decoded = self::decodeAny($json, ['omega.shadergraph', 'omega.shadernode']);
        $format = (string) $decoded['format'];
        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];

        if ($format === 'omega.shadernode') {
            return [
                'format' => $format,
                'version' => $decoded['version'] ?? 1,
                'name' => $data['name'] ?? null,
                'category' => $data['category'] ?? null,
                'inputs' => $data['inputs'] ?? [],
                'outputs' => $data['outputs'] ?? [],
                'hasGlsl' => isset($data['code']) || isset($data['glsl']),
            ];
        }

        $nodes = is_array($data['nodes'] ?? null) ? $data['nodes'] : [];
        $links = is_array($data['links'] ?? null) ? $data['links'] : [];
        $groups = is_array($data['groups'] ?? null) ? $data['groups'] : [];

        $properties = [];
        $hasVertexOutput = false;
        $hasCubemap = false;
        $nodeKinds = [];

        foreach ($nodes as $n) {
            if (!is_array($n)) {
                continue;
            }
            $kind = (string) ($n['kind'] ?? $n['type'] ?? 'unknown');
            $nodeKinds[$kind] = ($nodeKinds[$kind] ?? 0) + 1;
            if (str_contains(strtolower($kind), 'vertex')) {
                $hasVertexOutput = true;
            }
            if (str_contains(strtolower($kind), 'cubemap')) {
                $hasCubemap = true;
            }
            if (str_starts_with(strtolower($kind), 'prop') || str_contains(strtolower($kind), 'property')) {
                $properties[] = [
                    'id' => $n['id'] ?? null,
                    'kind' => $kind,
                    'name' => $n['params']['name'] ?? $n['name'] ?? null,
                    'control' => $n['params']['control'] ?? null,
                    'hdr' => ($n['params']['mode'] ?? null) === 'hdr' || ($n['params']['control']['kind'] ?? null) === 'hdr',
                ];
            }
        }
        ksort($nodeKinds);

        return [
            'format' => $format,
            'version' => $decoded['version'] ?? 1,
            'lighting' => $data['lighting'] ?? $data['mode'] ?? null,
            'hasVertexStage' => $hasVertexOutput,
            'usesCubemap' => $hasCubemap,
            'counts' => [
                'nodes' => count($nodes),
                'links' => count($links),
                'groups' => count($groups),
                'properties' => count($properties),
            ],
            'properties' => $properties,
            'nodeKinds' => $nodeKinds,
        ];
    }

    /** @return array<string, mixed> */
    private static function decode(string $json, string $expectedFormat): array
    {
        return self::decodeAny($json, [$expectedFormat]);
    }

    /**
     * @param list<string> $expectedFormats
     * @return array<string, mixed>
     */
    private static function decodeAny(string $json, array $expectedFormats): array
    {
        try {
            $decoded = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid graph JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded) || !in_array($decoded['format'] ?? null, $expectedFormats, true)) {
            throw new \InvalidArgumentException('Unexpected graph format; expected: '.implode(' or ', $expectedFormats).'.');
        }

        return $decoded;
    }
}
