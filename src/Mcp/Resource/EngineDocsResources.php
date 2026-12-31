<?php

namespace Omega\Mcp\Mcp\Resource;

use Omega\Mcp\Domain\Behaviour\AudioFilterFactory;
use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Cubemap\CubemapDocument;
use Omega\Mcp\Domain\Scene\EntityFactory;
use Omega\Mcp\Domain\Scene\PrimitiveMeshFactory;
use Omega\Mcp\Domain\Terrain\TerrainHelper;
use Mcp\Server\Capability\Attribute\McpResource;

/** Exposes Omega Engine 10.1 catalog metadata (entities, primitives, behaviours, audio filters, formats). */
final class EngineDocsResources
{
    #[McpResource(
        uri: 'omega://docs/behaviours',
        name: 'engine_behaviours_catalog',
        description: 'Catalog of supported Omega Engine 10.1 entity classes, geometric primitives, built-in behaviours (3D, UI, 2D, terrain), audio filters, and asset formats.',
        mimeType: 'application/json',
    )]
    public function behavioursCatalog(): string
    {
        return (string) json_encode([
            'engineVersion' => '10.1.0',
            'entityClasses' => EntityFactory::SUPPORTED_CLASSES,
            'primitives' => PrimitiveMeshFactory::SUPPORTED,
            'builtinBehaviours' => BehaviourFactory::BUILTIN_BEHAVIOURS,
            'builtinBehavioursByCategory' => BehaviourFactory::catalogByCategory(),
            'audioFilters' => AudioFilterFactory::SUPPORTED,
            'shaderTypes' => ['lit', 'unlit', 'graph', 'graph_unlit'],
            'builtinTextures' => ['builtin://white', 'builtin://black', 'builtin://normal', 'builtin://missing'],
            'builtinTerrainProps' => ['builtin:broadleaf', 'builtin:pine', 'builtin:grass', 'builtin:pebble', 'builtin:outcrop'],
            'terrainGrounds' => ['grass', 'dirt', 'rock', 'sand', 'snow', 'gravel', 'forest', 'cobble'],
            'terrainLimits' => [
                'maxLayers' => TerrainHelper::MAX_LAYERS,
                'maxBiomes' => TerrainHelper::MAX_BIOMES,
                'maxPropEntries' => TerrainHelper::MAX_PROP_ENTRIES,
            ],
            'cubemapSides' => CubemapDocument::SIDES,
            'notes' => [
                'transform.parent references the parent Transform UUID (not entity UUID); entity_reparent handles this automatically.',
                'Transform.rotation is Euler XYZ in degrees; Color is linear RGBA 0..1.',
                'Engine 10.0 draw settings on renderers use enableDepthTest, depthMode, writeToDepthBuffer, writeColor, sortOrder, depthOffsetFactor, depthOffsetUnits.',
                'TextBehaviour and UiCanvas are DrawableBehaviours (no mesh or shader).',
                'RigidBodyBehaviour supports freezePosition and freezeRotation boolean triples.',
                'Custom script behaviours (Scripts/ or Packages/) and Visual Scripts (.vscript) are added by passing their registered className to behaviour_add.',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
