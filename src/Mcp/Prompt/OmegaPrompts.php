<?php

namespace Omega\Mcp\Mcp\Prompt;

use Mcp\Server\Capability\Attribute\McpPrompt;

/** Reusable MCP prompts guiding agents through Omega Engine workflows. */
final class OmegaPrompts
{
    /** @return list<array{role: string, content: string}> */
    #[McpPrompt(
        name: 'write_omega_behaviour',
        description: 'Guide for writing a valid Omega Engine TypeScript EntityBehaviour script.',
    )]
    public function writeOmegaBehaviour(string $className, string $goal): array
    {
        return [[
            'role' => 'user',
            'content' => <<<PROMPT
Create an Omega Engine TypeScript behaviour named `{$className}` to achieve: {$goal}.

Follow these strict Omega Engine 10.1 rules:
1. Read `omega://docs/scripting-rules` first.
2. Extend `EntityBehaviour`, set `protected override _className = '{$className}'`, expose `static override instanciate()`, and register with `ObjectInstanciator.addDependency(...)`.
3. Use `onStart()`/`onReady()` for startup (not `start()`), `onDrawGizmos(gizmos)`/`onDrawGizmosSelected(gizmos)` for editor helpers, and guard `update(elapsed)` with `if (!this.scene?.isRunning) return;`.
4. Use Engine 10.0 APIs (`renderer.gpuMesh`, `enableDepthTest`/`depthMode`/`writeToDepthBuffer`, static `Input` action maps, `Scenes.load`, inspector decorators `@range`/`@entity`/`@prefab`).
5. Import only from `'omega-game-engine'` (never import `gl-matrix` directly).
6. Use `script_create` or `script_write` under `Scripts/` (or `Packages/`), and remind the user that Omega Editor recompiles `Build/scripts.js` on open/save/Play.
PROMPT,
        ]];
    }

    /** @return list<array{role: string, content: string}> */
    #[McpPrompt(
        name: 'build_scene_from_brief',
        description: 'Step-by-step workflow to assemble and validate an Omega .scene from a design brief.',
    )]
    public function buildSceneFromBrief(string $projectId, string $brief): array
    {
        return [[
            'role' => 'user',
            'content' => <<<PROMPT
Build an Omega scene in project `{$projectId}` based on this brief: {$brief}.

Workflow:
1. Inspect existing assets/prefabs with `asset_list` and `omega://docs/behaviours`.
2. Create or inspect the target scene (`scene_create` / `scene_summary`).
3. Place geometry, many pieces per call with `scene_edit` (operations `create_primitive` / `instantiate_prefab`), lights, camera, physics (`RigidBodyBehaviour`/`ColliderBehaviour`), and 3D audio (`audio_emitter_configure`).
4. Run `scene_validate` at the end and fix any reported errors or warnings.
PROMPT,
        ]];
    }

    /** @return list<array{role: string, content: string}> */
    #[McpPrompt(
        name: 'audit_omega_project',
        description: 'Run a full health audit on an Omega project (references, scenes, scripts bundle, build closure).',
    )]
    public function auditOmegaProject(string $projectId): array
    {
        return [[
            'role' => 'user',
            'content' => <<<PROMPT
Run a full health audit on Omega project `{$projectId}`:
1. Call `asset_audit_references` to find broken `asset://` links, missing disk files, and orphan assets.
2. Call `script_list` to check whether `Build/scripts.js` is missing or stale.
3. Call `scene_validate` on every scene in the project.
4. Call `build_closure_preview` and summarize findings with concrete fixes.
PROMPT,
        ]];
    }
}
