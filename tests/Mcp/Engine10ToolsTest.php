<?php

namespace Omega\Mcp\Tests\Mcp;

use Omega\Mcp\Mcp\Tool\GraphTools;
use Omega\Mcp\Mcp\Tool\PackageTools;
use Omega\Mcp\Mcp\Tool\ProjectConfigTools;
use PHPUnit\Framework\TestCase;

final class Engine10ToolsTest extends TestCase
{
    public function testProjectConfigGraphAndPackageTools(): void
    {
        $backend = new Phase3MemoryBackend();
        $configTools = new ProjectConfigTools($backend);
        $graphTools = new GraphTools($backend);
        $packageTools = new PackageTools($backend);

        $updatedProj = $configTools->updateProjectSettings('p1', ['dimension' => '2d', 'sortingLayers' => ['Default', 'FG']]);
        self::assertSame('2d', $updatedProj['document']['data']['dimension']);

        $readProj = $configTools->readProjectSettings('p1');
        self::assertTrue($readProj['exists']);
        self::assertSame(['Default', 'FG'], $readProj['document']['data']['sortingLayers']);

        $qual = $configTools->updateQualityProfiles('p1', ['defaultProfile' => 'Ultra']);
        self::assertSame('Ultra', $qual['document']['data']['defaultProfile']);

        $cube = $configTools->createCubemap('p1', 'Textures/Sky', ['front' => 'asset://11111111-1111-4111-8111-111111111111']);
        self::assertSame('Textures/Sky.cubemap', $cube['asset']['virtualPath']);
        $updatedCube = $configTools->updateCubemap('p1', ['back' => 'asset://22222222-2222-4222-8222-222222222222'], $cube['asset']['id']);
        self::assertSame('asset://22222222-2222-4222-8222-222222222222', $updatedCube['document']['data']['sides']['back']);

        $vsAsset = $backend->uploadAsset('p1', 'Scripts/Demo.vscript', json_encode([
            'format' => 'omega.vscript',
            'version' => 1,
            'data' => ['className' => 'Demo', 'nodes' => [['id' => '1', 'kind' => 'event.onUpdate']], 'links' => [], 'variables' => []],
        ], JSON_THROW_ON_ERROR), 'vscript');
        $vsInfo = $graphTools->inspectVisualScript('p1', $vsAsset['id']);
        self::assertSame('Demo', $vsInfo['className']);
        self::assertSame(1, $vsInfo['counts']['nodes']);

        $pkg = $packageTools->createPackage('p1', [$vsAsset['id']], 'Demo Kit', 'Reusable scripts');
        self::assertSame('Demo Kit', $pkg['name']);
        $installed = $packageTools->installPackage('p1', 'pkg-1');
        self::assertSame('pkg-1', $installed['packageId']);
    }
}
