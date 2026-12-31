<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Cubemap\CubemapDocument;
use Omega\Mcp\Domain\Project\ProjectSettingsDocument;
use Omega\Mcp\Domain\Quality\QualityProfilesDocument;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Project.project settings, .quality profiles, and .cubemap assets. */
final class ProjectConfigTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'project_settings_read', description: 'Read Settings/Project.project (dimension 2d/3d, sortingLayers, physics, input action maps, loading screen).')]
    public function readProjectSettings(string $projectId, ?string $virtualPath = null): array
    {
        $asset = $this->findByExtensionOrPath($projectId, 'project', $virtualPath);
        if ($asset === null) {
            return [
                'exists' => false,
                'virtualPath' => $virtualPath ?? ProjectSettingsDocument::DEFAULT_PATH,
                'document' => ProjectSettingsDocument::create()->raw(),
            ];
        }

        $doc = ProjectSettingsDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));

        return [
            'exists' => true,
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'sha256' => $asset['sha256'] ?? null,
            'document' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    #[EditTool(name: 'project_settings_update', description: 'Create or patch Settings/Project.project (dimension, sortingLayers, physics, input, loading screen).')]
    public function updateProjectSettings(
        string $projectId,
        array $patch,
        ?string $virtualPath = null,
        ?string $expectedSha256 = null,
    ): array {
        $asset = $this->findByExtensionOrPath($projectId, 'project', $virtualPath);
        if ($asset === null) {
            $path = $virtualPath !== null && $virtualPath !== '' ? ltrim($virtualPath, '/') : ProjectSettingsDocument::DEFAULT_PATH;
            $doc = ProjectSettingsDocument::create($patch);
            $saved = $this->backend->uploadAsset($projectId, $path, $doc->toJson(), 'project', 'fail');

            return ['asset' => $saved, 'document' => $doc->raw()];
        }

        $doc = ProjectSettingsDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));
        $doc->update($patch);
        $saved = $this->backend->writeAssetText($projectId, $asset['id'], $doc->toJson(), $expectedSha256);

        return ['asset' => $saved, 'document' => $doc->raw()];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'quality_profiles_read', description: 'Read the project .quality profiles document (Settings/Quality.quality or custom path).')]
    public function readQualityProfiles(string $projectId, ?string $virtualPath = null): array
    {
        $asset = $this->findByExtensionOrPath($projectId, 'quality', $virtualPath);
        if ($asset === null) {
            return [
                'exists' => false,
                'virtualPath' => $virtualPath ?? QualityProfilesDocument::DEFAULT_PATH,
                'document' => QualityProfilesDocument::create()->raw(),
            ];
        }

        $doc = QualityProfilesDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));

        return [
            'exists' => true,
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'sha256' => $asset['sha256'] ?? null,
            'document' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    #[EditTool(name: 'quality_profiles_update', description: 'Create or update the project .quality profiles document.')]
    public function updateQualityProfiles(
        string $projectId,
        array $patch,
        ?string $virtualPath = null,
        ?string $expectedSha256 = null,
    ): array {
        $asset = $this->findByExtensionOrPath($projectId, 'quality', $virtualPath);
        if ($asset === null) {
            $path = $virtualPath !== null && $virtualPath !== '' ? ltrim($virtualPath, '/') : QualityProfilesDocument::DEFAULT_PATH;
            $doc = QualityProfilesDocument::create($patch);
            $saved = $this->backend->uploadAsset($projectId, $path, $doc->toJson(), 'quality', 'fail');

            return ['asset' => $saved, 'document' => $doc->raw()];
        }

        $doc = QualityProfilesDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));
        $doc->update($patch);
        $saved = $this->backend->writeAssetText($projectId, $asset['id'], $doc->toJson(), $expectedSha256);

        return ['asset' => $saved, 'document' => $doc->raw()];
    }

    /**
     * @param array<string, string> $sides map of front/right/back/left/top/bottom -> asset://... URI
     * @return array<string, mixed>
     */
    #[EditTool(name: 'cubemap_create', description: 'Create a .cubemap asset (omega.cubemap v1) with canonical sides: front (-Z), right (+X), back (+Z), left (-X), top (+Y), bottom (-Y).')]
    public function createCubemap(
        string $projectId,
        string $virtualPath,
        array $sides = [],
    ): array {
        $clean = ltrim(str_replace('\\', '/', trim($virtualPath)), '/');
        if (!str_ends_with(strtolower($clean), '.cubemap')) {
            $clean .= '.cubemap';
        }
        $doc = CubemapDocument::create($sides);
        $created = $this->backend->uploadAsset($projectId, $clean, $doc->toJson(), 'cubemap', 'fail');

        return ['asset' => $created, 'document' => $doc->raw()];
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'cubemap_read', description: 'Read a .cubemap asset by assetId or virtualPath.')]
    public function readCubemap(string $projectId, ?string $assetId = null, ?string $virtualPath = null): array
    {
        $asset = $this->resolveAsset($projectId, $assetId, $virtualPath);
        $doc = CubemapDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));

        return [
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'sha256' => $asset['sha256'] ?? null,
            'document' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, string> $sides
     * @return array<string, mixed>
     */
    #[EditTool(name: 'cubemap_update', description: 'Update one or more sides (front, right, back, left, top, bottom) of an existing .cubemap asset.')]
    public function updateCubemap(
        string $projectId,
        array $sides,
        ?string $assetId = null,
        ?string $virtualPath = null,
        ?string $expectedSha256 = null,
    ): array {
        $asset = $this->resolveAsset($projectId, $assetId, $virtualPath);
        $doc = CubemapDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));
        $doc->updateSides($sides);
        $saved = $this->backend->writeAssetText($projectId, $asset['id'], $doc->toJson(), $expectedSha256);

        return ['asset' => $saved, 'document' => $doc->raw()];
    }

    /** @return array<string, mixed>|null */
    private function findByExtensionOrPath(string $projectId, string $extension, ?string $virtualPath): ?array
    {
        $index = $this->backend->listAssets($projectId);
        $wanted = $virtualPath !== null && $virtualPath !== '' ? ltrim($virtualPath, '/') : null;
        $matches = [];

        foreach ($index['assets'] as $asset) {
            $path = (string) ($asset['virtualPath'] ?? '');
            if ($wanted !== null && $path === $wanted) {
                return $asset;
            }
            if ($wanted === null && str_ends_with(strtolower($path), '.'.$extension)) {
                $matches[] = $asset;
            }
        }

        if ($matches === []) {
            return null;
        }
        usort($matches, static fn (array $a, array $b) => strcmp((string) ($a['virtualPath'] ?? ''), (string) ($b['virtualPath'] ?? '')));

        return $matches[0];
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

        throw new \InvalidArgumentException('Asset not found in project.');
    }
}
