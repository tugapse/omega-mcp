<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for the user's Omega asset package library and project installations. */
final class PackageTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return list<array<string, mixed>> */
    #[ReadTool(name: 'package_list', description: 'List all reusable asset packages in the authenticated user\'s library.')]
    public function listPackages(): array
    {
        return $this->backend->listPackages();
    }

    /**
     * @param list<string> $assetIds
     * @return array<string, mixed>
     */
    #[EditTool(name: 'package_create', description: 'Create a new library package from one or more assets in a project.')]
    public function createPackage(
        string $projectId,
        array $assetIds,
        string $name,
        ?string $description = null,
    ): array {
        $payload = [
            'projectId' => $projectId,
            'assetIds' => array_values($assetIds),
            'name' => $name,
        ];
        if ($description !== null) {
            $payload['description'] = $description;
        }

        return $this->backend->createPackage($payload);
    }

    /**
     * @param list<string> $assetIds
     * @return array<string, mixed>
     */
    #[EditTool(name: 'package_publish', description: 'Publish a new version of an existing library package from project assets.')]
    public function publishPackage(
        string $packageId,
        string $projectId,
        array $assetIds,
        ?string $description = null,
    ): array {
        $payload = [
            'projectId' => $projectId,
            'assetIds' => array_values($assetIds),
        ];
        if ($description !== null) {
            $payload['description'] = $description;
        }

        return $this->backend->publishPackage($packageId, $payload);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'package_update', description: 'Update a library package\'s name and/or description.')]
    public function updatePackage(string $packageId, ?string $name = null, ?string $description = null): array
    {
        $payload = [];
        if ($name !== null) {
            $payload['name'] = $name;
        }
        if ($description !== null) {
            $payload['description'] = $description;
        }

        return $this->backend->updatePackage($packageId, $payload);
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'package_delete', description: 'Delete a package from the user\'s library (requires confirm=true).')]
    public function deletePackage(string $packageId, bool $confirm = false): array
    {
        if (!$confirm) {
            throw new \InvalidArgumentException('Deleting a package requires confirm=true.');
        }

        return $this->backend->deletePackage($packageId);
    }

    /** @return list<array<string, mixed>> */
    #[ReadTool(name: 'package_installed', description: 'List packages installed in a project and their installed versions.')]
    public function listInstalledPackages(string $projectId): array
    {
        return $this->backend->listInstalledPackages($projectId);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'package_install', description: 'Install or update a library package into a project.')]
    public function installPackage(string $projectId, string $packageId): array
    {
        return $this->backend->installPackage($projectId, $packageId);
    }
}
