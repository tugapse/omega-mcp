<?php

namespace App\Mcp\Resource;

use App\Domain\Behaviour\AudioFilterFactory;
use App\Domain\Behaviour\BehaviourFactory;
use App\Domain\Scene\EntityFactory;
use App\Domain\Scene\PrimitiveMeshFactory;
use Mcp\Server\Capability\Attribute\McpResource;

/** Exposes Omega Engine catalog metadata (entities, primitives, behaviours, audio filters). */
final class EngineDocsResources
{
    #[McpResource(
        uri: 'omega://docs/behaviours',
        name: 'engine_behaviours_catalog',
        description: 'Catalog of supported Omega Engine entity classes, geometric primitives, built-in behaviours, and audio filters.',
        mimeType: 'application/json',
    )]
    public function behavioursCatalog(): string
    {
        return (string) json_encode([
            'entityClasses' => EntityFactory::SUPPORTED_CLASSES,
            'primitives' => PrimitiveMeshFactory::SUPPORTED,
            'builtinBehaviours' => BehaviourFactory::BUILTIN_BEHAVIOURS,
            'audioFilters' => AudioFilterFactory::SUPPORTED,
            'builtinTextures' => ['builtin://white', 'builtin://black', 'builtin://normal', 'builtin://missing'],
            'builtinTerrainProps' => ['builtin:broadleaf', 'builtin:pine', 'builtin:grass', 'builtin:pebble', 'builtin:outcrop'],
            'notes' => [
                'transform.parent references the parent Transform UUID (not entity UUID); entity_reparent handles this automatically.',
                'Transform.rotation is Euler XYZ in degrees; Color is linear RGBA 0..1.',
                'RigidBodyBehaviour supports freezePosition and freezeRotation boolean triples.',
                'Custom script behaviours are added by passing their registered className to behaviour_add.',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
