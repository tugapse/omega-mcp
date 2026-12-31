<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Graph\GraphDocumentInspector;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for inspecting Visual Scripts (.vscript) and Shader Graphs (.shadergraph / .shadernode). */
final class GraphTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'vscript_inspect', description: 'Inspect a Visual Script (.vscript, omega.vscript v1): variables, events, node counts, and groups.')]
    public function inspectVisualScript(string $projectId, ?string $assetId = null, ?string $virtualPath = null): array
    {
        $asset = $this->resolveAsset($projectId, $assetId, $virtualPath);
        $text = $this->backend->readAssetText($projectId, $asset['id']);

        return [
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'sha256' => $asset['sha256'] ?? null,
            ...GraphDocumentInspector::inspectVisualScript($text),
        ];
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'shadergraph_inspect', description: 'Inspect a Shader Graph (.shadergraph) or custom GLSL node (.shadernode): properties, HDR/controls, vertex stage, cubemaps, and node counts.')]
    public function inspectShaderGraph(string $projectId, ?string $assetId = null, ?string $virtualPath = null): array
    {
        $asset = $this->resolveAsset($projectId, $assetId, $virtualPath);
        $text = $this->backend->readAssetText($projectId, $asset['id']);

        return [
            'id' => $asset['id'],
            'virtualPath' => $asset['virtualPath'],
            'sha256' => $asset['sha256'] ?? null,
            ...GraphDocumentInspector::inspectShaderGraph($text),
        ];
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

        throw new \InvalidArgumentException('Graph asset not found in project.');
    }
}
