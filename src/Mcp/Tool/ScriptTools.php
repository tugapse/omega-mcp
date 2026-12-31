<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Script\ScriptPathHelper;
use Omega\Mcp\Domain\Script\ScriptTemplates;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;
use Omega\Mcp\Mcp\Page;

/** MCP tools for Omega TypeScript scripts under Scripts/ and Build/scripts.js status. */
final class ScriptTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'script_list', description: 'List all TypeScript scripts under Scripts/ and Packages/ and report whether Build/scripts.js exists or is stale. compact=true answers only id, path, type and size of each; limit and offset give a part of the list.')]
    public function listScripts(string $projectId, bool $compact = false, ?int $limit = null, int $offset = 0): array
    {
        $index = $this->backend->listAssets($projectId);
        $scripts = [];
        $bundle = null;
        $latestScriptUpdatedAt = null;

        foreach ($index['assets'] as $asset) {
            $path = (string) ($asset['virtualPath'] ?? '');
            if ($path === ScriptPathHelper::BUNDLE_PATH) {
                $bundle = $asset;
                continue;
            }
            if (ScriptPathHelper::isProjectScript($path)) {
                $scripts[] = $asset;
                $updated = (string) ($asset['updatedAt'] ?? '');
                if ($latestScriptUpdatedAt === null || strcmp($updated, $latestScriptUpdatedAt) > 0) {
                    $latestScriptUpdatedAt = $updated;
                }
            }
        }

        $bundleUpdatedAt = $bundle !== null ? (string) ($bundle['updatedAt'] ?? '') : null;
        $stale = $scripts !== [] && ($bundleUpdatedAt === null || ($latestScriptUpdatedAt !== null && strcmp($latestScriptUpdatedAt, $bundleUpdatedAt) > 0));

        $page = Page::of($scripts, $limit, $offset);

        return [
            'projectId' => $projectId,
            'totalScripts' => count($scripts),
            'scripts' => $compact ? Page::compactAssets($page['items']) : $page['items'],
            ...$page['next'],
            'bundle' => [
                'path' => ScriptPathHelper::BUNDLE_PATH,
                'exists' => $bundle !== null,
                'updatedAt' => $bundleUpdatedAt,
                'stale' => $stale,
                'note' => $stale ? 'Build/scripts.js is out of date and will be recompiled automatically by Omega Editor on open/reload/Play.' : null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'script_read', description: 'Read a TypeScript script under Scripts/ or Packages/ (e.g., "main.ts", "Scripts/player/Controller.ts", or "Packages/kit/Helper.ts").')]
    public function readScript(string $projectId, string $path): array
    {
        $virtualPath = ScriptPathHelper::normalize($path);
        $asset = $this->findScript($projectId, $virtualPath);
        if ($asset === null) {
            throw new \InvalidArgumentException("Script '$virtualPath' not found.");
        }

        return [
            'id' => $asset['id'],
            'virtualPath' => $virtualPath,
            'sha256' => $asset['sha256'] ?? null,
            'content' => $this->backend->readAssetText($projectId, $asset['id']),
        ];
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'script_create', description: 'Create a TypeScript script under Scripts/ using a template ("behaviour", "game", "class") or custom source code.')]
    public function createScript(
        string $projectId,
        string $path,
        string $template = 'behaviour',
        ?string $content = null,
    ): array {
        $virtualPath = ScriptPathHelper::normalize($path);
        $className = ScriptPathHelper::deriveClassName($virtualPath);
        $source = $content ?? ScriptTemplates::render($template, $className);

        $created = $this->backend->uploadAsset($projectId, $virtualPath, $source, 'code', 'fail');

        return [
            ...$created,
            'bundleStale' => true,
            'note' => 'Script saved. Omega Editor will recompile Build/scripts.js on open/reload/Play.',
        ];
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'script_write', description: 'Update an existing TypeScript script under Scripts/. Pass expectedSha256 to prevent concurrent overwrites.')]
    public function writeScript(
        string $projectId,
        string $path,
        string $content,
        ?string $expectedSha256 = null,
    ): array {
        $virtualPath = ScriptPathHelper::normalize($path);
        $asset = $this->findScript($projectId, $virtualPath);
        if ($asset === null) {
            throw new \InvalidArgumentException("Script '$virtualPath' not found. Use script_create to create a new script.");
        }

        $updated = $this->backend->writeAssetText($projectId, $asset['id'], $content, $expectedSha256);

        return [
            ...$updated,
            'bundleStale' => true,
            'note' => 'Script updated. Omega Editor will recompile Build/scripts.js on open/reload/Play.',
        ];
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'script_delete', description: 'Move a TypeScript script under Scripts/ to trash.')]
    public function deleteScript(string $projectId, string $path): array
    {
        $virtualPath = ScriptPathHelper::normalize($path);
        $asset = $this->findScript($projectId, $virtualPath);
        if ($asset === null) {
            throw new \InvalidArgumentException("Script '$virtualPath' not found.");
        }

        return $this->backend->deleteAsset($projectId, $asset['id'], false);
    }

    /** @return array<string, mixed>|null */
    private function findScript(string $projectId, string $virtualPath): ?array
    {
        $index = $this->backend->listAssets($projectId);
        foreach ($index['assets'] as $asset) {
            if (($asset['virtualPath'] ?? null) === $virtualPath) {
                return $asset;
            }
        }

        return null;
    }
}
