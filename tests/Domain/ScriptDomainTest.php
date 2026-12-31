<?php

namespace Omega\Mcp\Tests\Domain;

use Omega\Mcp\Domain\Script\ScriptPathHelper;
use Omega\Mcp\Domain\Script\ScriptTemplates;
use PHPUnit\Framework\TestCase;

final class ScriptDomainTest extends TestCase
{
    public function testNormalizesPathsAndDerivesClassNames(): void
    {
        self::assertSame('Scripts/player/Controller.ts', ScriptPathHelper::normalize('player/Controller'));
        self::assertSame('Scripts/main.ts', ScriptPathHelper::normalize('/Scripts/main.ts'));
        self::assertSame('PlayerController', ScriptPathHelper::deriveClassName('Scripts/player-controller.ts'));
        self::assertSame('CustomScript', ScriptPathHelper::deriveClassName('Scripts/123.ts'));
    }

    public function testRejectsPathTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ScriptPathHelper::normalize('../evil.ts');
    }

    public function testRendersBehaviourTemplateWithOmegaConventions(): void
    {
        $code = ScriptTemplates::render('behaviour', 'SpinnerBehaviour');
        self::assertStringContainsString("extends EntityBehaviour", $code);
        self::assertStringContainsString("_className = 'SpinnerBehaviour'", $code);
        self::assertStringContainsString('if (!this.scene?.isRunning)', $code);
        self::assertStringContainsString("ObjectInstanciator.addDependency('SpinnerBehaviour'", $code);
    }
}
