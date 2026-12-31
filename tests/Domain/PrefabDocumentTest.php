<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Prefab\PrefabDocument;
use Omega\Mcp\Domain\Prefab\PrefabHash;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\PrimitiveMeshFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use PHPUnit\Framework\TestCase;

final class PrefabDocumentTest extends TestCase
{
    public function testExtractInstantiateAndUnlinkPrefab(): void
    {
        $sourceScene = SceneDocument::createDefault('Source');
        $crate = EntityFactory::create('SceneEntity', 'Crate');
        $built = PrimitiveMeshFactory::create('cube');
        $crate['behaviours'][] = BehaviourFactory::create('MeshRendererBehaviour', ['mesh' => $built['mesh']]);
        $lid = EntityFactory::create('SceneEntity', 'Lid', [0.0, 0.5, 0.0], [0.0, 0.0, 0.0], [1.0, 0.1, 1.0], $crate['transform']['uuid']);

        $sourceScene->addEntity($crate);
        $sourceScene->addEntity($lid);

        $prefab = PrefabDocument::fromSubtree('CratePrefab', $sourceScene->extractSubtree($crate['uuid']));
        $hash = $prefab->contentHash();
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $hash);
        self::assertSame($hash, PrefabHash::contentHash(json_decode($prefab->toJson(), true)['objects']));

        $targetScene = SceneDocument::createDefault('Target');
        $prefabAssetId = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
        $rootInstance = $prefab->instantiateInto($targetScene, $prefabAssetId, [5.0, 0.0, -2.0]);

        self::assertSame('asset://'.$prefabAssetId, $rootInstance['prefabUri']);
        self::assertSame($hash, $rootInstance['prefabHash']);
        self::assertArrayHasKey($crate['uuid'], $rootInstance['prefabIds']);
        self::assertNotSame($crate['uuid'], $rootInstance['uuid']);
        self::assertSame([5.0, 0.0, -2.0], $rootInstance['transform']['position']);
        // Inline meshData was registered in target scene meshMaps
        self::assertArrayHasKey($built['meshData']['uuid'], $targetScene->raw()['meshMaps']);

        // Unlink clears prefab metadata
        $targetScene->unlinkPrefabInstance($rootInstance['uuid']);
        $unlinked = $targetScene->getEntity($rootInstance['uuid']);
        self::assertSame('', $unlinked['prefabUri']);
        self::assertArrayNotHasKey('prefabIds', $unlinked);
    }
}
