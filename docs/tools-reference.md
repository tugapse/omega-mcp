# Omega MCP Tools, Resources & Prompts Reference

Complete catalog exposed by `omega-mcp` (82 tools, 3 resources, 3 prompts).

All write tools targeting text assets accept an optional `expectedSha256` parameter to detect concurrent edits and return a `409 Conflict` error instead of silently overwriting changes.

---

## MCP Tools

### 1. Projects & Templates (`ProjectTools`)
| Tool | Description |
|---|---|
| `template_list` | List the project templates of the server, with the id `project_create` takes. |
| `project_list` | List owned projects (optional `status`: `"active"` or `"archived"`). |
| `project_get` | Get full project metadata, `settings`, `startScene`, and `stats`. |
| `project_create` | Create a project (optional `template`, `description`, `version`, `environment`). |
| `project_update` | Update `name`, `description`, `status`, `startScene`, `version`, or `environment`. |
| `project_duplicate` | Duplicate a project with fresh UUIDs and rewritten `asset://` references. |
| `project_export` | A single-use link (and the `curl` command) to download a whole project as a zip. |
| `project_import` | A single-use link (and the `curl` command) to send such a zip to; makes a new project (optional `name`). |
| `project_delete` | Permanently delete a project (requires `confirm=true` and exact `confirmName`). |
| `project_revision` | Get the lightweight revision stamp of a project. |

### 2. Assets, Folders & Trash (`AssetTools`)
| Tool | Description |
|---|---|
| `asset_list` | List project assets and folders (filters: `type`, `dir`, `search`, `includeTrash`; `compact`, `limit` and `offset` for short answers). |
| `asset_read_text` | Read text asset by `assetId` or `virtualPath` (optional 1-based `startLine`/`endLine`). |
| `asset_write_text` | Create or update a text asset (optional `expectedSha256`). A text that is not a valid document of its kind (`.scene`, `.prefab`, `.json`...) is refused. |
| `asset_upload_base64` | Upload a base64-encoded binary asset (`onConflict`: `fail`/`rename`/`replace`). |
| `asset_move` | Move, rename, or retype an asset. |
| `asset_delete` | Move asset to trash, or delete permanently (`permanent=true` + `confirm=true`). |
| `asset_restore` | Restore a trashed asset. |
| `asset_usages` | Find all text assets referencing `asset://<assetId>`. |
| `folder_create` | Create an explicit project folder. |
| `folder_move` | Move or rename a folder and all contained assets. |
| `folder_delete` | Delete a folder and move contained assets to trash. |

### 3. TypeScript Scripts (`ScriptTools`)
| Tool | Description |
|---|---|
| `script_list` | List `Scripts/**/*.ts` files and report `Build/scripts.js` existence and `stale` status (`compact`, `limit`, `offset`). |
| `script_read` | Read a TypeScript script under `Scripts/`. |
| `script_create` | Create a script from template (`behaviour`, `game`, `class`) or custom source code. |
| `script_write` | Update an existing script under `Scripts/`. |
| `script_delete` | Move a script to trash. |

### 4. Scenes (`SceneTools`)
| Tool | Description |
|---|---|
| `scene_create` | Create a default `.scene` under `Scenes/` (Ambient + DirectionalLight + optional Main Camera). |
| `scene_summary` | What is in a scene, without mesh or terrain data, 100 entities at a time (`limit`, `offset`; `nextOffset` in the answer). Narrow it with `parent`, `search` or `behaviour`. |
| `scene_edit` | Up to 500 operations on one scene in a single call, saved together or not at all: `create`, `create_primitive`, `instantiate_prefab`, `update`, `reparent`, `duplicate`, `delete`, `add_behaviour`, `update_behaviour`, `remove_behaviour`. `"as": "house"` names an entity for later operations (`"$house"`). |
| `scene_update_settings` | Update `renderPipeline.settings` (`SceneQuality`) and/or `sceneFog`. |
| `scene_validate` | Validate `meshMaps`, transform hierarchy (orphans/cycles), main camera, and `asset://` links. |

### 5. Entities & Primitives (`EntityTools`)
| Tool | Description |
|---|---|
| `entity_get` | Inspect an entity by UUID, or by a name only one entity has (summarizing large mesh/terrain buffers). |
| `entity_create` | Create `SceneEntity`, `Camera`, `Light`, `DirectionalLight`, `PointLight`, or `SpotLight`. |
| `entity_create_primitive` | Create a 3D primitive (`cube`, `plane`, `quad`, `sphere`, `cylinder`, `cone`, `capsule`, `torus`, `pin`, `vase`) with material and optional collider/rigid body. |
| `entity_update` | Update entity flags, transform (`position`/`rotation`/`scale`), or Camera/Light properties. |
| `entity_reparent` | Reparent an entity (updates `transform.parent` to parent Transform UUID; rejects cycles). |
| `entity_duplicate` | Duplicate an entity and its descendant subtree with remapped UUIDs. |
| `entity_delete` | Delete an entity (and descendants by default) and prune orphaned `meshMaps`. |

### 6. Behaviours (`BehaviourTools`)
| Tool | Description |
|---|---|
| `behaviour_add` | Add a built-in behaviour (physics, audio, renderer, animator, sun, skybox, terrain scatter) or custom script behaviour class. |
| `behaviour_update` | Update properties of an existing behaviour (by UUID or `className`). |
| `behaviour_remove` | Remove a behaviour from an entity. |

### 7. Prefabs (`PrefabTools`)
| Tool | Description |
|---|---|
| `prefab_inspect` | Inspect a `.prefab` entity tree, `source` metadata, and FNV-1a `contentHash`. |
| `prefab_create_from_entity` | Extract an entity subtree from a `.scene` and save as a `.prefab`. |
| `prefab_instantiate` | Instantiate a `.prefab` into a `.scene` with remapped UUIDs, `prefabUri`, `prefabIds`, and `prefabHash`. |
| `prefab_unlink` | Unlink a prefab instance in a `.scene`. |
| `prefab_update_entity` | Edit an entity directly inside a `.prefab`. |

### 8. Terrain & Relief (`TerrainTools`)
| Tool | Description |
|---|---|
| `terrain_inspect` | Inspect `TerrainBehaviour` and companion scatter/erosion behaviours (without Base64 chunk dumps). |
| `terrain_update_settings` | Update `TerrainBehaviour` and `TerrainMaterial` settings while preserving Base64 chunks. |
| `terrain_layers_set` | Set up to 8 `TerrainLayer` definitions on `TerrainMaterial`. |
| `terrain_biomes_set` | Configure `BiomeOptions` (up to 4 biomes) and/or per-chunk biome overrides. |
| `terrain_props_set` | Configure `entries[]` and scatter options on vegetation/grass/pebbles/outcrops behaviours. |
| `terrain_caves_edit` | Edit `TerrainBehaviour.caves` graphs. |
| `relief_recipe_create` | Create a `.relief` recipe (`omega.relief` v1) under `Terrain/`. |
| `relief_recipe_get` | Read a `.relief` recipe and check sidecar blobs. |
| `relief_recipe_update` | Update layers in an existing `.relief` recipe. |

### 9. Props (`PropTools`)
| Tool | Description |
|---|---|
| `prop_recipe_create` | Create a `.prop` recipe (`omega.prop` v1) for `rock`, `grass`, `tree`, or `model`. |
| `prop_recipe_get` | Read a `.prop` recipe and report companion `.prop.bin` status. |
| `prop_recipe_update` | Update an existing `.prop` recipe. |
| `prop_bin_inspect` | Parse the binary `OPRP` v1 header of a baked `.prop.bin`. |

### 10. Audio (`AudioTools`)
| Tool | Description |
|---|---|
| `sound_settings_get` | Read `Build/sound.json` (or normalized defaults). |
| `sound_settings_update` | Update volumes, `maxVoices`, and named `AudioFilter` presets in `Build/sound.json`. |
| `audio_emitter_configure` | Add or update `AudioEmitterBehaviour` on an entity with typed 3D audio and filter settings. |

### 11. Build & Reference Audit (`BuildTools`)
| Tool | Description |
|---|---|
| `build_settings_get` | Read `Build/settings.json`. |
| `build_settings_update` | Update `Build/settings.json` (`excludedScenes`, `include`, `background`). |
| `build_closure_preview` | Compute transitive game build asset closure, estimated size, missing refs, and `Build/scripts.js` status. |
| `asset_audit_references` | Scan all text assets for broken `asset://` refs, missing disk files, and orphan assets. |

### 12. Project Settings, Quality Profiles & Cubemaps (`ProjectConfigTools`)
| Tool | Description |
|---|---|
| `project_settings_read` | Read `Settings/Project.project` (`omega.project` v1: dimension, sortingLayers, physics, input, loading screen). |
| `project_settings_update` | Create or patch `Settings/Project.project`. |
| `quality_profiles_read` | Read the project `.quality` profiles document (`omega.quality` v1). |
| `quality_profiles_update` | Create or update the project `.quality` profiles document. |
| `cubemap_create` | Create a `.cubemap` asset (`omega.cubemap` v1) with canonical sides (`front`, `right`, `back`, `left`, `top`, `bottom`). |
| `cubemap_read` | Read a `.cubemap` asset. |
| `cubemap_update` | Update one or more sides of an existing `.cubemap` asset. |

### 13. Visual Scripts & Shader Graphs (`GraphTools`)
| Tool | Description |
|---|---|
| `vscript_inspect` | Inspect a `.vscript` (`omega.vscript` v1) document: variables, events, node counts, and groups. |
| `shadergraph_inspect` | Inspect a `.shadergraph` or `.shadernode` document: properties, HDR/controls, vertex stage, cubemaps, and node counts. |

### 14. Asset Package Library (`PackageTools`)
| Tool | Description |
|---|---|
| `package_list` | List all reusable asset packages in the authenticated user's library. |
| `package_create` | Create a new library package from project assets. |
| `package_publish` | Publish a new version of an existing library package. |
| `package_update` | Update a library package's name and/or description. |
| `package_delete` | Delete a package from the library (`confirm=true`). |
| `package_installed` | List packages installed in a project and their versions. |
| `package_install` | Install or update a library package into a project. |

---

## MCP Resources

| URI | Description |
|---|---|
| `omega://projects` | JSON list of projects owned by the authenticated user. |
| `omega://docs/scripting-rules` | Markdown guide of Omega Engine TypeScript scripting conventions. |
| `omega://docs/behaviours` | JSON catalog of supported entity classes, primitives, built-in behaviours, and audio filters. |

---

## MCP Prompts

| Name | Description |
|---|---|
| `write_omega_behaviour` | Guided workflow for writing a valid Omega `EntityBehaviour` TypeScript script. |
| `build_scene_from_brief` | Step-by-step workflow for assembling and validating an Omega `.scene`. |
| `audit_omega_project` | Full project health audit across references, scenes, scripts bundle, and build closure. |
