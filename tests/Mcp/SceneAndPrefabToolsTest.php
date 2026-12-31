<?php

namespace Omega\Mcp\Tests\Mcp;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SceneAndPrefabToolsTest extends WebTestCase
{
    public function testSceneEntityBehaviourAndPrefabToolsWorkOverMcpHttp(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        $store = new StatefulMemoryBackend();
        static::getContainer()->set(OmegaBackendInterface::class, $store);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_AUTHORIZATION' => 'Bearer omg_pat_phase2',
        ];

        $call = static function (int $id, string $method, array $params) use ($client, $headers): array {
            $client->request('POST', '/mcp', [], [], $headers, json_encode([
                'jsonrpc' => '2.0',
                'id' => $id,
                'method' => $method,
                'params' => $params,
            ]));
            self::assertResponseIsSuccessful();

            return json_decode((string) $client->getResponse()->getContent(), true);
        };

        // 1. Create scene
        $created = $call(1, 'tools/call', [
            'name' => 'scene_create',
            'arguments' => ['projectId' => 'proj-1', 'name' => 'Level1'],
        ]);
        self::assertFalse($created['result']['isError'] ?? false);
        $sceneData = json_decode($created['result']['content'][0]['text'], true);
        $sceneId = $sceneData['asset']['id'];

        // 2. Add a primitive cube with dynamic rigid body
        $prim = $call(2, 'tools/call', [
            'name' => 'entity_create_primitive',
            'arguments' => [
                'projectId' => 'proj-1',
                'sceneAssetId' => $sceneId,
                'primitive' => 'cube',
                'name' => 'PlayerCube',
                'position' => [0, 2, 0],
                'rigidBodyType' => 'dynamic',
            ],
        ]);
        self::assertFalse($prim['result']['isError'] ?? false);
        $cube = json_decode($prim['result']['content'][0]['text'], true)['entity'];
        self::assertSame('PlayerCube', $cube['name']);

        // 3. Extract prefab and instantiate it back
        $prefabRes = $call(3, 'tools/call', [
            'name' => 'prefab_create_from_entity',
            'arguments' => [
                'projectId' => 'proj-1',
                'sceneAssetId' => $sceneId,
                'entity' => $cube['uuid'],
                'prefabName' => 'Crate',
            ],
        ]);
        self::assertFalse($prefabRes['result']['isError'] ?? false);
        $prefabId = json_decode($prefabRes['result']['content'][0]['text'], true)['asset']['id'];

        $inst = $call(4, 'tools/call', [
            'name' => 'prefab_instantiate',
            'arguments' => [
                'projectId' => 'proj-1',
                'sceneAssetId' => $sceneId,
                'prefabAssetId' => $prefabId,
                'position' => [4, 0, 0],
                'name' => 'Crate_2',
            ],
        ]);
        self::assertFalse($inst['result']['isError'] ?? false);

        // 4. Validate scene
        $val = $call(5, 'tools/call', [
            'name' => 'scene_validate',
            'arguments' => ['projectId' => 'proj-1', 'sceneAssetId' => $sceneId],
        ]);
        $valBody = json_decode($val['result']['content'][0]['text'], true);
        self::assertTrue($valBody['valid']);

        // 5. Read omega://docs/behaviours resource
        $docs = $call(6, 'resources/read', ['uri' => 'omega://docs/behaviours']);
        $catalog = json_decode($docs['result']['contents'][0]['text'], true);
        self::assertContains('RigidBodyBehaviour', $catalog['builtinBehaviours']);
        self::assertContains('cube', $catalog['primitives']);
    }
}

final class StatefulMemoryBackend implements OmegaBackendInterface
{
    /** @var array<string, array{meta: array<string, mixed>, content: string}> */
    private array $assets = [];
    private int $seq = 1;

    public function listTemplates(): array { return []; }
    public function listProjects(): array { return [['id' => 'proj-1', 'name' => 'Demo']]; }
    public function getProject(string $projectId): array { return ['id' => $projectId, 'name' => 'Demo']; }
    public function createProject(array $payload): array { return ['id' => 'proj-1', ...$payload]; }
    public function updateProject(string $projectId, array $payload): array { return ['id' => $projectId, ...$payload]; }
    public function createExportLink(string $projectId): array { return ['url' => "https://omega.test/api/transfers/$projectId", 'filename' => 'demo.omega.zip', 'expiresAt' => '2027-01-01T00:00:00Z']; }
    public function createImportLink(?string $name = null): array { return ['url' => 'https://omega.test/api/transfers/in', 'expiresAt' => '2027-01-01T00:00:00Z']; }
    public function duplicateProject(string $projectId, ?string $name = null): array { return ['id' => 'proj-copy']; }
    public function deleteProject(string $projectId): array { return ['status' => 'success']; }
    public function getProjectRevision(string $projectId): array { return ['projectId' => $projectId, 'revision' => 'r1']; }
    public function listTrash(string $projectId): array { return []; }
    public function moveAsset(string $projectId, string $assetId, array $payload): array { return ['id' => $assetId]; }
    public function deleteAsset(string $projectId, string $assetId, bool $permanent = false): array { return ['status' => 'success']; }
    public function restoreAsset(string $projectId, string $assetId): array { return ['id' => $assetId]; }
    public function getAssetUsages(string $projectId, string $assetId): array { return []; }
    public function createFolder(string $projectId, string $path): array { return ['path' => $path]; }
    public function moveFolder(string $projectId, string $from, string $to): array { return ['path' => $to, 'moved' => 0]; }
    public function deleteFolder(string $projectId, string $path): array { return ['status' => 'success', 'trashed' => 0]; }

    public function listAssets(string $projectId): array
    {
        return [
            'projectId' => $projectId,
            'totalAssets' => count($this->assets),
            'totalSizeBytes' => 0,
            'folders' => ['Scenes', 'Prefabs'],
            'assets' => array_values(array_map(static fn (array $row) => $row['meta'], $this->assets)),
        ];
    }

    public function readAssetText(string $projectId, string $assetId): string
    {
        return $this->assets[$assetId]['content'];
    }

    public function readAssetBinary(string $projectId, string $assetId): string
    {
        return $this->assets[$assetId]['content'];
    }

    public function writeAssetText(string $projectId, string $assetId, string $text, ?string $expectedSha256 = null): array
    {
        $sha = hash('sha256', $text);
        $this->assets[$assetId]['content'] = $text;
        $this->assets[$assetId]['meta']['sha256'] = $sha;

        return $this->assets[$assetId]['meta'];
    }

    public function uploadAsset(string $projectId, string $virtualPath, string $content, ?string $assetType = null, string $onConflict = 'fail'): array
    {
        $id = sprintf('00000000-0000-4000-8000-%012d', $this->seq++);
        $meta = [
            'id' => $id,
            'virtualPath' => $virtualPath,
            'assetType' => $assetType ?? 'text',
            'sha256' => hash('sha256', $content),
        ];
        $this->assets[$id] = ['meta' => $meta, 'content' => $content];

        return $meta;
    }

    public function listPackages(): array { return []; }
    public function createPackage(array $payload): array { return $payload; }
    public function publishPackage(string $packageId, array $payload): array { return ['id' => $packageId, ...$payload]; }
    public function updatePackage(string $packageId, array $payload): array { return ['id' => $packageId, ...$payload]; }
    public function deletePackage(string $packageId): array { return ['status' => 'success']; }
    public function listInstalledPackages(string $projectId): array { return []; }
    public function installPackage(string $projectId, string $packageId): array { return ['packageId' => $packageId]; }
}
