<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Audio\SoundSettingsDocument;
use Omega\Mcp\Domain\Build\AssetClosureCalculator;
use Omega\Mcp\Domain\Build\BuildSettingsDocument;
use Omega\Mcp\Domain\Prop\PropBinHeaderReader;
use Omega\Mcp\Domain\Prop\PropRecipeDocument;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Terrain\ReliefRecipeDocument;
use Omega\Mcp\Domain\Terrain\TerrainHelper;
use PHPUnit\Framework\TestCase;

final class TerrainPropsAudioBuildTest extends TestCase
{
    public function testTerrainHelperPreservesBase64ChunksAndEditsMetadata(): void
    {
        $scene = SceneDocument::createDefault('World');
        $terrainEntity = EntityFactory::create('SceneEntity', 'MainTerrain');
        $terrainEntity['behaviours'][] = [
            'type' => 'TerrainBehaviour',
            'name' => 'TerrainBehaviour',
            'className' => 'TerrainBehaviour',
            'uuid' => '11111111-1111-4111-8111-111111111111',
            'active' => true,
            'lodBias' => 1.0,
            'settings' => ['resolution' => 128, 'size' => 128, 'heightRange' => [-64, 192], 'splatResolution' => 128],
            'material' => ['className' => 'TerrainMaterial', 'layers' => [], 'triplanar' => true],
            'chunks' => [
                ['cx' => 0, 'cz' => 0, 'heights' => 'BASE64_HEIGHTS_KEEP_ME', 'splat' => ['SPLAT0', 'SPLAT1']],
            ],
        ];
        $scene->addEntity($terrainEntity);

        TerrainHelper::updateSettings($scene, 'MainTerrain', ['lodBias' => 1.5], ['triplanar' => false]);
        TerrainHelper::setBiomes($scene, 'MainTerrain', [
            'scale' => 400,
            'height' => 20,
            'offset' => 0,
            'blend' => 0.2,
            'spread' => 30,
            'biomes' => [['name' => 'Forest', 'upTo' => 1.0, 'trees' => 0.8, 'grass' => 0.9]],
        ], [['cx' => 0, 'cz' => 0, 'biome' => 0]]);
        TerrainHelper::setProps($scene, 'MainTerrain', 'TerrainVegetationBehaviour', [
            ['asset' => 'builtin:pine', 'weight' => 1.0, 'layers' => [0], 'size' => [0.8, 1.3], 'enabled' => true],
        ], ['density' => 0.7]);
        TerrainHelper::setCaves($scene, 'MainTerrain', [
            ['nodes' => [['x' => 0, 'y' => -3, 'z' => 0, 'r' => 2.5, 'kind' => 'entrance']], 'edges' => []],
        ]);

        // Summary must NOT leak Base64 heights
        $summary = TerrainHelper::inspect($scene, 'MainTerrain');
        self::assertSame(1.5, $summary['lodBias']);
        self::assertFalse($summary['material']['triplanar']);
        self::assertSame(0, $summary['chunks'][0]['biome']);
        self::assertArrayNotHasKey('heights', $summary['chunks'][0]);
        self::assertArrayHasKey('TerrainVegetationBehaviour', $summary['companions']);

        // Raw scene JSON MUST still contain the exact Base64 buffer intact
        self::assertStringContainsString('BASE64_HEIGHTS_KEEP_ME', $scene->toJson());
    }

    public function testReliefAndPropRecipesAndPropBinHeaderReader(): void
    {
        $relief = ReliefRecipeDocument::create();
        self::assertSame('omega.relief', $relief->raw()['format']);
        self::assertCount(1, $relief->raw()['data']['layers']);

        $prop = PropRecipeDocument::create('tree', null, ['seed' => 42, 'variants' => 4]);
        self::assertSame('omega.prop', $prop->raw()['format']);
        self::assertSame('tree', $prop->raw()['data']['category']);
        self::assertSame(4, $prop->raw()['data']['variants']);

        // Build a synthetic OPRP v1 binary and read its header
        $headerJson = json_encode(['category' => 'rock', 'variants' => 2, 'levels' => 3, 'vertexFloats' => 12]);
        $padded = str_pad($headerJson, (int) (ceil(strlen($headerJson) / 4) * 4), ' ');
        $binary = 'OPRP'.pack('VV', 1, strlen($padded)).$padded.str_repeat("\0", 64);

        $parsed = PropBinHeaderReader::read($binary);
        self::assertSame('OPRP', $parsed['format']);
        self::assertSame(1, $parsed['version']);
        self::assertSame('rock', $parsed['header']['category']);
        self::assertSame(2, $parsed['header']['variants']);
    }

    public function testSoundSettingsClampingAndBuildClosure(): void
    {
        $sound = SoundSettingsDocument::defaults();
        $sound->update([
            'master' => 2.5, // clamped to 1.0
            'sfx' => 1.8,
            'maxVoices' => 200, // clamped to 128
            'presets' => [
                ['name' => 'Cave', 'filters' => [['className' => 'ReverbFilter', 'duration' => 3.5]]],
            ],
        ]);
        $raw = $sound->raw();
        self::assertSame(1.0, $raw['master']);
        self::assertSame(1.8, $raw['sfx']);
        self::assertSame(128, $raw['maxVoices']);
        self::assertArrayNotHasKey('uuid', $raw['presets'][0]['filters'][0]);

        $build = BuildSettingsDocument::defaults();
        $build->update(['background' => '#101018']);
        self::assertSame('#101018', $build->raw()['background']);

        $sceneId = '11111111-1111-4111-8111-111111111111';
        $texId = '22222222-2222-4222-8222-222222222222';
        $missingId = '33333333-3333-4333-8333-333333333333';
        $assets = [
            ['id' => $sceneId, 'virtualPath' => 'Scenes/Main.scene', 'assetType' => 'scene', 'sizeBytes' => 100],
            ['id' => $texId, 'virtualPath' => 'Textures/grass.png', 'assetType' => 'image', 'sizeBytes' => 500],
            ['id' => '44444444-4444-4444-8444-444444444444', 'virtualPath' => 'Props/Rock.prop', 'assetType' => 'prop', 'sizeBytes' => 50],
        ];
        $closure = AssetClosureCalculator::computeClosure($assets, $build->raw(), static fn (string $id) => "asset://$texId asset://$missingId");

        self::assertSame(2, $closure['includedAssetCount']);
        self::assertSame(600, $closure['estimatedSizeBytes']);
        self::assertSame([$missingId], $closure['missingReferences']);
    }
}
