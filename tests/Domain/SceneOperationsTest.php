<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Scene\SceneBatch;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneOperations;
use Omega\Mcp\Domain\Scene\SceneSearch;
use Omega\Mcp\Domain\Scene\SceneValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SceneOperationsTest extends TestCase
{
    private SceneDocument $scene;
    private SceneOperations $operations;

    protected function setUp(): void
    {
        $this->scene = SceneDocument::createDefault('Main');
        $this->operations = new SceneOperations($this->scene);
        $this->operations->createPrimitive('sphere', 'Ball', rigidBodyType: 'dynamic');
    }

    /** @return iterable<string, array{0: callable(SceneOperations): mixed, 1: string}> */
    public static function wrongCalls(): iterable
    {
        yield 'unknown field' => [static fn (SceneOperations $o) => $o->update('Ball', ['colour' => 1]), 'no field to update named colour'];
        yield 'short vector' => [static fn (SceneOperations $o) => $o->update('Ball', ['position' => [1, 2]]), 'position must be three numbers [x, y, z]; got [1,2].'];
        yield 'short vector of a new entity' => [static fn (SceneOperations $o) => $o->create('A', scale: [1]), 'scale must be three numbers'];
        yield 'text for a number' => [static fn (SceneOperations $o) => $o->updateBehaviour('Ball', 'ColliderBehaviour', ['density' => 'heavy']), 'density must be a number; got "heavy".'];
        yield 'text for a number of a new one' => [static fn (SceneOperations $o) => $o->addBehaviour('Ball', 'ColliderBehaviour', ['density' => 'heavy']), 'density must be a number'];
        yield 'no such choice' => [static fn (SceneOperations $o) => $o->updateBehaviour('Ball', 'RigidBodyBehaviour', ['bodyType' => 'flying']), "Invalid bodyType 'flying'"];
        yield 'no such behaviour' => [static fn (SceneOperations $o) => $o->updateBehaviour('Ball', 'Animator', ['speed' => 1]), 'It has: MeshRendererBehaviour, ColliderBehaviour, RigidBodyBehaviour.'];
        yield 'not a class name' => [static fn (SceneOperations $o) => $o->addBehaviour('Ball', 'My Script.ts'), 'is not a class name'];
    }

    /** @param callable(SceneOperations): mixed $call */
    #[DataProvider('wrongCalls')]
    public function testAWrongCallIsRefusedWithItsReason(callable $call, string $reason): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($reason);
        $call($this->operations);
    }

    public function testANameOfTwoEntitiesIsNotGuessed(): void
    {
        $this->operations->create('Group');
        $second = $this->operations->createPrimitive('cube', 'Ball', 'Group')['entity']['uuid'];

        self::assertSame('B', $this->operations->update($second, ['name' => 'B'])['entity']['name']);
        $this->operations->update($second, ['name' => 'Ball']);
        $this->expectExceptionMessage("2 entities are named 'Ball'; use a uuid: ");
        $this->expectExceptionMessageMatches("#$second at Group/Ball#");
        $this->operations->update('Ball', ['active' => false]);
    }

    public function testPropertiesWithoutEffectAreReported(): void
    {
        $this->operations->addBehaviour('Ball', 'RigidBodyBehaviour', ['mass' => 3, 'massa' => 3]);
        $this->operations->addBehaviour('Ball', 'Player', ['anything' => 1]);
        $this->operations->updateBehaviour('Ball', 'ColliderBehaviour', ['bouncy' => 1]);

        self::assertCount(2, $this->operations->warnings());
        self::assertStringContainsString('No effect on RigidBodyBehaviour: massa', $this->operations->warnings()[0]);
        self::assertStringContainsString("not known to have a property 'bouncy'", $this->operations->warnings()[1]);
        self::assertSame(['Player'], $this->operations->customClasses());
    }

    public function testValuesKeepTheShapeOfTheirField(): void
    {
        $this->scene->updateSettings(['exposure' => 1.5, 'hdr' => false], ['color' => [1, 0, 0]]);
        $settings = $this->scene->raw()['renderPipeline']['settings'];
        self::assertSame(['Range', 1.5, 8.0], [$settings['exposure']['className'], $settings['exposure']['value'], $settings['exposure']['max']]);
        self::assertSame(1.0, $this->scene->raw()['sceneFog']['color']['r']);

        $light = $this->operations->update('Directional Light', ['color' => [0.5, 0.5, 0.5]])['entity'];
        self::assertSame(['Color', 0.5, 0.7], [$light['color']['className'], $light['color']['r'], $light['color']['a']]);

        $this->expectExceptionMessage('renderSettings has no exposre. It has: shadowsEnabled');
        $this->scene->updateSettings(['exposre' => 1], null);
    }

    public function testConfiguringAnEmitterAgainKeepsWhatWasSet(): void
    {
        $this->operations->addOrUpdateBehaviour('Ball', 'AudioEmitterBehaviour', ['volume' => 0.5, 'loop' => true]);
        $this->operations->addOrUpdateBehaviour('Ball', 'AudioEmitterBehaviour', ['volume' => 0.8]);

        $emitter = $this->scene->behaviour('Ball', 'AudioEmitterBehaviour');
        self::assertSame([0.8, true], [$emitter['volume'], $emitter['loop']]);
    }

    public function testACopyPointsAtItself(): void
    {
        $ball = $this->operations->create('Holder')['entity']['uuid'];
        $this->operations->reparent('Ball', $ball);
        $this->operations->addBehaviour('Ball', 'Follow', ['target' => $ball, 'sun' => $this->scene->entityUuid('Directional Light')]);

        $copy = $this->operations->duplicate($ball, 'Holder 2')['entity']['uuid'];
        $child = SceneSearch::filter($this->scene->summary()['entities'], $copy, null, null)[0];
        $follow = $this->scene->behaviour($child['uuid'], 'Follow');
        self::assertSame($copy, $follow['target']);
        self::assertSame($this->scene->entityUuid('Directional Light'), $follow['sun']);
    }

    public function testChildrenThatStayGoToTheGrandparent(): void
    {
        $this->operations->create('Top');
        $this->operations->create('Middle', parentEntity: 'Top');
        $this->operations->reparent('Ball', 'Middle');
        $this->operations->delete('Middle', includeDescendants: false);

        self::assertTrue(SceneValidator::validate($this->scene)['valid']);
        self::assertSame('Ball', SceneSearch::filter($this->scene->summary()['entities'], 'Top', null, null)[0]['name']);
    }

    public function testABatchBuildsOnWhatItMade(): void
    {
        $results = (new SceneBatch($this->operations))->run([
            ['op' => 'create', 'name' => 'House', 'as' => 'house'],
            ['op' => 'create_primitive', 'primitive' => 'cube', 'name' => 'Wall', 'parentEntity' => '$house', 'as' => 'wall'],
            ['op' => 'add_behaviour', 'entity' => '$wall', 'className' => 'RotateBehaviour'],
            ['op' => 'update', 'entity' => '$house', 'updates' => ['position' => [1, 2, 3]]],
            ['op' => 'delete', 'entity' => 'Ball'],
        ]);

        self::assertCount(5, $results);
        $wall = SceneSearch::filter($this->scene->summary()['entities'], 'House', null, 'RotateBehaviour');
        self::assertSame(['Wall'], array_column($wall, 'name'));
    }

    /** @return iterable<string, array{0: mixed, 1: string}> */
    public static function wrongBatches(): iterable
    {
        yield 'operation' => [['op' => 'explode'], 'Operation 1 (explode): "op" must be one of: create, create_primitive'];
        yield 'missing' => [['op' => 'update', 'entity' => 'Ball'], 'Operation 1 (update): missing updates. Nothing was saved.'];
        yield 'argument' => [['op' => 'delete', 'entity' => 'Ball', 'uuid' => 'x'], 'unknown argument uuid. It takes: entity, includeDescendants.'];
        yield 'name' => [['op' => 'delete', 'entity' => '$ghost'], "No operation before this one made '\$ghost'."];
        yield 'type' => [['op' => 'update', 'entity' => 'Ball', 'updates' => 3], 'updates must be of type array, int given.'];
        yield 'not an object' => ['delete', 'Operation 1: not an object.'];
    }

    #[DataProvider('wrongBatches')]
    public function testAWrongOperationSaysWhichAndWhy(mixed $operation, string $reason): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($reason);
        (new SceneBatch($this->operations))->run([['op' => 'create', 'name' => 'First'], $operation]);
    }
}
