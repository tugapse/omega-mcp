<?php

namespace App\Mcp\Resource;

use App\Backend\OmegaBackendInterface;
use Mcp\Server\Capability\Attribute\McpResource;

/** Read-only MCP resources exposing user projects and Omega scripting rules. */
final class ProjectResources
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    #[McpResource(
        uri: 'omega://projects',
        name: 'projects',
        description: 'List of Omega projects owned by the authenticated user.',
        mimeType: 'application/json',
    )]
    public function projects(): string
    {
        return (string) json_encode($this->backend->listProjects(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    #[McpResource(
        uri: 'omega://docs/scripting-rules',
        name: 'scripting_rules',
        description: 'Essential rules and conventions for writing Omega Engine TypeScript scripts.',
        mimeType: 'text/markdown',
    )]
    public function scriptingRules(): string
    {
        return <<<'MD'
# Omega Engine Scripting Rules

1. **Entry point**: `Scripts/main.ts` exports `class Game extends Engine`.
2. **Custom behaviours**: Extend `EntityBehaviour`, set `protected override _className = 'MyClass'`, expose `static override instanciate()`, and register with `ObjectInstanciator.addDependency('MyClass', MyClass.instanciate, { name, type: ClassType.EntityBehaviour, path, description })`.
3. **Edit mode safety**: `entity.update(0)` also runs in edit mode — always guard runtime logic with `if (!this.scene?.isRunning) return;`.
4. **Imports**: Import engine APIs from `'omega-game-engine'`. Do NOT import `gl-matrix` directly.
5. **Serialization**: Implement `toJsonObject()` (`return this.serializeAutomatically();`) and `fromJson(json)` (`super.fromJson(json); this.deserializeAutomatically(json);`). Arrays are skipped by automatic serialization and must be handled explicitly.
6. **Compilation**: User scripts compile in Omega Editor (`esbuild-wasm`) into `Build/scripts.js`.
MD;
    }
}
