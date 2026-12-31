<?php

namespace Omega\Mcp\Tests\E2E;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Live end-to-end test exercising omega-mcp over Streamable HTTP against a real omega-api instance.
 *
 * Skipped during regular unit/integration runs unless both environment variables are set:
 *   OMEGA_E2E_API_URL=http://127.0.0.1:18080/api
 *   OMEGA_E2E_MCP_URL=http://127.0.0.1:18081
 */
final class LiveApiMcpE2eTest extends TestCase
{
    private string $apiUrl = '';
    private string $mcpUrl = '';
    private HttpClientInterface $http;
    private int $rpcId = 1;

    protected function setUp(): void
    {
        $api = getenv('OMEGA_E2E_API_URL');
        $mcp = getenv('OMEGA_E2E_MCP_URL');
        if (!is_string($api) || $api === '' || !is_string($mcp) || $mcp === '') {
            self::markTestSkipped('Set OMEGA_E2E_API_URL and OMEGA_E2E_MCP_URL to run live E2E tests.');
        }

        $this->apiUrl = rtrim($api, '/');
        $this->mcpUrl = rtrim($mcp, '/');
        $this->http = HttpClient::create(['timeout' => 20]);
    }

    public function testFullMcpWorkflowAgainstLiveOmegaApi(): void
    {
        // 1. Health & OAuth metadata
        $apiHealth = $this->http->request('GET', $this->apiUrl.'/health');
        self::assertSame(200, $apiHealth->getStatusCode());

        $mcpHealth = $this->http->request('GET', $this->mcpUrl.'/mcp/health');
        self::assertSame(200, $mcpHealth->getStatusCode());

        $oauthMeta = $this->http->request('GET', $this->mcpUrl.'/.well-known/oauth-protected-resource');
        self::assertSame(200, $oauthMeta->getStatusCode());

        $unauth = $this->http->request('POST', $this->mcpUrl.'/mcp', [
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => json_encode(['jsonrpc' => '2.0', 'id' => 0, 'method' => 'tools/list'], JSON_THROW_ON_ERROR),
        ]);
        self::assertSame(401, $unauth->getStatusCode());

        // 2. Register & login a disposable test user on the live isolated API
        $suffix = bin2hex(random_bytes(4));
        $username = 'mcp_e2e_'.$suffix;
        $password = 'E2ePass_12345!';

        $reg = $this->http->request('POST', $this->apiUrl.'/auth/register', [
            'json' => [
                'username' => $username,
                'email' => $username.'@example.test',
                'password' => $password,
            ],
        ]);
        self::assertSame(201, $reg->getStatusCode(), 'Register failed: '.$reg->getContent(false));

        $login = $this->http->request('POST', $this->apiUrl.'/auth/login', [
            'json' => ['username' => $username, 'password' => $password],
        ]);
        self::assertSame(200, $login->getStatusCode(), 'Login failed: '.$login->getContent(false));
        $loginData = json_decode($login->getContent(false), true, 64, JSON_THROW_ON_ERROR);
        $token = (string) ($loginData['token'] ?? $loginData['accessToken'] ?? '');
        self::assertNotSame('', $token);

        // 3. MCP initialize & tools/list
        $init = $this->mcpRpc($token, 'initialize', [
            'protocolVersion' => '2025-03-26',
            'capabilities' => new \stdClass(),
            'clientInfo' => ['name' => 'omega-mcp-e2e', 'version' => '1.0.0'],
        ]);
        self::assertArrayHasKey('result', $init);

        $toolsList = $this->mcpRpc($token, 'tools/list');
        $toolNames = array_column($toolsList['result']['tools'] ?? [], 'name');
        self::assertGreaterThanOrEqual(79, count($toolNames));
        self::assertContains('project_settings_update', $toolNames);
        self::assertContains('package_install', $toolNames);
        self::assertContains('vscript_inspect', $toolNames);
        self::assertContains('shadergraph_inspect', $toolNames);

        // 4. Create project via MCP
        $projectName = 'MCP E2E '.$suffix;
        $project = $this->callTool($token, 'project_create', ['name' => $projectName]);
        $projectId = (string) ($project['id'] ?? '');
        self::assertNotSame('', $projectId);

        try {
            // 5. Project settings & Quality profiles & Cubemap
            $projSettings = $this->callTool($token, 'project_settings_update', [
                'projectId' => $projectId,
                'patch' => [
                    'dimension' => '3d',
                    'sortingLayers' => ['Default', 'Overlay'],
                    'loading' => ['scene' => null, 'skip' => []],
                ],
            ]);
            self::assertSame('3d', $projSettings['document']['data']['dimension']);

            $readSettings = $this->callTool($token, 'project_settings_read', ['projectId' => $projectId]);
            self::assertTrue($readSettings['exists']);
            self::assertSame(['Default', 'Overlay'], $readSettings['document']['data']['sortingLayers']);

            $qual = $this->callTool($token, 'quality_profiles_update', [
                'projectId' => $projectId,
                'patch' => ['defaultProfile' => 'High', 'profiles' => [['name' => 'High', 'preset' => 'high']]],
            ]);
            self::assertSame('High', $qual['document']['data']['defaultProfile']);

            $cube = $this->callTool($token, 'cubemap_create', [
                'projectId' => $projectId,
                'virtualPath' => 'Textures/SkyCube',
                'sides' => ['front' => 'builtin://white', 'top' => 'builtin://white'],
            ]);
            self::assertSame('Textures/SkyCube.cubemap', $cube['asset']['virtualPath']);
            $cubeId = (string) $cube['asset']['id'];

            $cubeUpdated = $this->callTool($token, 'cubemap_update', [
                'projectId' => $projectId,
                'assetId' => $cubeId,
                'sides' => ['back' => 'builtin://black'],
            ]);
            self::assertSame('builtin://black', $cubeUpdated['document']['data']['sides']['back']);

            // 6. Scene, Camera 10.1, Engine 10.1 behaviours, validation
            $scene = $this->callTool($token, 'scene_create', [
                'projectId' => $projectId,
                'virtualPath' => 'Scenes/E2E.scene',
                'name' => 'E2E Scene',
            ]);
            $sceneId = (string) ($scene['asset']['id'] ?? $scene['id'] ?? '');
            self::assertNotSame('', $sceneId);

            $this->callTool($token, 'scene_update_settings', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'renderSettings' => ['maxSpotShadows' => 8, 'antiAliasing' => 1, 'postEffects' => 3],
                'fogSettings' => ['enabled' => true, 'colorFromSky' => true],
            ]);

            $camRes = $this->callTool($token, 'entity_create', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'className' => 'Camera',
                'name' => 'Minimap Cam',
                'properties' => ['drawSkybox' => false, 'postProcessing' => false, 'background' => [0.05, 0.05, 0.1, 1.0]],
            ]);
            $cam = $camRes['entity'] ?? $camRes;
            self::assertFalse($cam['drawSkybox']);
            self::assertFalse($cam['postProcessing']);

            $fxRes = $this->callTool($token, 'entity_create', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'className' => 'SceneEntity',
                'name' => 'FX Root',
            ]);
            $fx = $fxRes['entity'] ?? $fxRes;
            $this->callTool($token, 'behaviour_add', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'entity' => $fx['uuid'],
                'className' => 'PostProcessVolume',
                'properties' => ['global' => true, 'bloom' => ['enabled' => true, 'strength' => 0.35]],
            ]);
            $this->callTool($token, 'behaviour_add', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'entity' => $fx['uuid'],
                'className' => 'MeshRendererBehaviour',
                'properties' => [
                    'shaderType' => 'graph',
                    'sortOrder' => 2,
                    'writeColor' => true,
                    'writeToDepthBuffer' => false,
                ],
            ]);
            $this->callTool($token, 'behaviour_add', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'entity' => $fx['uuid'],
                'className' => 'UiCanvas',
                'properties' => ['space' => 'screen'],
            ]);
            $this->callTool($token, 'behaviour_add', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
                'entity' => $fx['uuid'],
                'className' => 'LoadingProgressBehaviour',
                'properties' => ['text' => '{percent}%'],
            ]);

            $validation = $this->callTool($token, 'scene_validate', [
                'projectId' => $projectId,
                'sceneAssetId' => $sceneId,
            ]);
            self::assertTrue($validation['valid'], 'Scene validation failed: '.json_encode($validation));

            // 7. Scripts under Scripts/ and Packages/
            $s1 = $this->callTool($token, 'script_create', [
                'projectId' => $projectId,
                'path' => 'PlayerController',
                'template' => 'behaviour',
            ]);
            $s2 = $this->callTool($token, 'script_create', [
                'projectId' => $projectId,
                'path' => 'Packages/kit/Helper.ts',
                'template' => 'class',
            ]);
            $scriptsList = $this->callTool($token, 'script_list', ['projectId' => $projectId]);
            $scriptPaths = array_column($scriptsList['scripts'], 'virtualPath');
            self::assertContains('Scripts/PlayerController.ts', $scriptPaths);
            self::assertContains('Packages/kit/Helper.ts', $scriptPaths);

            // 8. Visual Script & Shader Graph inspection
            $vsAsset = $this->callTool($token, 'asset_write_text', [
                'projectId' => $projectId,
                'virtualPath' => 'Scripts/Door.vscript',
                'assetType' => 'vscript',
                'text' => json_encode([
                    'format' => 'omega.vscript',
                    'version' => 1,
                    'data' => [
                        'className' => 'Door',
                        'variables' => [['name' => 'openAngle', 'type' => 'number', 'exposed' => true, 'default' => 90]],
                        'nodes' => [['id' => '1', 'kind' => 'event.onStart']],
                        'links' => [],
                    ],
                ], JSON_THROW_ON_ERROR),
            ]);
            $vsInfo = $this->callTool($token, 'vscript_inspect', [
                'projectId' => $projectId,
                'assetId' => $vsAsset['id'],
            ]);
            self::assertSame('Door', $vsInfo['className']);

            $sgAsset = $this->callTool($token, 'asset_write_text', [
                'projectId' => $projectId,
                'virtualPath' => 'Shaders/Dissolve.shadergraph',
                'assetType' => 'shadergraph',
                'text' => json_encode([
                    'format' => 'omega.shadergraph',
                    'version' => 1,
                    'data' => [
                        'lighting' => 'lit',
                        'nodes' => [
                            ['id' => '1', 'kind' => 'vertexOutput'],
                            ['id' => '2', 'kind' => 'propertyColor', 'params' => ['name' => 'Edge', 'mode' => 'hdr']],
                        ],
                        'links' => [],
                    ],
                ], JSON_THROW_ON_ERROR),
            ]);
            $sgInfo = $this->callTool($token, 'shadergraph_inspect', [
                'projectId' => $projectId,
                'assetId' => $sgAsset['id'],
            ]);
            self::assertTrue($sgInfo['hasVertexStage']);
            self::assertTrue($sgInfo['properties'][0]['hdr']);

            // 9. Package Library API (create -> list -> publish -> update -> install -> installed -> delete)
            $pkg = $this->callTool($token, 'package_create', [
                'projectId' => $projectId,
                'assetIds' => [$s1['id'], $cubeId],
                'name' => 'E2E Kit '.$suffix,
                'description' => 'Initial E2E package',
            ]);
            $pkgId = (string) ($pkg['id'] ?? '');
            self::assertNotSame('', $pkgId);

            $pkgs = $this->callTool($token, 'package_list', []);
            self::assertContains($pkgId, array_column($pkgs, 'id'));

            $published = $this->callTool($token, 'package_publish', [
                'packageId' => $pkgId,
                'projectId' => $projectId,
                'assetIds' => [$s1['id'], $cubeId],
                'description' => 'v2',
            ]);
            self::assertSame(2, $published['version'] ?? null);

            $updatedPkg = $this->callTool($token, 'package_update', [
                'packageId' => $pkgId,
                'name' => 'E2E Kit Renamed '.$suffix,
            ]);
            self::assertSame('E2E Kit Renamed '.$suffix, $updatedPkg['name'] ?? null);

            $installRes = $this->callTool($token, 'package_install', [
                'projectId' => $projectId,
                'packageId' => $pkgId,
            ]);
            self::assertSame($pkgId, $installRes['packageId'] ?? null);

            $installedList = $this->callTool($token, 'package_installed', ['projectId' => $projectId]);
            self::assertContains($pkgId, array_column($installedList, 'packageId'));

            $this->callTool($token, 'package_delete', ['packageId' => $pkgId, 'confirm' => true]);

            // 10. Build closure preview
            $closure = $this->callTool($token, 'build_closure_preview', ['projectId' => $projectId]);
            self::assertSame([], $closure['missingReferences']);
            self::assertGreaterThanOrEqual(1, count($closure['includedScenes']));
        } finally {
            $this->callTool($token, 'project_delete', [
                'projectId' => $projectId,
                'confirm' => true,
                'confirmName' => $projectName,
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function mcpRpc(string $token, string $method, array $params = []): array
    {
        $response = $this->http->request('POST', $this->mcpUrl.'/mcp', [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$token,
            ],
            'body' => json_encode([
                'jsonrpc' => '2.0',
                'id' => $this->rpcId++,
                'method' => $method,
                'params' => $params === [] ? new \stdClass() : $params,
            ], JSON_THROW_ON_ERROR),
        ]);

        self::assertSame(200, $response->getStatusCode(), "MCP $method failed: ".$response->getContent(false));

        return json_decode($response->getContent(false), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private function callTool(string $token, string $name, array $arguments): array
    {
        $resp = $this->mcpRpc($token, 'tools/call', [
            'name' => $name,
            'arguments' => $arguments === [] ? new \stdClass() : $arguments,
        ]);

        self::assertArrayNotHasKey('error', $resp, "Tool $name JSON-RPC error: ".json_encode($resp));
        $result = $resp['result'] ?? [];
        self::assertFalse((bool) ($result['isError'] ?? false), "Tool $name returned isError: ".json_encode($result));

        if (isset($result['structuredContent']) && is_array($result['structuredContent'])) {
            return $result['structuredContent'];
        }
        $text = (string) ($result['content'][0]['text'] ?? '{}');

        return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
    }
}
