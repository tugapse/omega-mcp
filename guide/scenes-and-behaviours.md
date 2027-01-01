# Scenes, Materials & Behaviours

`omega-mcp` reads and mutates `.scene` and `.prefab` JSON documents while enforcing Omega Engine 10.1 serialization invariants (`meshMaps` / `textureMaps` object encoding, `transform.parent` pointing to the parent **Transform UUID**, and preserving terrain Base64 / `rle:` chunk buffers).

## Scene Settings, Camera & Fog

- **`scene_update_settings`** updates:
  - `renderPipeline.settings`: `shadowsEnabled`, `shadowDistance`, `hdr`, `toneMapping`, `exposure`, `saturation`, `contrast`, `renderScale`, `dynamicResolution`, `targetFrameRate`, `shadowMapSize`, `shadowFilter`, `maxSpotShadows` (up to `10`), `maxPointShadows`, `cacheShadows`, `terrainDetailDistance`, `reflections` (`0..3`), `clouds` (`0..2`), `postEffects` (`0..3`), and `antiAliasing` (`0=None, 1=FXAA, 2=MSAA`).
  - `sceneFog`: `enabled`, `fogType`, `distance`, `density`, `heightFalloff`, `baseHeight`, `color`, and `colorFromSky` (default `true`).
- **`Camera` entities** (`entity_create` / `entity_update`) support `isMain`, `cameraType`, `fieldOfView`, `nearPlane`, `farPlane`, `orthoSize`, `drawSkybox`, `postProcessing`, and `background` (`[r, g, b, a]` or `null`).

## Materials & Shaders (Engine 10.1)

When adding a `MeshRendererBehaviour` or `SkinnedMeshRendererBehaviour`, choose `shaderType`:
- **`lit`** (default): `LitShader` + `LitMaterial` with `color`, `uvScale`, `uvOffset`, `specularStrength`, `roughness`, `metallic`, `reflection`, `normalMapStrength`, `emissiveColor`, `emissiveStrength`, and texture maps stored directly on the material (`mainTex`, `normalTex`, `specularTex`, `roughnessTex`, `metallicRoughnessTex`, `aoTex`, `emissiveTex`).
- **`unlit`**: `UnlitShader` + `UnlitMaterial`.
- **`graph`** / **`graph_unlit`**: `GraphShader` / `GraphUnlitShader` + `GraphMaterial` with `graphUri`, `values`, `textures`, and `cubemaps`.

Renderers also accept Engine 10.0 draw settings: `castShadows`, `renderLayer`, `enableBlend`, `enableCullFace`, `cullFace`, `faceWinding`, `enableDepthTest`, `depthMode`, `writeToDepthBuffer`, `writeColor`, `sortOrder`, `depthOffsetFactor`, `depthOffsetUnits`, and `drawPrimitiveType`.

## Built-in Behaviours (~43)

Query `omega://docs/behaviours` for the live catalog grouped by category:
- **Rendering & Environment**: `MeshRendererBehaviour`, `SkinnedMeshRendererBehaviour`, `PropRendererBehaviour`, `SkyboxRenderer` (atmospheric & panorama sky), `ParticleSystemBehaviour`, `PostProcessVolume`, `ReflectionProbe`, `WaterBehaviour`, `WaterVolumeBehaviour`, `TextBehaviour` (`DrawableBehaviour`).
- **Core, Physics, Audio & Camera**: `RigidBodyBehaviour`, `ColliderBehaviour`, `AudioEmitterBehaviour`, `AudioListenerBehaviour`, `Animator`, `RotateBehaviour`, `CameraFlyBehaviour`, `CameraOrbitBehaviour`, `SunBehaviour` (Engine 9.0+ `dayPhaseColors`, `sun`, `moon`, `shadows`).
- **UI & Loading Screens**: `UiCanvas`, `UiRect`, `UiPanel`, `UiImage`, `UiText`, `UiProgress`, `UiButton`, `UiToggle`, `UiSlider`, `UiInput`, `UiLayout`, `UiScroll`, `UiAppear`, `LoadingProgressBehaviour`.
- **2D**: `SpriteRendererBehaviour`, `SpriteAnimatorBehaviour`, `TilemapBehaviour`, `SpriteShapeBehaviour`.
- **Terrain Companions**: `TerrainVegetationBehaviour`, `TerrainGrassBehaviour`, `TerrainPebblesBehaviour`, `TerrainOutcropsBehaviour`, `TerrainErosionBehaviour`.

Custom script behaviours (from `Scripts/`, `Packages/`, or `.vscript`) are attached by passing their registered `className` to `behaviour_add`.

## Many changes at once

`scene_edit` takes a list of operations and saves the scene once. If one fails, nothing is saved and the answer names it:

```json
[
  { "op": "create", "name": "House", "position": [4, 0, 0], "as": "house" },
  { "op": "create_primitive", "primitive": "cube", "name": "Wall", "parentEntity": "$house", "addCollider": true },
  { "op": "update", "entity": "Main Camera", "updates": { "position": [0, 5, 12] } }
]
```

## Errors and warnings

- A call that cannot be done answers with `isError` and the reason: an unknown field (with the fields there are), a position without three numbers, a text where a number goes, a name that several entities have (with their UUIDs).
- `warnings` in an answer are about things that were saved but may not do what was meant: a property without effect, a script class with no file.

## Validation

Always finish scene edits with `scene_validate` to verify transform hierarchy integrity (no orphan parents or cycles), active main camera presence, and valid `asset://<uuid>` references.
