<?php

namespace Omega\Mcp\Mcp\Resource;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Mcp\Server\Capability\Attribute\McpResource;

/** Read-only MCP resources exposing user projects and Omega Engine 10.1 scripting rules. */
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
        description: 'Essential rules and conventions for writing Omega Engine 10.1 TypeScript scripts.',
        mimeType: 'text/markdown',
    )]
    public function scriptingRules(): string
    {
        return <<<'MD'
# Omega Engine 10.1 Scripting Rules

1. **Entry point**: `Scripts/main.ts` exports `class Game extends Engine`. Call `engine.render(background)` with an explicit background colour so WebGL does not stall querying `COLOR_CLEAR_VALUE`.
2. **Script locations**: TypeScript scripts live under `Scripts/` or `Packages/` (installed packages). Visual scripts (`.vscript`) also compile in memory into `Build/scripts.js`.
3. **Custom behaviours**: Extend `EntityBehaviour`, set `protected override _className = 'MyClass'`, expose `static override instanciate()`, and register with `ObjectInstanciator.addDependency('MyClass', MyClass.instanciate, { name, type: ClassType.EntityBehaviour, path, description })`.
4. **Lifecycle hooks**: Use `initialize()`, `onStart()` / `onReady()`, `update(elapsed)`, `prepareToShow()` (async/stepped work behind a loading screen), and `onDrawGizmos(gizmos)` / `onDrawGizmosSelected(gizmos)` (editor Scene view only; stripped from exported games). Never rely on a `start()` method — the engine calls `onStart`/`onReady`.
5. **Edit mode safety**: `entity.update(0)` also runs in edit mode — always guard runtime logic with `if (!this.scene?.isRunning) return;`.
6. **Engine 10.0 rendering API**:
   - GPU meshes belong to the renderer (`renderer.gpuMesh.fill(meshData)`), no longer to `Shader`.
   - Shaders support variants via `ShaderVariant` (`initialize(variant)`, `select(variant)`).
   - Depth settings are spelt `enableDepthTest`, `depthMode`, `writeToDepthBuffer`, `DepthFunction` (plus `writeColor`, `sortOrder`, `depthOffsetFactor`, `depthOffsetUnits`).
   - `TextBehaviour` and `UiCanvas` are `DrawableBehaviour`s (no mesh/shader).
7. **Input system**: Use the action-based static `Input` API (`Input.isActionPressed`, `Input.isActionDown`, `Input.getAxis`, `Input.getVector2`, `Input.setActiveMap`, `Keyboard`), configured in `Settings/Project.project`.
8. **Scene loading**: Use `Scenes.load(name)` or `Scenes.load(name, { loadingScreen: false })`; check `Scenes.progress` / `Scenes.loading`.
9. **Inspector decorators**: Decorate public fields with `@header`, `@tooltip`, `@range`, `@space`, `@readOnly`, `@hidden`, `@entity`, `@prefab`.
10. **Imports**: Import engine APIs from `'omega-game-engine'`. Do NOT import `gl-matrix` directly.
11. **Serialization**: Implement `toJsonObject()` (`return this.serializeAutomatically();`) and `fromJson(json)` (`super.fromJson(json); this.deserializeAutomatically(json);`). Arrays are skipped by automatic serialization and must be handled explicitly.
12. **Compilation**: User scripts (`.ts` and `.vscript`) compile in Omega Editor (`esbuild-wasm`) into `Build/scripts.js` on open/save/Play.
MD;
    }
}
