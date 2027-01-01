<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Mcp\Attribute\DestructiveTool;
use Omega\Mcp\Mcp\Attribute\EditTool;
use Omega\Mcp\Mcp\Attribute\ReadTool;

/** MCP tools for Omega projects and project templates. */
final class ProjectTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return list<array<string, mixed>> */
    #[ReadTool(name: 'template_list', description: 'List the project templates of this server, with the id that project_create takes.')]
    public function listTemplates(): array
    {
        return $this->backend->listTemplates();
    }

    /** @return list<array<string, mixed>> */
    #[ReadTool(name: 'project_list', description: 'List projects owned by the authenticated user. Optionally filter by status ("active" or "archived").')]
    public function listProjects(?string $status = null): array
    {
        $projects = $this->backend->listProjects();
        if ($status !== null && $status !== '') {
            $projects = array_values(array_filter($projects, static fn (array $p) => ($p['status'] ?? null) === $status));
        }

        return $projects;
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'project_get', description: 'Get full metadata, settings, startScene, and stats for a project.')]
    public function getProject(string $projectId): array
    {
        return $this->backend->getProject($projectId);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'project_create', description: 'Create a new Omega project, optionally from a template: an id from template_list.')]
    public function createProject(
        string $name,
        ?string $description = null,
        ?string $template = null,
        ?string $version = null,
        ?string $environment = null,
    ): array {
        $payload = ['name' => $name];
        if ($description !== null) {
            $payload['description'] = $description;
        }
        if ($template !== null) {
            $payload['template'] = $template;
        }
        $settings = array_filter(['version' => $version, 'environment' => $environment], static fn ($v) => $v !== null);
        if ($settings !== []) {
            $payload['settings'] = $settings;
        }

        return $this->backend->createProject($payload);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'project_update', description: 'Update project metadata, status ("active"|"archived"), version, environment, or startScene UUID (pass empty string to clear startScene).')]
    public function updateProject(
        string $projectId,
        ?string $name = null,
        ?string $description = null,
        ?string $status = null,
        ?string $startScene = null,
        ?string $version = null,
        ?string $environment = null,
    ): array {
        $payload = [];
        if ($name !== null) {
            $payload['name'] = $name;
        }
        if ($description !== null) {
            $payload['description'] = $description;
        }
        if ($status !== null) {
            $payload['status'] = $status;
        }
        $settings = [];
        if ($version !== null) {
            $settings['version'] = $version;
        }
        if ($environment !== null) {
            $settings['environment'] = $environment;
        }
        if ($startScene !== null) {
            $settings['startScene'] = $startScene === '' ? null : $startScene;
        }
        if ($settings !== []) {
            $payload['settings'] = $settings;
        }

        return $this->backend->updateProject($projectId, $payload);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'project_duplicate', description: 'Duplicate a project with fresh UUIDs and rewritten asset:// references.')]
    public function duplicateProject(string $projectId, ?string $name = null): array
    {
        return $this->backend->duplicateProject($projectId, $name);
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'project_export', description: 'Export a whole project (scenes, scripts, all files) as a zip. Returns a link and the shell command that downloads it: run the command, the zip does not pass through this server\'s answers. The link works once and expires in a few minutes. Send the zip to project_import, on this or on another Omega server.')]
    public function exportProject(string $projectId): array
    {
        $link = $this->backend->createExportLink($projectId);

        return [...$link, 'command' => sprintf('curl --fail-with-body -o %s %s', escapeshellarg($link['filename']), escapeshellarg($link['url']))];
    }

    /** @return array<string, mixed> */
    #[EditTool(name: 'project_import', description: 'Import a zip made by project_export (or by the editor) as a NEW project; no project is changed. Returns a link and the shell command that sends the zip: put the path of the zip in it and run it, and it answers with the new project. The link works once and expires in a few minutes. name replaces the name in the zip.')]
    public function importProject(?string $name = null): array
    {
        $link = $this->backend->createImportLink($name);

        return [...$link, 'command' => sprintf('curl --fail-with-body -F file=@project.omega.zip %s', escapeshellarg($link['url']))];
    }

    /** @return array<string, mixed> */
    #[DestructiveTool(name: 'project_delete', description: 'Permanently delete a project and all its files. Requires confirm=true and exact confirmName matching the project name.')]
    public function deleteProject(string $projectId, bool $confirm = false, string $confirmName = ''): array
    {
        if (!$confirm) {
            throw new \InvalidArgumentException('Refusing to delete project without confirm=true.');
        }
        $project = $this->backend->getProject($projectId);
        if (($project['name'] ?? '') !== $confirmName) {
            throw new \InvalidArgumentException('confirmName does not match the project name.');
        }

        return $this->backend->deleteProject($projectId);
    }

    /** @return array<string, mixed> */
    #[ReadTool(name: 'project_revision', description: 'Get the lightweight revision stamp of a project to check for recent changes.')]
    public function getProjectRevision(string $projectId): array
    {
        return $this->backend->getProjectRevision($projectId);
    }
}
