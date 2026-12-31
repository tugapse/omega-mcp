# Scripts, Graphs & Packages

## TypeScript Scripts (`ScriptTools`)

Omega Editor 0.38+ compiles TypeScript scripts from both `Scripts/` and `Packages/` into `Build/scripts.js` (`esbuild-wasm`).

- `script_list` lists all `.ts` files under `Scripts/` and `Packages/` and reports whether `Build/scripts.js` is missing or stale.
- `script_read`, `script_create`, `script_write`, `script_delete` accept relative names (normalized to `Scripts/`) or explicit `Packages/...` paths.

### Engine 10.1 Scripting Rules (`omega://docs/scripting-rules`)

1. Entry point `Scripts/main.ts` exports `class Game extends Engine` and calls `engine.render(background)` with an explicit colour.
2. Behaviours extend `EntityBehaviour`, set `_className`, expose `static override instanciate()`, and register with `ObjectInstanciator.addDependency(...)`.
3. Use `onStart()` / `onReady()` (not `start()`), `prepareToShow()` for loading-screen work, and `onDrawGizmos(gizmos)` / `onDrawGizmosSelected(gizmos)` for editor helpers.
4. Guard `update(elapsed)` with `if (!this.scene?.isRunning) return;`.
5. Use Engine 10.0 APIs: `renderer.gpuMesh`, `ShaderVariant`, `enableDepthTest`/`depthMode`/`writeToDepthBuffer`, `DrawableBehaviour`, static `Input` action maps, `Scenes.load`, and inspector decorators (`@header`, `@tooltip`, `@range`, `@space`, `@readOnly`, `@hidden`, `@entity`, `@prefab`).
6. Import only from `'omega-game-engine'` (never `gl-matrix` directly).

## Visual Scripts & Shader Graphs (`GraphTools`)

- **`vscript_inspect`**: inspects `.vscript` (`omega.vscript` v1) documents — reports class name, events, exposed variables, node kinds, and counts.
- **`shadergraph_inspect`**: inspects `.shadergraph` (`omega.shadergraph` v1) and custom GLSL `.shadernode` (`omega.shadernode` v1) documents — reports lighting mode, vertex stage usage, cubemap usage, properties (including HDR/controls), and node counts.

Raw edits to `.vscript`, `.shadergraph`, or `.shadernode` can be done via `asset_read_text` and `asset_write_text`.

## Asset Package Library (`PackageTools`)

Maps directly to `omega-api` `/api/packages` and `/api/projects/{projectId}/packages`:
- `package_list` — list packages in the user's library.
- `package_create` — package selected project assets into a reusable library package.
- `package_publish` — publish a new version of an existing package from project assets.
- `package_update` — rename or update package description.
- `package_delete` — delete a package (`confirm=true`).
- `package_installed` — list packages installed in a project and their versions.
- `package_install` — install or update a library package into a project.
