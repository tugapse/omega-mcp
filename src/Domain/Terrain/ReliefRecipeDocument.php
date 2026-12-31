<?php

namespace Omega\Mcp\Domain\Terrain;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Pure domain model for an Omega Editor .relief recipe document (format: "omega.relief", version: 1).
 */
final class ReliefRecipeDocument
{
    public const FORMAT = 'omega.relief';
    public const VERSION = 1;

    /** @var array<string, mixed> */
    private array $envelope;

    /** @param array<string, mixed> $envelope */
    private function __construct(array $envelope)
    {
        if (($envelope['format'] ?? null) !== self::FORMAT) {
            throw new \InvalidArgumentException('Invalid .relief document: expected format "omega.relief".');
        }
        $this->envelope = $envelope;
    }

    /** @param list<array<string, mixed>> $layers */
    public static function create(array $layers = []): self
    {
        if ($layers === []) {
            $layers = [self::defaultLayer('Base Relief')];
        }

        return new self([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'data' => ['layers' => array_values($layers)],
        ]);
    }

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .relief JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('.relief document must be a JSON object.');
        }

        return new self($decoded);
    }

    /** @param list<array<string, mixed>> $layers */
    public function setLayers(array $layers): void
    {
        $this->envelope['data']['layers'] = array_values($layers);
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
    public static function defaultLayer(string $name = 'Layer 1'): array
    {
        return [
            'id' => EngineValueFactory::uuid(),
            'name' => $name,
            'visible' => true,
            'relief' => [
                'seed' => 1,
                'scale' => 180.0,
                'amplitude' => 35.0,
                'base' => 0.0,
                'octaves' => 4,
                'persistence' => 0.5,
                'ridges' => 0.0,
                'sharpness' => 1.0,
                'warp' => 0.0,
                'island' => 0.0,
            ],
            'blend' => 'replace',
            'strength' => 1.0,
            'shapes' => [['kind' => 'whole']],
        ];
    }
}
