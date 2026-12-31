<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Schema\EngineJson;
use PHPUnit\Framework\TestCase;

final class EngineJsonTest extends TestCase
{
    public function testEmptyObjectsAndListsStayWhatTheyWere(): void
    {
        $json = '{"className":"A","map":{},"list":[],"text":"{} \"{}","deep":[{"className":"B","map":[],"other":{ }}],"n":{"x":{}}}';
        $reader = new EngineJson();

        self::assertSame(str_replace('{ }', '{}', $json), $reader->encode($reader->decode($json, 'test')));
    }

    public function testAnEditDoesNotTurnThePrefabIdsOfOtherEntitiesIntoAList(): void
    {
        $json = str_replace('"prefabHash":""', '"prefabHash":"","prefabIds":{},"mine":{}', SceneDocument::createDefault('Main')->toJson());
        $scene = SceneDocument::fromJson($json);
        $scene->updateEntity('Main Camera', ['name' => 'Eye']);
        $saved = $scene->toJson();

        self::assertSame(str_replace('Main Camera', 'Eye', $json), $saved);
        $scene->duplicateEntity('Eye', 'Second');
        self::assertSame(4, substr_count($scene->toJson(), '"prefabIds":{},"mine":{}'));
    }

    public function testBrokenJsonSaysWhatItWas(): void
    {
        $this->expectExceptionMessage('Invalid scene JSON');
        SceneDocument::fromJson('{"a":');
    }
}
