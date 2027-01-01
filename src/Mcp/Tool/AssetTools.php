<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Asset\TextAssetGuard;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;
use Omega\Mcp\Mcp\Page;

/** MCP tools for Omega project assets, folders, trash, and references. */
final class AssetTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'asset_list', description: 'List assets and folders in a project. Optional filters: type, dir, search substring, includeTrash. In a big project pass compact=true (id, path, type and size only) and limit; nextOffset in the answer is the offset of the next part.')]
    public function listAssets(
        string $projectId,
        ?string $type = null,
        ?string $dir = null,
        ?string $search = null,
        bool $includeTrash = false,
        bool $compact = false,
        ?int $limit = null,
        int $offset = 0,
    ): array {
        $index = $this->backend->listAssets($projectId);
        $assets = $index['assets'];

        if ($type !== null && $type !== '') {
            $assets = array_filter($assets, static fn (array $a) => ($a['assetType'] ?? null) === $type);
        }
        if ($dir !== null && $dir !== '') {
            $prefix = trim($dir, '/').'/';
            $assets = array_filter($assets, static fn (array $a) => str_starts_with((string) ($a['virtualPath'] ?? ''), $prefix));
        }
        if ($search !== null && $search !== '') {
            $needle = strtolower($search);
            $assets = array_filter($assets, static fn (array $a) => str_contains(strtolower((string) ($a['virtualPath'] ?? '')), $needle));
        }

        $page = Page::of(array_values($assets), $limit, $offset);
        $result = [
            'projectId' => $index['projectId'],
            'totalAssets' => count($assets),
            'folders' => $index['folders'],
            'assets' => $compact ? Page::compactAssets($page['items']) : $page['items'],
            ...$page['next'],
        ];

        if ($includeTrash) {
            $result['trash'] = $this->backend->listTrash($projectId);
        }

        return $result;
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'asset_read_text', description: 'Read text content of a project asset by assetId or virtualPath. Optional 1-based startLine/endLine slicing.')]
    public function readAssetText(
        string $projectId,
        ?string $assetId = null,
        ?string $virtualPath = null,
        ?int $startLine = null,
        ?int $endLine = null,
    ): array {
        $asset = $this->resolveAsset($projectId, $assetId, $virtualPath);
        $content = $this->backend->readAssetText($projectId, $asset['id']);

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [''];
        $totalLines = count($lines);
        if ($startLine !== null || $endLine !== null) {
            $from = max(1, $startLine ?? 1);
            $to = min($totalLines, $endLine ?? $totalLines);
            $content = implode("\n", array_slice($lines, $from - 1, max(0, $to - $from + 1)));
        }

        return [
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'assetType' => $asset['assetType'],
            'sha256' => $asset['sha256'] ?? null,
            'totalLines' => $totalLines,
            'content' => $content,
        ];
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'asset_write_text', description: 'Create or update a text asset by assetId or virtualPath. Pass expectedSha256 when updating to prevent overwriting concurrent edits.')]
    public function writeAssetText(
        string $projectId,
        string $text,
        ?string $assetId = null,
        ?string $virtualPath = null,
        ?string $assetType = null,
        ?string $expectedSha256 = null,
    ): array {
        if ($assetId !== null && $assetId !== '') {
            TextAssetGuard::check((string) $this->resolveAsset($projectId, $assetId, null)['virtualPath'], $text);

            return $this->backend->writeAssetText($projectId, $assetId, $text, $expectedSha256);
        }
        if ($virtualPath === null || trim($virtualPath) === '') {
            throw new \InvalidArgumentException('Either assetId or virtualPath must be provided.');
        }

        TextAssetGuard::check($virtualPath, $text);

        $existing = $this->findByPath($projectId, $virtualPath);
        if ($existing !== null) {
            return $this->backend->writeAssetText($projectId, $existing['id'], $text, $expectedSha256);
        }

        return $this->backend->uploadAsset($projectId, $virtualPath, $text, $assetType, 'fail');
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'asset_upload_base64', description: 'Upload a binary asset encoded as base64 to virtualPath. onConflict: "fail" (default), "rename", or "replace".')]
    public function uploadAssetBase64(
        string $projectId,
        string $virtualPath,
        string $base64Content,
        ?string $assetType = null,
        string $onConflict = 'fail',
    ): array {
        $bytes = base64_decode($base64Content, true);
        if ($bytes === false || $bytes === '') {
            throw new \InvalidArgumentException('Invalid or empty base64Content.');
        }

        return $this->backend->uploadAsset($projectId, $virtualPath, $bytes, $assetType, $onConflict);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'asset_move', description: 'Move, rename, or retype an asset. onConflict: "fail" (default) or "rename".')]
    public function moveAsset(
        string $projectId,
        string $assetId,
        ?string $virtualPath = null,
        ?string $assetType = null,
        string $onConflict = 'fail',
    ): array {
        $payload = ['onConflict' => $onConflict];
        if ($virtualPath !== null) {
            $payload['virtualPath'] = $virtualPath;
        }
        if ($assetType !== null) {
            $payload['assetType'] = $assetType;
        }

        return $this->backend->moveAsset($projectId, $assetId, $payload);
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'asset_delete', description: 'Move an asset to trash, or permanently delete it if permanent=true and confirm=true.')]
    public function deleteAsset(string $projectId, string $assetId, bool $permanent = false, bool $confirm = false): array
    {
        if ($permanent && !$confirm) {
            throw new \InvalidArgumentException('Permanent asset deletion requires confirm=true.');
        }

        return $this->backend->deleteAsset($projectId, $assetId, $permanent);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'asset_restore', description: 'Restore a trashed asset back to its original path.')]
    public function restoreAsset(string $projectId, string $assetId): array
    {
        return $this->backend->restoreAsset($projectId, $assetId);
    }

    /** @return list<array<string, mixed>> */
    #[ReadTool(name: 'asset_usages', description: 'Find all text assets in the project referencing asset://<assetId>.')]
    public function getAssetUsages(string $projectId, string $assetId): array
    {
        return $this->backend->getAssetUsages($projectId, $assetId);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'folder_create', description: 'Create an explicit folder in the project.')]
    public function createFolder(string $projectId, string $path): array
    {
        return $this->backend->createFolder($projectId, $path);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'folder_move', description: 'Move or rename a folder and all assets inside it.')]
    public function moveFolder(string $projectId, string $from, string $to): array
    {
        return $this->backend->moveFolder($projectId, $from, $to);
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'folder_delete', description: 'Delete a folder and move its contained assets to trash.')]
    public function deleteFolder(string $projectId, string $path): array
    {
        return $this->backend->deleteFolder($projectId, $path);
    }

    /** @return array<string, mixed> */
    private function resolveAsset(string $projectId, ?string $assetId, ?string $virtualPath): array
    {
        $index = $this->backend->listAssets($projectId);
        foreach ($index['assets'] as $asset) {
            if ($assetId !== null && $assetId !== '' && ($asset['id'] ?? null) === $assetId) {
                return $asset;
            }
            if ($virtualPath !== null && $virtualPath !== '' && ($asset['virtualPath'] ?? null) === ltrim($virtualPath, '/')) {
                return $asset;
            }
        }

        throw new \InvalidArgumentException(($assetId ?? '') === '' && ($virtualPath ?? '') === ''
            ? 'Either assetId or virtualPath must be provided.'
            : sprintf("Asset '%s' not found in project. asset_list finds assets by name.", ($assetId ?? '') !== '' ? $assetId : $virtualPath));
    }

    /** @return array<string, mixed>|null */
    private function findByPath(string $projectId, string $virtualPath): ?array
    {
        $normalized = ltrim($virtualPath, '/');
        $index = $this->backend->listAssets($projectId);
        foreach ($index['assets'] as $asset) {
            if (($asset['virtualPath'] ?? null) === $normalized) {
                return $asset;
            }
        }

        return null;
    }
}
