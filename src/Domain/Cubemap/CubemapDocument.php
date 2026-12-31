<?php

namespace Omega\Mcp\Domain\Cubemap;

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
    private function __construct(array $envelope)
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
        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .cubemap JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('.cubemap document must be a JSON object.');
        }

        return new self($decoded);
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
        return json_encode($this->envelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
