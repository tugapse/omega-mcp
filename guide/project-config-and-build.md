# Project Config, Quality, Cubemaps & Build

## Project Settings (`Settings/Project.project`)

Managed by `project_settings_read` and `project_settings_update` (`omega.project` v1):
- `dimension`: `'3d'` or `'2d'`
- `sortingLayers`, `pixelsPerUnit`, `pixelArt`
- `camera2D`, `scene3D`, `physics`
- `input`: `InputMapConfig` action maps for keyboard, mouse, Gamepad API, and Nintendo Switch controllers
- `loading`: loading screen scene (`asset://<scene-id>`) and `skip` list

## Quality Profiles (`.quality`)

Managed by `quality_profiles_read` and `quality_profiles_update` (`omega.quality` v1, default `Settings/Quality.quality`):
- Defines project-specific quality levels (`defaultProfile`, `profiles`) exported into `game.json` and applied via `QualityProfiles` / `EngineQuality.host`.

## Cubemaps (`.cubemap`)

Managed by `cubemap_create`, `cubemap_read`, and `cubemap_update` (`omega.cubemap` v1):
- Uses the six canonical engine sides (`CUBEMAP_SIDES`): `front` (`-Z`), `right` (`+X`), `back` (`+Z`), `left` (`-X`), `top` (`+Y`), `bottom` (`-Y`).
- Can be referenced by `SkyboxMaterial.panorama` and `GraphMaterial.cubemaps`.

## 3D Audio (`AudioTools`)

- `sound_settings_get` / `sound_settings_update` manage `Build/sound.json` (bus volumes, `maxVoices`, and named `AudioFilter` presets).
- `audio_emitter_configure` configures `AudioEmitterBehaviour` on any entity.

## Build Settings, Closure & Audit (`BuildTools`)

- `build_settings_get` / `build_settings_update` manage `Build/settings.json` (`excludedScenes`, `include`, `background`).
- `build_closure_preview` computes the transitive game build asset closure (excluding editor-only files: `Scripts/`, `Build/`, `.ts`, `.prop`, `.relief`, `.quality`, `.project`, `.shadergraph`, `.shadernode`, `.vscript`) and reports included scenes, estimated size, and missing references.
- `asset_audit_references` scans all text assets for broken `asset://<uuid>` links, missing disk files, and orphan assets.
