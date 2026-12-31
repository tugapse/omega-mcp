<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\PrimitiveMeshFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneValidator;
use PHPUnit\Framework\TestCase;

final class SceneDocumentTest extends TestCase
{
    public function testDefaultSceneSerializesEmptyMapsAsObjects(): void
    {
        $scene = SceneDocument::createDefault('Main');
        $json = $scene->toJson();

        self::assertStringContainsString('"meshMaps": {}', $json);
        self::assertStringContainsString('"textureMaps": {}', $json);
        $summary = $scene->summary();
        self::assertSame(3, $summary['counts']['entities']);
        self::assertSame(2, $summary['counts']['lights']);
        self::assertSame(1, $summary['counts']['cameras']);

        $validation = SceneValidator::validate($scene);
        self::assertTrue($validation['valid']);
        self::assertSame([], $validation['warnings']);
    }

    public function testAllPrimitivesGenerateValidMeshData(): void
    {
        foreach (PrimitiveMeshFactory::SUPPORTED as $prim) {
            $built = PrimitiveMeshFactory::create($prim);
            self::assertNotEmpty($built['meshData']['vertices'], "Primitive $prim has vertices");
            self::assertSame(count($built['meshData']['vertices']), count($built['meshData']['normals']));
            self::assertSame(count($built['meshData']['vertices']), count($built['meshData']['uvs']));
            self::assertGreaterThan(0, count($built['meshData']['indices']));
            self::assertSame(0, count($built['meshData']['indices']) % 3);
        }
    }

    public function testHierarchyReparentCycleProtectionDuplicateAndDelete(): void
    {
        $scene = SceneDocument::createDefault('Hierarchy');
        $parent = EntityFactory::create('SceneEntity', 'Parent');
        $child = EntityFactory::create('SceneEntity', 'Child');
        $scene->addEntity($parent);
        $scene->addEntity($child);

        $scene->reparentEntity($child['uuid'], $parent['uuid']);
        $childView = $scene->getEntity($child['uuid']);
        self::assertSame($parent['transform']['uuid'], $childView['transform']['parent']);

        // Cycle must be rejected
        try {
            $scene->reparentEntity($parent['uuid'], $child['uuid']);
            self::fail('Expected cycle rejection');
        } catch (\InvalidArgumentException) {
            // expected
        }

        // Duplicate subtree remaps parent transform UUID
        $dup = $scene->duplicateEntity($parent['uuid'], 'Parent Copy');
        self::assertNotSame($parent['uuid'], $dup['uuid']);
        self::assertCount(7, $scene->raw()['objects']); // 3 default + 2 original + 2 cloned

        // Delete original subtree removes both parent and child
        $deleted = $scene->deleteEntity($parent['uuid']);
        self::assertCount(2, $deleted);
        self::assertCount(5, $scene->raw()['objects']);
    }

    public function testBehavioursAndTextureMapSyncAndValidator(): void
    {
        $scene = SceneDocument::createDefault('PhysicsAudio');
        $player = EntityFactory::create('SceneEntity', 'Player');
        $scene->addEntity($player);

        $rb = BehaviourFactory::create('RigidBodyBehaviour', [
            'bodyType' => 'dynamic',
            'freezeRotation' => [true, false, true],
        ]);
        self::assertSame([true, false, true], $rb['freezeRotation']);
        self::assertSame([false, false, false], $rb['freezePosition']);

        $audio = BehaviourFactory::create('AudioEmitterBehaviour', [
            'clips' => [['name' => 'step', 'uri' => 'asset://11111111-1111-1111-1111-111111111111']],
            'filters' => [['className' => 'LowPassFilter', 'frequency' => 800]],
        ]);
        $renderer = BehaviourFactory::create('MeshRendererBehaviour', [
            'material' => ['mainTex' => 'asset://22222222-2222-2222-2222-222222222222'],
        ]);
        $custom = BehaviourFactory::create('PlayerController', ['moveSpeed' => 5.5]);

        $scene->addBehaviour('Player', $rb);
        $scene->addBehaviour('Player', $audio);
        $scene->addBehaviour('Player', $renderer);
        $scene->addBehaviour('Player', $custom);

        $scene->syncTextureMaps();
        self::assertArrayHasKey('asset://22222222-2222-2222-2222-222222222222', $scene->raw()['textureMaps']);

        // Missing asset IDs are reported by SceneValidator
        $check = SceneValidator::validate($scene, ['11111111-1111-1111-1111-111111111111']);
        self::assertFalse($check['valid']);
        self::assertCount(1, $check['errors']);
        self::assertStringContainsString('22222222-2222-2222-2222-222222222222', $check['errors'][0]);
    }
}
