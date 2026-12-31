<?php

namespace Omega\Mcp\Domain\Cubemap;

use Omega\Mcp\Schema\EngineJson;

/**
 * Pure domain model for Omega Engine .cubemap documents (format: "omega.cubemap", version: 1).
 * Uses canonical engine CUBEMAP_SIDES: front (-Z), right (+X), back (+Z), left (-X), top (+Y), bottom (-Y).
 */
final class CubemapDocument
{
    public const FORMAT = 'omega.cubemap';
    public const VERSION = 1;

    /** @var list<string> */
    public const SIDES = ['front', 'right', 'back', 'left', 'top', 'bottom'];

    /** @var array<string, mixed> */
    private array $envelope;

    /** @param array<string, mixed> $envelope */
    private function __construct(array $envelope, private readonly EngineJson $json = new EngineJson())
    {
        if (($envelope['format'] ?? null) !== self::FORMAT) {
            throw new \InvalidArgumentException('Invalid .cubemap document: expected format "omega.cubemap".');
        }
        $this->envelope = $envelope;
    }

    /** @param array<string, string> $sides */
    public static function create(array $sides = []): self
    {
        $normalized = [];
        foreach (self::SIDES as $side) {
            $normalized[$side] = isset($sides[$side]) ? (string) $sides[$side] : '';
        }

        return new self([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'data' => [
                'sides' => $normalized,
            ],
        ]);
    }

    public static function fromJson(string $json): self
    {
        $reader = new EngineJson();

        return new self($reader->decode($json, '.cubemap'), $reader);
    }

    /** @param array<string, string> $sides */
    public function updateSides(array $sides): void
    {
        $current = is_array($this->envelope['data']['sides'] ?? null) ? $this->envelope['data']['sides'] : [];
        foreach ($sides as $side => $uri) {
            if (!in_array($side, self::SIDES, true)) {
                throw new \InvalidArgumentException("Unknown cubemap side '$side'. Expected: ".implode(', ', self::SIDES).'.');
            }
            $current[$side] = (string) $uri;
        }
        $this->envelope['data']['sides'] = $current;
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->envelope;
    }

    public function toJson(): string
    {
        return $this->json->encode($this->envelope, pretty: true);
    }
}
