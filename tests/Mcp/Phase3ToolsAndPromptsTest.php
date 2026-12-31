<?php

namespace Omega\Mcp\Tests\Mcp;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class Phase3ToolsAndPromptsTest extends WebTestCase
{
    public function testPhase3ToolsAndPromptsAreDiscoverableAndCallable(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        $store = new Phase3MemoryBackend();
        static::getContainer()->set(OmegaBackendInterface::class, $store);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_AUTHORIZATION' => 'Bearer omg_pat_phase3',
        ];

        $rpc = static function (int $id, string $method, array $params) use ($client, $headers): array {
            $client->request('POST', '/mcp', [], [], $headers, json_encode([
                'jsonrpc' => '2.0',
                'id' => $id,
                'method' => $method,
                'params' => $params === [] ? new \stdClass() : $params,
            ]));
            self::assertResponseIsSuccessful();

            return json_decode((string) $client->getResponse()->getContent(), true);
        };

        // 1. tools/list includes terrain, prop, audio, and build tools
        $tools = array_column($rpc(1, 'tools/list', [])['result']['tools'], 'name');
        foreach (['terrain_inspect', 'relief_recipe_create', 'prop_recipe_create', 'prop_bin_inspect', 'sound_settings_update', 'build_closure_preview', 'asset_audit_references'] as $expected) {
            self::assertContains($expected, $tools);
        }

        // 2. prompts/list + prompts/get
        $prompts = array_column($rpc(2, 'prompts/list', [])['result']['prompts'], 'name');
        self::assertContains('write_omega_behaviour', $prompts);
        self::assertContains('build_scene_from_brief', $prompts);
        self::assertContains('audit_omega_project', $prompts);

        $prompt = $rpc(3, 'prompts/get', [
            'name' => 'write_omega_behaviour',
            'arguments' => ['className' => 'DoorOpener', 'goal' => 'Open doors when player approaches'],
        ]);
        self::assertStringContainsString('DoorOpener', $prompt['result']['messages'][0]['content']['text']);

        // 3. sound_settings_update + build_settings_update
        $sound = $rpc(4, 'tools/call', [
            'name' => 'sound_settings_update',
            'arguments' => ['projectId' => 'proj-1', 'settings' => ['master' => 0.85, 'maxVoices' => 48]],
        ]);
        self::assertFalse($sound['result']['isError'] ?? false);
        $soundBody = json_decode($sound['result']['content'][0]['text'], true);
        self::assertSame(0.85, $soundBody['settings']['master']);
        self::assertSame(48, $soundBody['settings']['maxVoices']);
    }
}

final class Phase3MemoryBackend implements OmegaBackendInterface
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
            'folders' => ['Build', 'Props', 'Terrain'],
            'assets' => array_values(array_map(static fn (array $r) => $r['meta'], $this->assets)),
        ];
    }

    public function readAssetText(string $projectId, string $assetId): string { return $this->assets[$assetId]['content']; }
    public function readAssetBinary(string $projectId, string $assetId): string { return $this->assets[$assetId]['content']; }

    public function writeAssetText(string $projectId, string $assetId, string $text, ?string $expectedSha256 = null): array
    {
        $this->assets[$assetId]['content'] = $text;
        $this->assets[$assetId]['meta']['sha256'] = hash('sha256', $text);

        return $this->assets[$assetId]['meta'];
    }

    public function uploadAsset(string $projectId, string $virtualPath, string $content, ?string $assetType = null, string $onConflict = 'fail'): array
    {
        $id = sprintf('10000000-0000-4000-8000-%012d', $this->seq++);
        $meta = ['id' => $id, 'virtualPath' => $virtualPath, 'assetType' => $assetType ?? 'text', 'sha256' => hash('sha256', $content)];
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
