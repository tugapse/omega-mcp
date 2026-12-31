<?php

namespace Omega\Mcp\Domain\Quality;

use Omega\Mcp\Schema\EngineJson;
use Omega\Mcp\Schema\ValueShape;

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
    private function __construct(array $envelope, private readonly EngineJson $json = new EngineJson())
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
        $reader = new EngineJson();

        return new self($reader->decode($json, '.quality'), $reader);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        $data = is_array($this->envelope['data'] ?? null) ? $this->envelope['data'] : [];
        foreach ($patch as $key => $value) {
            $value = ValueShape::fit($data[$key] ?? null, $value, (string) $key);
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
        return $this->json->encode($this->envelope, pretty: true);
    }
}
