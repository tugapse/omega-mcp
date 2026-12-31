<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Prop\PropBinHeaderReader;
use Omega\Mcp\Domain\Prop\PropRecipeDocument;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Omega .prop recipes and .prop.bin (OPRP v1) header inspection. */
final class PropTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /**
     * @param array<string, mixed> $overrides Optional fields: recipe, seed, variants, material, collision, lod, shadows
     * @return array<string, mixed>
     */
    #[EditTool(name: 'prop_recipe_create', description: 'Create a .prop recipe document (omega.prop v1) under Props/ for generator: "rock", "grass", "tree", or "model".')]
    public function createPropRecipe(
        string $projectId,
        string $name,
        string $generator,
        ?string $category = null,
        array $overrides = [],
        ?string $virtualPath = null,
    ): array {
        $path = $virtualPath !== null && trim($virtualPath) !== ''
            ? ltrim($virtualPath, '/')
            : 'Props/'.trim($name).'.prop';
        if (!str_ends_with($path, '.prop')) {
            $path .= '.prop';
        }

        $doc = PropRecipeDocument::create($generator, $category, $overrides);
        $asset = $this->backend->uploadAsset($projectId, $path, $doc->toJson(), 'prop', 'fail');

        return [
            'asset' => $asset,
            'document' => $doc->raw(),
            'note' => 'Recipe created. Open and save in Omega Editor Terrain Detail Editor to bake the companion .prop.bin.',
        ];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'prop_recipe_get', description: 'Read a .prop recipe document and report whether its baked .prop.bin companion exists and is up to date.')]
    public function getPropRecipe(string $projectId, string $propAssetId): array
    {
        $index = $this->backend->listAssets($projectId);
        $propAsset = null;
        foreach ($index['assets'] as $a) {
            if (($a['id'] ?? null) === $propAssetId) {
                $propAsset = $a;
                break;
            }
        }
        $bakedAsset = null;
        if ($propAsset !== null) {
            $expectedBinPath = ($propAsset['virtualPath'] ?? '').'.bin';
            foreach ($index['assets'] as $a) {
                if (($a['virtualPath'] ?? null) === $expectedBinPath) {
                    $bakedAsset = $a;
                    break;
                }
            }
        }

        $doc = PropRecipeDocument::fromJson($this->backend->readAssetText($projectId, $propAssetId));
        $bakedStale = $bakedAsset === null
            || ($propAsset !== null && strcmp((string) ($propAsset['updatedAt'] ?? ''), (string) ($bakedAsset['updatedAt'] ?? '')) > 0);

        return [
            'propAssetId' => $propAssetId,
            'document' => $doc->raw(),
            'baked' => [
                'exists' => $bakedAsset !== null,
                'assetId' => $bakedAsset['id'] ?? null,
                'virtualPath' => $bakedAsset['virtualPath'] ?? null,
                'stale' => $bakedStale,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $patch Fields to update: recipe, category, seed, variants, material, collision, lod, shadows
     * @return array<string, mixed>
     */
    #[EditTool(name: 'prop_recipe_update', description: 'Update an existing .prop recipe document.')]
    public function updatePropRecipe(
        string $projectId,
        string $propAssetId,
        array $patch,
        ?string $expectedSha256 = null,
    ): array {
        $doc = PropRecipeDocument::fromJson($this->backend->readAssetText($projectId, $propAssetId));
        $doc->update($patch);
        $saved = $this->backend->writeAssetText($projectId, $propAssetId, $doc->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'document' => $doc->raw(),
            'note' => 'Recipe updated. Re-bake .prop.bin in Omega Editor to apply visual changes.',
        ];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'prop_bin_inspect', description: 'Inspect the binary OPRP v1 header of a baked .prop.bin file (footprint, collision, wind, LODs, vertex/index counts, embedded textures).')]
    public function inspectPropBin(string $projectId, string $propBinAssetId): array
    {
        $binary = $this->backend->readAssetBinary($projectId, $propBinAssetId);

        return [
            'propBinAssetId' => $propBinAssetId,
            ...PropBinHeaderReader::read($binary),
        ];
    }
}
