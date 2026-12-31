<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Behaviour\MaterialFactory;
use Omega\Mcp\Domain\Build\AssetClosureCalculator;
use Omega\Mcp\Domain\Cubemap\CubemapDocument;
use Omega\Mcp\Domain\Graph\GraphDocumentInspector;
use Omega\Mcp\Domain\Project\ProjectSettingsDocument;
use Omega\Mcp\Domain\Prop\PropBinHeaderReader;
use Omega\Mcp\Domain\Prop\PropRecipeDocument;
use Omega\Mcp\Domain\Quality\QualityProfilesDocument;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Script\ScriptPathHelper;
use Omega\Mcp\Domain\Terrain\TerrainHelper;
use Omega\Mcp\Schema\EngineValueFactory;
use PHPUnit\Framework\TestCase;

final class Engine10ParityTest extends TestCase
{
    public function testRenderPipelineFogAndCameraIncludeEngine10Fields(): void
    {
        $pipeline = EngineValueFactory::renderPipeline();
        self::assertSame(10.0, $pipeline['settings']['maxSpotShadows']['max']);
        self::assertSame(2, $pipeline['settings']['reflections']);
        self::assertSame(1, $pipeline['settings']['clouds']);
        self::assertSame(3, $pipeline['settings']['postEffects']);
        self::assertSame(0, $pipeline['settings']['antiAliasing']);

        $fog = EngineValueFactory::sceneFog();
        self::assertTrue($fog['colorFromSky']);

        $cam = EntityFactory::create('Camera', 'Cam', properties: [
            'drawSkybox' => false,
            'postProcessing' => false,
            'background' => [0.1, 0.2, 0.3, 1.0],
        ]);
        self::assertFalse($cam['drawSkybox']);
        self::assertFalse($cam['postProcessing']);
        self::assertSame([0.1, 0.2, 0.3, 1.0], $cam['background']);
    }

    public function testMaterialsSupportPbrEmissiveGraphAndAtmosphereSky(): void
    {
        $lit = MaterialFactory::litShader([
            'metallic' => 0.8,
            'reflection' => 0.4,
            'emissiveColor' => [1.0, 0.5, 0.0, 1.0],
            'emissiveStrength' => 3.0,
            'metallicRoughnessTex' => 'asset://11111111-1111-4111-8111-111111111111',
        ]);
        self::assertSame(0.8, $lit['material']['metallic']);
        self::assertSame(3.0, $lit['material']['emissiveStrength']);
        self::assertArrayHasKey('metallicRoughnessTex', $lit['material']);
        self::assertArrayNotHasKey('metallicRoughnessTex', $lit);

        $graph = MaterialFactory::graphShader([
            'graphUri' => 'asset://22222222-2222-4222-8222-222222222222',
            'cubemaps' => ['env' => 'asset://33333333-3333-4333-8333-333333333333'],
        ]);
        self::assertSame('GraphShader', $graph['className']);
        self::assertSame('GraphMaterial', $graph['material']['className']);
        self::assertSame('asset://33333333-3333-4333-8333-333333333333', $graph['material']['cubemaps']['env']);

        $sky = MaterialFactory::skyboxShader(['atmosphere' => true, 'panorama' => 'asset://44444444-4444-4444-8444-444444444444']);
        self::assertTrue($sky['material']['atmosphere']);
        self::assertSame('asset://44444444-4444-4444-8444-444444444444', $sky['material']['panorama']);
    }

    public function testModularBehaviourFactoriesCover3dUi2dAndTerrain10(): void
    {
        self::assertGreaterThanOrEqual(40, count(BehaviourFactory::BUILTIN_BEHAVIOURS));

        $mesh = BehaviourFactory::create('MeshRendererBehaviour', [
            'shaderType' => 'graph',
            'enableDepthTest' => true,
            'writeToDepthBuffer' => false,
            'writeColor' => false,
            'sortOrder' => 5,
            'depthOffsetFactor' => -1.0,
            'depthOffsetUnits' => -2.0,
        ]);
        self::assertSame('GraphShader', $mesh['shader']['className']);
        self::assertFalse($mesh['writeToDepthBuffer']);
        self::assertFalse($mesh['writeColor']);
        self::assertSame(5, $mesh['sortOrder']);

        $prop = BehaviourFactory::create('PropRendererBehaviour', ['propUri' => 'asset://11111111-1111-4111-8111-111111111111', 'variant' => 2]);
        self::assertSame('PropRendererBehaviour', $prop['className']);
        self::assertSame(2, $prop['variant']);

        $pp = BehaviourFactory::create('PostProcessVolume', ['global' => true, 'bloom' => ['enabled' => true, 'strength' => 0.4]]);
        self::assertTrue($pp['bloom']['enabled']);

        $ui = BehaviourFactory::create('LoadingProgressBehaviour', ['text' => '{percent}% ({scene})']);
        self::assertSame('{percent}% ({scene})', $ui['text']);

        $sprite = BehaviourFactory::create('SpriteRendererBehaviour', ['imageUri' => 'asset://55555555-5555-4555-8555-555555555555']);
        self::assertSame('SpriteShader', $sprite['shader']['className']);

        $sun = BehaviourFactory::create('SunBehaviour');
        self::assertArrayHasKey('dayPhaseColors', $sun);
        self::assertArrayHasKey('sun', $sun);
        self::assertArrayHasKey('moon', $sun);
        self::assertArrayHasKey('shadows', $sun);
    }

    public function testTerrain16EntriesParallaxAndProps039(): void
    {
        self::assertSame(16, TerrainHelper::MAX_PROP_ENTRIES);

        $scene = SceneDocument::createDefault('World');
        $terrain = EntityFactory::create('SceneEntity', 'Terrain');
        $terrain['behaviours'][] = [
            ...EngineValueFactory::base('TerrainBehaviour', 'TerrainBehaviour'),
            'material' => ['layers' => [], 'parallax' => true],
            'chunks' => [['cx' => 0, 'cz' => 0, 'heights' => 'AA==', 'plantKinds' => 'rle:AA==']],
        ];
        $scene->addEntity($terrain);

        TerrainHelper::updateSettings($scene, 'Terrain', [], ['parallax' => false]);
        $entries = array_map(static fn (int $i) => ['uri' => "prop:$i", 'weight' => 1.0], range(1, 12));
        TerrainHelper::setProps($scene, 'Terrain', 'TerrainVegetationBehaviour', $entries);

        $info = TerrainHelper::inspect($scene, 'Terrain');
        self::assertFalse($info['material']['parallax']);
        self::assertTrue($info['chunks'][0]['hasPlantKinds']);
        self::assertCount(12, $info['companions']['TerrainVegetationBehaviour']['entries']);

        $tree = PropRecipeDocument::create('tree');
        self::assertSame([12, 30], $tree->raw()['data']['lod']['distances']);
        self::assertSame(9.0, $tree->raw()['data']['recipe']['height']);
        self::assertSame('sprays', $tree->raw()['data']['recipe']['leafShape']);

        $rock = PropRecipeDocument::create('rock');
        self::assertSame('hull', $rock->raw()['data']['collision']['kind']);

        $headerJson = json_encode(['metres' => 7.5, 'repeatsUp' => true, 'hull' => ['vertices' => []], 'tint' => [0.2, 0.5, 0.2]], JSON_THROW_ON_ERROR);
        $bin = 'OPRP'.pack('VV', 1, strlen($headerJson)).$headerJson;
        $read = PropBinHeaderReader::read($bin);
        self::assertSame(7.5, $read['summary']['metres']);
        self::assertTrue($read['summary']['repeatsUp']);
        self::assertTrue($read['summary']['hasHull']);
    }

    public function testPackagesScriptsDocumentsClosureAndGraphs(): void
    {
        self::assertSame('Packages/kit/Helper.ts', ScriptPathHelper::normalize('Packages/kit/Helper'));
        self::assertSame('Scripts/Player.ts', ScriptPathHelper::normalize('Player'));
        self::assertTrue(ScriptPathHelper::isProjectScript('Packages/kit/Helper.ts'));

        self::assertTrue(AssetClosureCalculator::isEditorOnly('Scripts/Foo.vscript'));
        self::assertTrue(AssetClosureCalculator::isEditorOnly('Shaders/Water.shadergraph'));
        self::assertTrue(AssetClosureCalculator::isEditorOnly('Settings/Project.project'));
        self::assertTrue(AssetClosureCalculator::isEditorOnly('Settings/Quality.quality'));
        self::assertFalse(AssetClosureCalculator::isEditorOnly('Textures/Sky.cubemap'));

        $proj = ProjectSettingsDocument::create(['dimension' => '2d']);
        $proj->update(['loading' => ['scene' => 'asset://11111111-1111-4111-8111-111111111111']]);
        self::assertSame('2d', $proj->raw()['data']['dimension']);
        self::assertSame('asset://11111111-1111-4111-8111-111111111111', $proj->raw()['data']['loading']['scene']);

        $qual = QualityProfilesDocument::create(['defaultProfile' => 'High']);
        self::assertSame('High', $qual->raw()['data']['defaultProfile']);

        $cube = CubemapDocument::create(['front' => 'asset://11111111-1111-4111-8111-111111111111']);
        $cube->updateSides(['top' => 'asset://22222222-2222-4222-8222-222222222222']);
        self::assertSame('asset://22222222-2222-4222-8222-222222222222', $cube->raw()['data']['sides']['top']);

        $vscript = GraphDocumentInspector::inspectVisualScript(json_encode([
            'format' => 'omega.vscript',
            'version' => 1,
            'data' => [
                'className' => 'DoorTrigger',
                'variables' => [['name' => 'speed', 'type' => 'number', 'exposed' => true, 'default' => 2]],
                'nodes' => [['id' => '1', 'kind' => 'event.onStart'], ['id' => '2', 'kind' => 'flow.branch']],
                'links' => [['from' => '1', 'to' => '2']],
            ],
        ], JSON_THROW_ON_ERROR));
        self::assertSame('DoorTrigger', $vscript['className']);
        self::assertSame(['event.onStart'], $vscript['events']);

        $sg = GraphDocumentInspector::inspectShaderGraph(json_encode([
            'format' => 'omega.shadergraph',
            'version' => 1,
            'data' => [
                'lighting' => 'lit',
                'nodes' => [
                    ['id' => '1', 'kind' => 'vertexOutput'],
                    ['id' => '2', 'kind' => 'propertyColor', 'params' => ['name' => 'Glow', 'mode' => 'hdr']],
                    ['id' => '3', 'kind' => 'sampleCubemap'],
                ],
                'links' => [],
            ],
        ], JSON_THROW_ON_ERROR));
        self::assertTrue($sg['hasVertexStage']);
        self::assertTrue($sg['usesCubemap']);
        self::assertTrue($sg['properties'][0]['hdr']);
    }
}
