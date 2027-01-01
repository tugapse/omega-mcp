# Changelog

## 0.4.0 (2027-01-01)

### Added

- `scene_edit`: many operations on a scene in one call, saved together or not at all.
- Errors reach the client with their reason, in place of "Error while executing tool".
- Each tool says if it only reads, edits or destroys (MCP annotations), and the server has instructions for the agent.
- `warnings` in the answers of scene edits: properties without effect, script classes without a file.
- `asset_list` and `script_list`: `compact`, `limit` and `offset`.

### Changed

- `scene_summary` answers 100 entities at a time (`limit`, `offset`, `nextOffset`) and can be narrowed with `parent`, `search` and `behaviour`.
- An entity name that several entities have is refused with their UUIDs; before, the first one was taken. The same for the class of a behaviour the entity has more than once.
- Unknown fields, positions without three numbers and values of the wrong type are refused; before, they were skipped or became zero.
- `behaviour_update` keeps the shape of the field (colours, ranges, vectors) and merges into an object with a class.
- Answers are compact JSON, and scenes and prefabs are saved compact, as the editor does.

### Fixed

- Empty objects of a document became lists when it was saved, and the engine then lost what it put in them (`prefabIds` of the entities, for one).
- `asset_write_text` could replace a scene with a text that is not one.
- `audio_emitter_configure` on an existing emitter reset the settings that were not given.
- `entity_duplicate`: prefab ids, bones and entity fields of the copy still pointed at the original.
- `entity_delete` without the descendants left the children with a parent that did not exist.
- Broken `Build/sound.json` and `Build/settings.json` were replaced with the defaults.

## 0.3.0 (2026-12-31)

### Added

- `project_export` and `project_import`: a whole project as a zip, through single-use links that the agent opens with `curl`. `OmegaBackendInterface` has two new methods, `createExportLink` and `createImportLink`, and the API must be 1.20 or newer.

### Fixed

- `scene_create`: the main camera looked away from the middle of the scene.
- New tools were not seen after an update: the list of tools stayed in the cache.

## 0.2.0 (2026-12-31)

### Added

- Full Engine 10.1 / Editor 0.39 / API 1.18 parity across schemas, behaviours, tools, resources, and prompts.
- Modularized `BehaviourFactory` into domain-focused factories (`RenderBehaviourFactory`, `CoreBehaviourFactory`, `TerrainBehaviourFactory`, `UiBehaviourFactory`, `TwoDBehaviourFactory`) covering all ~43 built-in behaviours (3D rendering, post-processing, particles, water, reflections, props, world text, orbit camera, full UI & loading screen suite, and full 2D sprite/tilemap suite).
- `MaterialFactory` support for Engine 10.x `LitMaterial` (`metallic`, `reflection`, `emissiveColor`, `emissiveStrength`, `metallicRoughnessTex` stored on material), `GraphShader`/`GraphUnlitShader`/`GraphMaterial` (including `cubemaps`), atmospheric/panorama `SkyboxMaterial`/`SkyboxShader`, `SpriteShader`, and `ParticleShader`.
- Engine 10.0 `RendererBehaviour` draw settings (`enableDepthTest`, `depthMode`, `writeToDepthBuffer`, `writeColor`, `sortOrder`, `depthOffsetFactor`, `depthOffsetUnits`, `drawPrimitiveType`).
- Engine 9.0+ `SunBehaviour` structure (`dayPhaseColors`, `sun`, `moon`, `shadows`), `RenderPipelineSettings` (`reflections`, `clouds`, `postEffects`, `antiAliasing`, `maxSpotShadows` up to 10), `SceneFog.colorFromSky`, and `Camera` (`drawSkybox`, `postProcessing`, `background`).
- Terrain 10.0 updates: `MAX_PROP_ENTRIES` raised from 8 to 16, `TerrainMaterial.parallax`, `hasPlantKinds` chunk reporting, `TerrainGrassBehaviour.carpet`/`carpetRadius` (density 8.0), `TerrainOutcropsBehaviour.colliderReach`, and `TerrainVegetationBehaviour` cell/LOD defaults.
- Prop Creator 0.39 defaults in `PropRecipeDocument` (metres-scale trees/rocks/grass, `barkKind`, `crown`, `sprays`, `hull` collision, `[12, 30]` tree LODs) and structured summary (`metres`, `repeatsUp`, `hasHull`, `tint`) in `PropBinHeaderReader`.
- Support for TypeScript scripts under `Packages/` in `ScriptPathHelper` and `ScriptTools`, plus updated `AssetClosureCalculator` extensions and editor-only rules (`vscript`, `shadergraph`, `shadernode`, `quality`, `project`, `cubemap`, `anim`).
- New MCP tools: `project_settings_read`/`update`, `quality_profiles_read`/`update`, `cubemap_create`/`read`/`update`, `vscript_inspect`, `shadergraph_inspect`, and library package tools (`package_list`, `package_create`, `package_publish`, `package_update`, `package_delete`, `package_installed`, `package_install`).
- Updated `omega://docs/scripting-rules`, `omega://docs/behaviours`, and `write_omega_behaviour` prompt for Engine 10.1.
- Added the `guide/` documentation suite (`getting-started`, `scenes-and-behaviours`, `terrain-and-props`, `scripts-and-packages`, `project-config-and-build`) and updated `README.md` and `docs/tools-reference.md` for Engine 10.1 / Editor 0.39 / API 1.18.
- Added HTTP JSON-RPC integration tests (`tests/Mcp/Engine10HttpIntegrationTest.php`) and live end-to-end tests against a real `omega-api` + `omega-mcp` stack (`tests/E2E/LiveApiMcpE2eTest.php`).
- Converted `tugapse/omega-mcp` into a reusable Composer library (`Omega\Mcp\` namespace, package-relative tool discovery in `McpServerFactory`) so `omega-api` can embed `/mcp` directly in-process while keeping standalone HTTP/`stdio` mode intact.

### Fixed

- Added `client_max_body_size 32m;` to `deploy/nginx/omega-mcp-location.conf` to avoid `413` errors on large scenes.

## 0.1.3 (2026-12-26)

### Removed

- OAuth metadata: the old `scenes:write` and `scripts:write` scopes, which the API no longer has.

## 0.1.2 (2026-12-18)

### Fixed

- Prevented Docker Compose from inheriting `127.0.0.1:8080` from Symfony's `.env` for `OMEGA_API_BASE_URL` by using `OMEGA_DOCKER_API_BASE_URL` (defaulting to `http://host.docker.internal:8080/api`).

## 0.1.1 (2026-12-18)

### Fixed

- Removed redundant `docker-php-ext-install intl opcache` from `docker/php/Dockerfile` (`opcache` is built-in in PHP 8.5, which caused the Docker build to fail).

## 0.1.0 (2026-12-18)

### Added

- Stateless PHP 8.5 / Symfony 7.4 MCP server using `mcp/sdk` v0.10 over Streamable HTTP (`POST /mcp`) and CLI `stdio` (`bin/omega-mcp`).
- RFC 9728 OAuth 2.0 Protected Resource Metadata (`/.well-known/oauth-protected-resource`), `401 WWW-Authenticate` OAuth challenge, and `/mcp/health` endpoint.
- `HttpApiBackend` (behind `OmegaBackendInterface`) forwarding Bearer tokens to `omega-api` with `expectedSha256` optimistic conflict checks.
- 63 MCP tools across projects, templates, assets, folders, trash, TypeScript scripts, scenes, entities, 10 geometric primitives, built-in and custom behaviours, prefabs (with FNV-1a `prefabHash`), terrain/biomes/caves/`.relief` recipes, `.prop` recipes and `.prop.bin` (`OPRP` v1) inspection, 3D audio (`Build/sound.json`), and game build closure/reference audit (`Build/settings.json`).
- 3 MCP resources (`omega://projects`, `omega://docs/scripting-rules`, `omega://docs/behaviours`) and 3 MCP prompts (`write_omega_behaviour`, `build_scene_from_brief`, `audit_omega_project`).
- Docker dev stack, shared-hosting and Nginx deployment templates, GitHub Actions CI workflow, and full tools reference documentation.
