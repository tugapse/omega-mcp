<?php

namespace Omega\Mcp\Backend;

/**
 * Abstraction over Omega project/asset storage (implemented by HttpApiBackend).
 */
interface OmegaBackendInterface
{
    /** @return list<array<string, mixed>> */
    public function listTemplates(): array;

    /** @return list<array<string, mixed>> */
    public function listProjects(): array;

    /** @return array<string, mixed> */
    public function getProject(string $projectId): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createProject(array $payload): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateProject(string $projectId, array $payload): array;

    /** @return array<string, mixed> */
    public function duplicateProject(string $projectId, ?string $name = null): array;

    /** @return array<string, mixed> */
    public function deleteProject(string $projectId): array;

    /**
     * A link to download the project as a zip: it works once, for a few minutes, and needs no token.
     *
     * @return array{url: string, filename: string, expiresAt: string}
     */
    public function createExportLink(string $projectId): array;

    /**
     * A link to send such a zip to (multipart/form-data, field "file"), which makes a new project.
     *
     * @return array{url: string, expiresAt: string}
     */
    public function createImportLink(?string $name = null): array;

    /** @return array<string, mixed> */
    public function getProjectRevision(string $projectId): array;

    /** @return array{projectId: string, totalAssets: int, totalSizeBytes: int, assets: list<array<string, mixed>>, folders: list<string>} */
    public function listAssets(string $projectId): array;

    /** @return list<array<string, mixed>> */
    public function listTrash(string $projectId): array;

    public function readAssetText(string $projectId, string $assetId): string;

    public function readAssetBinary(string $projectId, string $assetId): string;

    /** @return array<string, mixed> */
    public function writeAssetText(string $projectId, string $assetId, string $text, ?string $expectedSha256 = null): array;

    /** @return array<string, mixed> */
    public function uploadAsset(
        string $projectId,
        string $virtualPath,
        string $content,
        ?string $assetType = null,
        string $onConflict = 'fail',
    ): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function moveAsset(string $projectId, string $assetId, array $payload): array;

    /** @return array<string, mixed> */
    public function deleteAsset(string $projectId, string $assetId, bool $permanent = false): array;

    /** @return array<string, mixed> */
    public function restoreAsset(string $projectId, string $assetId): array;

    /** @return list<array<string, mixed>> */
    public function getAssetUsages(string $projectId, string $assetId): array;

    /** @return array<string, mixed> */
    public function createFolder(string $projectId, string $path): array;

    /** @return array<string, mixed> */
    public function moveFolder(string $projectId, string $from, string $to): array;

    /** @return array<string, mixed> */
    public function deleteFolder(string $projectId, string $path): array;

    /** @return list<array<string, mixed>> */
    public function listPackages(): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPackage(array $payload): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function publishPackage(string $packageId, array $payload): array;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updatePackage(string $packageId, array $payload): array;

    /** @return array<string, mixed> */
    public function deletePackage(string $packageId): array;

    /** @return list<array<string, mixed>> */
    public function listInstalledPackages(string $projectId): array;

    /** @return array<string, mixed> */
    public function installPackage(string $projectId, string $packageId): array;
}
