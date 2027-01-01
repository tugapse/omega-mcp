<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Asset\TextAssetGuard;
use Omega\Mcp\Domain\Build\BuildSettingsDocument;
use Omega\Mcp\Domain\Project\ProjectSettingsDocument;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class TextAssetGuardTest extends TestCase
{
    #[TestWith(['Scenes/A.scene', 'not json', 'Invalid .scene JSON'])]
    #[TestWith(['Scenes/A.scene', '{"name":"A"}', 'must have a list of objects'])]
    #[TestWith(['Build/settings.json', '{', 'Invalid .json JSON'])]
    public function testATextThatIsNoDocumentIsRefused(string $path, string $text, string $reason): void
    {
        $this->expectExceptionMessage($reason);
        TextAssetGuard::check($path, $text);
    }

    public function testOtherTextsPass(): void
    {
        TextAssetGuard::check('Notes/a.txt', 'not json');
        TextAssetGuard::check('Scenes/A.scene', '{"objects":[]}');
        $this->addToAssertionCount(2);
    }

    public function testSettingsKeepTheirObjectsAndRefuseUnknownFields(): void
    {
        $project = ProjectSettingsDocument::fromJson('{"format":"omega.project","version":1,"data":{"physics":{},"tags":[]}}');
        $project->update(['pixelArt' => true]);
        self::assertStringContainsString('"physics": {}', $project->toJson());
        self::assertStringContainsString('"tags": []', $project->toJson());

        try {
            $project->update(['tags' => 'x']);
            self::fail('A text took the place of a list.');
        } catch (\InvalidArgumentException $e) {
            self::assertSame('tags must be a list or an object; got "x".', $e->getMessage());
        }

        $this->expectExceptionMessage('Build/settings.json has no exclude. It has: excludedScenes, include, background.');
        BuildSettingsDocument::defaults()->update(['exclude' => []]);
    }
}
