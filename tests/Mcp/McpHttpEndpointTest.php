<?php

namespace Omega\Mcp\Tests\Mcp;

use Omega\Mcp\Backend\BackendException;
use Omega\Mcp\Backend\OmegaBackendInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class McpHttpEndpointTest extends WebTestCase
{
    public function testHealthAndProtectedResourceMetadata(): void
    {
        $client = static::createClient();

        $client->request('GET', '/mcp/health');
        self::assertResponseIsSuccessful();
        $health = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('Healthy', $health['status']);
        self::assertSame('Omega MCP', $health['service']);

        $client->request('GET', '/.well-known/oauth-protected-resource');
        self::assertResponseIsSuccessful();
        $meta = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('https://editor.omegagameengine.com/mcp', $meta['resource']);
        self::assertSame(['https://editor.omegagameengine.com'], $meta['authorization_servers']);
    }

    public function testMcpRejectsMissingBearerWithOAuthChallenge(): void
    {
        $client = static::createClient();
        $client->request('POST', '/mcp', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-03-26',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'test-client', 'version' => '1.0'],
            ],
        ]));

        self::assertResponseStatusCodeSame(401);
        $challenge = $client->getResponse()->headers->get('WWW-Authenticate');
        self::assertNotNull($challenge);
        self::assertStringContainsString('resource_metadata="https://editor.omegagameengine.com/.well-known/oauth-protected-resource"', $challenge);
    }

    public function testInitializeToolsListToolCallAndResourcesOverStatelessHttp(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        $fake = new InMemoryFakeBackend();
        static::getContainer()->set(OmegaBackendInterface::class, $fake);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_AUTHORIZATION' => 'Bearer omg_pat_test_secret',
        ];

        // 1. initialize
        $client->request('POST', '/mcp', [], [], $headers, json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-03-26',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'test-client', 'version' => '1.0'],
            ],
        ]));
        self::assertResponseIsSuccessful();
        $init = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('omega-mcp', $init['result']['serverInfo']['name']);

        // 2. tools/list
        $client->request('POST', '/mcp', [], [], $headers, json_encode([
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
            'params' => new \stdClass(),
        ]));
        self::assertResponseIsSuccessful();
        $toolsList = json_decode((string) $client->getResponse()->getContent(), true);
        $toolNames = array_column($toolsList['result']['tools'], 'name');
        self::assertContains('project_list', $toolNames);
        self::assertContains('asset_read_text', $toolNames);
        self::assertContains('script_list', $toolNames);
        self::assertContains('script_create', $toolNames);

        // 3. tools/call -> script_list detects stale bundle
        $client->request('POST', '/mcp', [], [], $headers, json_encode([
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => [
                'name' => 'script_list',
                'arguments' => ['projectId' => 'proj-1'],
            ],
        ]));
        self::assertResponseIsSuccessful();
        $call = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertFalse($call['result']['isError'] ?? false);
        $payload = json_decode($call['result']['content'][0]['text'], true);
        self::assertCount(1, $payload['scripts']);
        self::assertTrue($payload['bundle']['stale']);

        // 4. resources/read -> omega://docs/scripting-rules
        $client->request('POST', '/mcp', [], [], $headers, json_encode([
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'resources/read',
            'params' => ['uri' => 'omega://docs/scripting-rules'],
        ]));
        self::assertResponseIsSuccessful();
        $res = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertStringContainsString('EntityBehaviour', $res['result']['contents'][0]['text']);
    }
}

final class InMemoryFakeBackend implements OmegaBackendInterface
{
    public function listTemplates(): array
    {
        return [['id' => 'empty', 'name' => 'Empty']];
    }

    public function listProjects(): array
    {
        return [['id' => 'proj-1', 'name' => 'Demo', 'status' => 'active']];
    }

    public function getProject(string $projectId): array
    {
        return ['id' => $projectId, 'name' => 'Demo', 'status' => 'active'];
    }

    public function createProject(array $payload): array
    {
        return ['id' => 'proj-2', ...$payload];
    }

    public function updateProject(string $projectId, array $payload): array
    {
        return ['id' => $projectId, ...$payload];
    }

    public function createExportLink(string $projectId): array { return ['url' => "https://omega.test/api/transfers/$projectId", 'filename' => 'demo.omega.zip', 'expiresAt' => '2027-01-01T00:00:00Z']; }
    public function createImportLink(?string $name = null): array { return ['url' => 'https://omega.test/api/transfers/in', 'expiresAt' => '2027-01-01T00:00:00Z']; }
    public function duplicateProject(string $projectId, ?string $name = null): array
    {
        return ['id' => 'proj-copy', 'name' => $name ?? 'Demo copy'];
    }

    public function deleteProject(string $projectId): array
    {
        return ['status' => 'success'];
    }

    public function getProjectRevision(string $projectId): array
    {
        return ['projectId' => $projectId, 'revision' => 'abc123'];
    }

    public function listAssets(string $projectId): array
    {
        return [
            'projectId' => $projectId,
            'totalAssets' => 2,
            'totalSizeBytes' => 120,
            'folders' => ['Scripts', 'Build'],
            'assets' => [
                [
                    'id' => 'asset-ts',
                    'virtualPath' => 'Scripts/main.ts',
                    'assetType' => 'code',
                    'sha256' => 'sha-ts',
                    'updatedAt' => '2026-12-17T15:00:00.0000000Z',
                ],
                [
                    'id' => 'asset-bundle',
                    'virtualPath' => 'Build/scripts.js',
                    'assetType' => 'code',
                    'sha256' => 'sha-js',
                    'updatedAt' => '2026-12-17T14:00:00.0000000Z',
                ],
            ],
        ];
    }

    public function listTrash(string $projectId): array
    {
        return [];
    }

    public function readAssetText(string $projectId, string $assetId): string
    {
        return "export class Game {}\n";
    }

    public function readAssetBinary(string $projectId, string $assetId): string
    {
        return '';
    }

    public function writeAssetText(string $projectId, string $assetId, string $text, ?string $expectedSha256 = null): array
    {
        if ($expectedSha256 !== null && $expectedSha256 !== 'sha-ts') {
            throw new BackendException('Conflict', 409);
        }

        return ['id' => $assetId, 'sha256' => hash('sha256', $text)];
    }

    public function uploadAsset(string $projectId, string $virtualPath, string $content, ?string $assetType = null, string $onConflict = 'fail'): array
    {
        return ['id' => 'new-asset', 'virtualPath' => $virtualPath, 'sha256' => hash('sha256', $content)];
    }

    public function moveAsset(string $projectId, string $assetId, array $payload): array
    {
        return ['id' => $assetId, ...$payload];
    }

    public function deleteAsset(string $projectId, string $assetId, bool $permanent = false): array
    {
        return ['status' => 'success'];
    }

    public function restoreAsset(string $projectId, string $assetId): array
    {
        return ['id' => $assetId];
    }

    public function getAssetUsages(string $projectId, string $assetId): array
    {
        return [];
    }

    public function createFolder(string $projectId, string $path): array
    {
        return ['path' => $path];
    }

    public function moveFolder(string $projectId, string $from, string $to): array
    {
        return ['path' => $to, 'moved' => 0];
    }

    public function deleteFolder(string $projectId, string $path): array
    {
        return ['status' => 'success', 'trashed' => 0];
    }

    public function listPackages(): array { return []; }
    public function createPackage(array $payload): array { return ['id' => 'pkg-1', ...$payload]; }
    public function publishPackage(string $packageId, array $payload): array { return ['id' => $packageId, 'version' => 2]; }
    public function updatePackage(string $packageId, array $payload): array { return ['id' => $packageId, ...$payload]; }
    public function deletePackage(string $packageId): array { return ['status' => 'success']; }
    public function listInstalledPackages(string $projectId): array { return []; }
    public function installPackage(string $projectId, string $packageId): array { return ['packageId' => $packageId, 'version' => 1, 'added' => 1, 'updated' => 0, 'scripts' => []]; }
}
