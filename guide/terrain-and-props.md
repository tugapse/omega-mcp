# Terrain & Props

## Terrain Editing (`TerrainTools`)

Terrain chunk buffers (`heights`, `splat`, `holes`, `plants`, `plantKinds`, including Engine 10.0 `rle:` compressed masks) are always preserved verbatim when inspecting or mutating terrain settings.

- **`terrain_inspect`**: returns terrain settings, material, relief, caves, companion scatter/erosion behaviours, and a compact per-chunk summary (`cx`, `cz`, `hasHeights`, `hasSplat`, `hasHoles`, `hasPlants`, `hasPlantKinds`, `biome`).
- **`terrain_update_settings`**: updates `TerrainBehaviour` (`lodBias`, `castShadows`, `colliders`, `friction`, `caveSpacing`) and `TerrainMaterial` (`heightBlend`, `macroVariation`, `triplanar`, `textureSize`, `parallax`).
- **`terrain_layers_set`**: configures up to **8** layers (`TerrainLayer`, including `depth` for parallax and built-in grounds `grass`, `dirt`, `rock`, `sand`, `snow`, `gravel`, `forest`, `cobble`).
- **`terrain_biomes_set`**: configures up to **4** biomes (`BiomeOptions`) and optional per-chunk biome overrides.
- **`terrain_props_set`**: configures up to **16** `entries[]` and scatter parameters on:
  - `TerrainVegetationBehaviour` (default `cell: 12`, `roundLight`, `impostors`, `drawDistance`)
  - `TerrainGrassBehaviour` (default `density: 8`, `carpet`, `carpetRadius`, `kinds` with `blade`, `layers`, `dry`)
  - `TerrainPebblesBehaviour`
  - `TerrainOutcropsBehaviour` (`colliderReach: 40`, no impostors)
- **`terrain_caves_edit`**: edits `TerrainBehaviour.caves` graphs.
- **`.relief` recipes**: `relief_recipe_create`, `relief_recipe_get`, `relief_recipe_update` manage `omega.relief` v1 files under `Terrain/`.

## Props (`PropTools`)

- **`prop_recipe_create` / `prop_recipe_get` / `prop_recipe_update`**: manage `omega.prop` v1 recipes matching Omega Editor 0.39 defaults:
  - `tree`: `height` in metres (`9.0`), `barkKind` (`plates`), `crown`, `leafShape` (`sprays`), `collision.kind: 'trunk'`, LODs `[12, 30]`.
  - `rock`: `height` in metres (`1.5`), `collision.kind: 'hull'`.
  - `grass`: `height` in metres (`0.45`), `collision.kind: 'none'`.
  - `model`: references imported `.glb`/`.fbx`/`.dae` models.
- **`prop_bin_inspect`**: parses the binary `OPRP` v1 header of a baked `.prop.bin` without WebGL and returns both the raw header and a structured `summary` (`metres`, `repeatsUp`, `hasHull`, `tint`).
- Standalone prop entities in a scene use `PropRendererBehaviour` with `propUri` pointing to `asset://<prop-bin-id>`.
