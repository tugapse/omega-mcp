<?php

namespace Omega\Mcp\Domain\Prop;

/**
 * Pure domain model for an Omega Editor .prop recipe document (format: "omega.prop", version: 1).
 */
final class PropRecipeDocument
{
    public const FORMAT = 'omega.prop';
    public const VERSION = 1;

    /** @var list<string> */
    public const GENERATORS = ['rock', 'grass', 'tree', 'model'];

    /** @var array<string, mixed> */
    private array $envelope;

    /** @param array<string, mixed> $envelope */
    private function __construct(array $envelope)
    {
        if (($envelope['format'] ?? null) !== self::FORMAT) {
            throw new \InvalidArgumentException('Invalid .prop document: expected format "omega.prop".');
        }
        $this->envelope = $envelope;
    }

    /** @param array<string, mixed> $overrides */
    public static function create(string $generator, ?string $category = null, array $overrides = []): self
    {
        if (!in_array($generator, self::GENERATORS, true)) {
            throw new \InvalidArgumentException("Unknown prop generator '$generator'. Supported: ".implode(', ', self::GENERATORS).'.');
        }

        $defaultCategory = match ($generator) {
            'grass' => 'grass',
            'tree' => 'tree',
            'model' => 'tree',
            default => 'rock',
        };

        $defaultCollision = match ($generator) {
            'grass' => 'none',
            'tree' => 'trunk',
            'rock' => 'hull',
            default => 'sphere',
        };
        $defaultLod = match ($generator) {
            'tree' => ['levels' => 3, 'distances' => [12, 30]],
            'grass' => ['levels' => 3, 'distances' => [15, 35]],
            default => ['levels' => 3, 'distances' => [20, 60]],
        };

        $data = [
            'category' => $category ?? $defaultCategory,
            'generator' => $generator,
            'recipe' => array_merge(self::defaultRecipe($generator), is_array($overrides['recipe'] ?? null) ? $overrides['recipe'] : []),
            'seed' => (int) ($overrides['seed'] ?? 1),
            'variants' => max(1, min(8, (int) ($overrides['variants'] ?? 3))),
            'material' => is_array($overrides['material'] ?? null)
                ? $overrides['material']
                : ['parts' => new \stdClass(), 'size' => 512],
            'collision' => is_array($overrides['collision'] ?? null)
                ? $overrides['collision']
                : ['kind' => $defaultCollision, 'minSize' => 0.25],
            'lod' => is_array($overrides['lod'] ?? null)
                ? $overrides['lod']
                : $defaultLod,
            'shadows' => (bool) ($overrides['shadows'] ?? ($generator !== 'grass')),
        ];

        return new self([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'data' => $data,
        ]);
    }

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .prop JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('.prop document must be a JSON object.');
        }

        return new self($decoded);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        $data = &$this->envelope['data'];
        if (isset($patch['recipe']) && is_array($patch['recipe'])) {
            $data['recipe'] = array_merge((array) ($data['recipe'] ?? []), $patch['recipe']);
            unset($patch['recipe']);
        }
        foreach (['category', 'seed', 'variants', 'material', 'collision', 'lod', 'shadows'] as $field) {
            if (array_key_exists($field, $patch) && $patch[$field] !== null) {
                $data[$field] = $patch[$field];
            }
        }
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->envelope;
    }

    public function toJson(): string
    {
        return json_encode($this->envelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private static function defaultRecipe(string $generator): array
    {
        return match ($generator) {
            'rock' => [
                'detail' => 2,
                'height' => 1.5,
                'lumps' => 0.45,
                'chips' => 0.25,
                'flatBottom' => true,
                'faceted' => true,
                'squash' => 0.85,
                'stretch' => 1.1,
                'color' => '#6d6963',
                'darkColor' => '#3f3d39',
                'moss' => 0.2,
                'mossColor' => '#4a5f32',
            ],
            'grass' => [
                'height' => 0.45,
                'blades' => 10,
                'segments' => 4,
                'spread' => 0.35,
                'lean' => 0.25,
                'droop' => 0.3,
                'bladeWidth' => 0.08,
                'heightVariation' => 0.25,
                'width' => 0.4,
                'color' => '#4d7c34',
                'tipShade' => 0.55,
                'tipColor' => '#84a94c',
                'tipAmount' => 0.35,
            ],
            'tree' => [
                'height' => 9.0,
                'barkKind' => 'plates',
                'crown' => [
                    'shape' => 'round',
                    'width' => 0.65,
                    'start' => 0.35,
                    'irregular' => 0.25,
                ],
                'nodes' => [
                    ['kind' => 'trunk', 'height' => 1.0, 'radius' => 0.08, 'taper' => 0.5, 'bend' => 0.1],
                    ['kind' => 'branch', 'count' => 6, 'start' => 0.35, 'length' => 0.45, 'angle' => 48],
                    ['kind' => 'leaf', 'density' => 1.0, 'size' => 0.25],
                ],
                'leafShape' => 'sprays',
                'barkColor' => '#5b4636',
                'barkDark' => '#35271e',
                'leafColor' => '#3c6e2f',
                'leafColor2' => '#5c8d3e',
            ],
            'model' => [
                'models' => [],
                'reduction' => 0.5,
                'doubleSided' => false,
            ],
            default => [],
        };
    }
}
