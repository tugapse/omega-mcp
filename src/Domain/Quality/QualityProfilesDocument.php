<?php

namespace Omega\Mcp\Domain\Quality;

/**
 * Pure domain model for Omega Editor .quality profile documents (format: "omega.quality", version: 1).
 */
final class QualityProfilesDocument
{
    public const FORMAT = 'omega.quality';
    public const VERSION = 1;
    public const DEFAULT_PATH = 'Settings/Quality.quality';

    /** @var array<string, mixed> */
    private array $envelope;

    /** @param array<string, mixed> $envelope */
    private function __construct(array $envelope)
    {
        if (($envelope['format'] ?? null) !== self::FORMAT) {
            throw new \InvalidArgumentException('Invalid .quality document: expected format "omega.quality".');
        }
        $this->envelope = $envelope;
    }

    /** @param array<string, mixed> $overrides */
    public static function create(array $overrides = []): self
    {
        $defaults = [
            'defaultProfile' => 'Medium',
            'profiles' => [],
        ];

        return new self([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'data' => array_merge($defaults, $overrides),
        ]);
    }

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .quality JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('.quality document must be a JSON object.');
        }

        return new self($decoded);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        $data = is_array($this->envelope['data'] ?? null) ? $this->envelope['data'] : [];
        foreach ($patch as $key => $value) {
            $data[$key] = $value;
        }
        $this->envelope['data'] = $data;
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
