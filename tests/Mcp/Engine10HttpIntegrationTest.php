<?php

namespace Omega\Mcp\Tests\Mcp;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Verifies MCP JSON-RPC discovery and execution of Engine 10.1 / Editor 0.39 / API 1.18 tools
 * over the HTTP /mcp controller without requiring external network services.
 */
final class Engine10HttpIntegrationTest extends WebTestCase
{
    private function createAuthenticatedClient(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();
        $client->getContainer()->set(OmegaBackendInterface::class, new Phase3MemoryBackend());

        return $client;
    }

    /** @return array<string, mixed> */
    private function mcpCall(KernelBrowser $client, string $method, array $params = [], int $id = 1): array
    {
        $client->request(
            'POST',
            '/mcp',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer omg_pat_test_token',
            ],
            content: json_encode([
                'jsonrpc' => '2.0',
                'id' => $id,
                'method' => $method,
                'params' => $params === [] ? new \stdClass() : $params,
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private function callTool(KernelBrowser $client, string $name, array $arguments, int $id): array
    {
        $resp = $this->mcpCall($client, 'tools/call', ['name' => $name, 'arguments' => $arguments], $id);
        self::assertArrayNotHasKey('error', $resp, 'Unexpected JSON-RPC error: '.json_encode($resp));
        $result = $resp['result'] ?? [];
        self::assertFalse((bool) ($result['isError'] ?? false), 'Tool returned isError: '.json_encode($result));

        if (isset($result['structuredContent']) && is_array($result['structuredContent'])) {
            return $result['structuredContent'];
        }
        $text = (string) ($result['content'][0]['text'] ?? '{}');

        return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
    }

    public function testDiscoversAllEngine10ToolsAndResources(): void
    {
        $client = $this->createAuthenticatedClient();
        $list = $this->mcpCall($client, 'tools/list');
        $names = array_column($list['result']['tools'] ?? [], 'name');

        self::assertGreaterThanOrEqual(79, count($names));
        foreach ([
            'project_settings_read',
            'project_settings_update',
            'quality_profiles_read',
            'quality_profiles_update',
            'cubemap_create',
            'cubemap_read',
            'cubemap_update',
            'vscript_inspect',
            'shadergraph_inspect',
            'package_list',
            'package_create',
            'package_publish',
            'package_update',
            'package_delete',
            'package_installed',
            'package_install',
        ] as $expected) {
            self::assertContains($expected, $names, "Missing MCP tool '$expected' in tools/list.");
        }

        $behavioursRes = $this->mcpCall($client, 'resources/read', ['uri' => 'omega://docs/behaviours'], 2);
        $catalog = json_decode((string) ($behavioursRes['result']['contents'][0]['text'] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('10.1.0', $catalog['engineVersion'] ?? null);
        self::assertSame(16, $catalog['terrainLimits']['maxPropEntries'] ?? null);
        self::assertContains('PostProcessVolume', $catalog['builtinBehaviours'] ?? []);
        self::assertContains('UiCanvas', $catalog['builtinBehaviours'] ?? []);
        self::assertContains('SpriteRendererBehaviour', $catalog['builtinBehaviours'] ?? []);
    }

    public function testProjectConfigCubemapGraphAndPackageToolsOverHttp(): void
    {
        $client = $this->createAuthenticatedClient();

        $proj = $this->callTool($client, 'project_settings_update', [
            'projectId' => 'p1',
            'patch' => ['dimension' => '2d', 'sortingLayers' => ['Default', 'UI']],
        ], 10);
        self::assertSame('2d', $proj['document']['data']['dimension']);

        $cube = $this->callTool($client, 'cubemap_create', [
            'projectId' => 'p1',
            'virtualPath' => 'Textures/Env',
            'sides' => ['front' => 'asset://11111111-1111-4111-8111-111111111111'],
        ], 11);
        self::assertSame('Textures/Env.cubemap', $cube['asset']['virtualPath']);

        $vs = $this->callTool($client, 'asset_write_text', [
            'projectId' => 'p1',
            'virtualPath' => 'Scripts/Gate.vscript',
            'assetType' => 'vscript',
            'text' => json_encode([
                'format' => 'omega.vscript',
                'version' => 1,
                'data' => ['className' => 'Gate', 'nodes' => [['id' => '1', 'kind' => 'event.onStart']], 'links' => [], 'variables' => []],
            ], JSON_THROW_ON_ERROR),
        ], 12);
        $inspected = $this->callTool($client, 'vscript_inspect', [
            'projectId' => 'p1',
            'assetId' => $vs['id'],
        ], 13);
        self::assertSame('Gate', $inspected['className']);
        self::assertSame(['event.onStart'], $inspected['events']);

        $pkg = $this->callTool($client, 'package_create', [
            'projectId' => 'p1',
            'assetIds' => [$vs['id']],
            'name' => 'Gate Kit',
        ], 14);
        self::assertSame('Gate Kit', $pkg['name']);
    }
}
