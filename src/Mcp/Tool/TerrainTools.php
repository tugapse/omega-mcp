<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Terrain\ReliefRecipeDocument;
use Omega\Mcp\Domain\Terrain\TerrainHelper;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Omega terrains, biomes, caves, terrain props, and .relief recipe documents. */
final class TerrainTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'terrain_inspect', description: 'Inspect TerrainBehaviour and companion scatter/erosion behaviours on a terrain entity in a scene (chunk list without Base64 buffers).')]
    public function inspectTerrain(string $projectId, string $sceneAssetId, string $terrainEntity): array
    {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));

        return TerrainHelper::inspect($scene, $terrainEntity);
    }

    /**
     * @param array<string, mixed>      $settings         TerrainBehaviour fields: lodBias, castShadows, colliders, friction, caveSpacing
     * @param array<string, mixed>|null $materialSettings TerrainMaterial fields: heightBlend, macroVariation, triplanar, textureSize
     * @return array<string, mixed>
     */
    #[EditTool(name: 'terrain_update_settings', description: 'Update TerrainBehaviour and TerrainMaterial settings while preserving all Base64 chunk buffers.')]
    public function updateTerrainSettings(
        string $projectId,
        string $sceneAssetId,
        string $terrainEntity,
        array $settings = [],
        ?array $materialSettings = null,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        TerrainHelper::updateSettings($scene, $terrainEntity, $settings, $materialSettings);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'terrain' => TerrainHelper::inspect($scene, $terrainEntity)];
    }

    /**
     * @param list<array<string, mixed>> $layers Up to 8 TerrainLayer definitions
     * @return array<string, mixed>
     */
    #[EditTool(name: 'terrain_layers_set', description: 'Set terrain material layers (up to 8 TerrainLayer entries with albedoUri, normalUri, tiling, height/slope rules).')]
    public function setTerrainLayers(
        string $projectId,
        string $sceneAssetId,
        string $terrainEntity,
        array $layers,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        TerrainHelper::setLayers($scene, $terrainEntity, $layers);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'layerCount' => count($layers)];
    }

    /**
     * @param array<string, mixed>|null                        $biomeOptions   BiomeOptions {scale, height, offset, blend, spread, biomes[]}
     * @param list<array{cx: int, cz: int, biome: int|null}>   $chunkOverrides Optional per-chunk biome index overrides (0..3 or null to clear)
     * @return array<string, mixed>
     */
    #[EditTool(name: 'terrain_biomes_set', description: 'Configure terrain BiomeOptions (up to 4 biomes) and/or per-chunk biome overrides.')]
    public function setTerrainBiomes(
        string $projectId,
        string $sceneAssetId,
        string $terrainEntity,
        ?array $biomeOptions = null,
        array $chunkOverrides = [],
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        TerrainHelper::setBiomes($scene, $terrainEntity, $biomeOptions, $chunkOverrides);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'terrain' => TerrainHelper::inspect($scene, $terrainEntity)];
    }

    /**
     * @param list<array<string, mixed>>|null $entries Up to 8 TerrainPropEntry items referencing asset://<prop-bin-id> or builtin:*
     * @param array<string, mixed>            $options Scatter behaviour options (density, seed, autoFill, wind, etc.)
     * @return array<string, mixed>
     */
    #[EditTool(name: 'terrain_props_set', description: 'Configure TerrainVegetationBehaviour, TerrainGrassBehaviour, TerrainPebblesBehaviour, or TerrainOutcropsBehaviour entries and options on a terrain entity.')]
    public function setTerrainProps(
        string $projectId,
        string $sceneAssetId,
        string $terrainEntity,
        string $behaviourClass,
        ?array $entries = null,
        array $options = [],
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        TerrainHelper::setProps($scene, $terrainEntity, $behaviourClass, $entries, $options);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'behaviourClass' => $behaviourClass];
    }

    /**
     * @param list<array<string, mixed>> $caves TerrainCave graph definitions ({nodes, edges, rough?, seed?})
     * @return array<string, mixed>
     */
    #[EditTool(name: 'terrain_caves_edit', description: 'Set TerrainBehaviour.caves graph list (meshes are regenerated by the engine on scene load).')]
    public function editTerrainCaves(
        string $projectId,
        string $sceneAssetId,
        string $terrainEntity,
        array $caves,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        TerrainHelper::setCaves($scene, $terrainEntity, $caves);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'caveCount' => count($caves)];
    }

    /**
     * @param list<array<string, mixed>> $layers
     * @return array<string, mixed>
     */
    #[EditTool(name: 'relief_recipe_create', description: 'Create a .relief recipe file (omega.relief v1) under Terrain/.')]
    public function createReliefRecipe(
        string $projectId,
        string $name,
        array $layers = [],
        ?string $virtualPath = null,
    ): array {
        $path = $virtualPath !== null && trim($virtualPath) !== ''
            ? ltrim($virtualPath, '/')
            : 'Terrain/'.trim($name).'.relief';
        if (!str_ends_with($path, '.relief')) {
            $path .= '.relief';
        }

        $doc = ReliefRecipeDocument::create($layers);
        $asset = $this->backend->uploadAsset($projectId, $path, $doc->toJson(), 'relief', 'fail');

        return ['asset' => $asset, 'document' => $doc->raw()];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'relief_recipe_get', description: 'Read a .relief recipe document and check whether a .relief.bin sidecar exists.')]
    public function getReliefRecipe(string $projectId, string $reliefAssetId): array
    {
        $doc = ReliefRecipeDocument::fromJson($this->backend->readAssetText($projectId, $reliefAssetId));

        return [
            'reliefAssetId' => $reliefAssetId,
            'hasSidecarBlobs' => isset($doc->raw()['blobs']),
            'document' => $doc->raw(),
        ];
    }

    /**
     * @param list<array<string, mixed>> $layers
     * @return array<string, mixed>
     */
    #[EditTool(name: 'relief_recipe_update', description: 'Update layers of an existing .relief recipe (preserving any existing blobs sidecar table).')]
    public function updateReliefRecipe(
        string $projectId,
        string $reliefAssetId,
        array $layers,
        ?string $expectedSha256 = null,
    ): array {
        $doc = ReliefRecipeDocument::fromJson($this->backend->readAssetText($projectId, $reliefAssetId));
        $doc->setLayers($layers);
        $saved = $this->backend->writeAssetText($projectId, $reliefAssetId, $doc->toJson(), $expectedSha256);

        return ['sha256' => $saved['sha256'] ?? null, 'document' => $doc->raw()];
    }
}
