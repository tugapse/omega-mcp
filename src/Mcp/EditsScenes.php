<?php

namespace Omega\Mcp\Mcp;

use Omega\Mcp\Domain\Scene\SceneDocument;
use Omega\Mcp\Domain\Scene\SceneOperations;

/** For the tools that edit a scene: read it, change it, save it, and pass on what the client should know. */
trait EditsScenes
{
    /**
     * @param callable(SceneOperations): array<string, mixed> $edit
     * @return array<string, mixed>
     */
    private function editScene(string $projectId, string $sceneAssetId, ?string $expectedSha256, callable $edit): array
    {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $operations = new SceneOperations($scene, fn (string $assetId): string => $this->backend->readAssetText($projectId, $assetId));
        $result = $edit($operations);
        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);
        $warnings = [...$operations->warnings(), ...$this->missingScripts($projectId, $operations->customClasses())];

        return [
            'sha256' => $saved['sha256'] ?? null,
            ...$result,
            ...($warnings === [] ? [] : ['warnings' => $warnings]),
        ];
    }

    /**
     * @param list<string> $classNames
     * @return list<string>
     */
    private function missingScripts(string $projectId, array $classNames): array
    {
        if ($classNames === []) {
            return [];
        }
        $files = [];
        foreach ($this->backend->listAssets($projectId)['assets'] as $asset) {
            $path = (string) ($asset['virtualPath'] ?? '');
            if (preg_match('/\.(ts|vscript)$/', $path) === 1) {
                $files[strtolower(pathinfo($path, PATHINFO_FILENAME))] = true;
            }
        }

        return array_values(array_map(
            static fn (string $name) => "$name is not a behaviour this server knows, and the project has no script file with that name. It only works if one of the project's scripts defines that class.",
            array_filter($classNames, static fn (string $name) => !isset($files[strtolower($name)])),
        ));
    }
}
