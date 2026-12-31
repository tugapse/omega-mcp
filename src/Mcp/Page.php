<?php

namespace Omega\Mcp\Mcp;

/** A part of a long list, with what a client needs to ask for the next one. */
final class Page
{
    /**
     * @param list<array<string, mixed>> $items
     * @param int|null                   $limit null for all
     * @return array{items: list<array<string, mixed>>, next: array<string, mixed>}
     */
    public static function of(array $items, ?int $limit, int $offset): array
    {
        if ($offset < 0 || ($limit !== null && $limit < 1)) {
            throw new \InvalidArgumentException('limit must be 1 or more and offset 0 or more.');
        }
        $page = array_slice($items, $offset, $limit);
        $end = $offset + count($page);

        return ['items' => $page, 'next' => $end < count($items) ? ['nextOffset' => $end] : []];
    }

    /**
     * Only the fields a client needs to choose an asset.
     *
     * @param list<array<string, mixed>> $assets
     * @return list<array<string, mixed>>
     */
    public static function compactAssets(array $assets): array
    {
        $fields = array_flip(['id', 'virtualPath', 'assetType', 'sizeBytes']);

        return array_map(static fn (array $asset) => array_intersect_key($asset, $fields), $assets);
    }
}
