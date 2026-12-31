<?php

namespace Omega\Mcp\Domain\Project;

use Omega\Mcp\Schema\EngineJson;
use Omega\Mcp\Schema\ValueShape;

/**
 * Pure domain model for Omega Editor Settings/Project.project (format: "omega.project", version: 1).
 */
final class ProjectSettingsDocument
{
    public const FORMAT = 'omega.project';
    public const VERSION = 1;
    public const DEFAULT_PATH = 'Settings/Project.project';

    /** @var array<string, mixed> */
    private array $envelope;

    /** @param array<string, mixed> $envelope */
    private function __construct(array $envelope, private readonly EngineJson $json = new EngineJson())
    {
        if (($envelope['format'] ?? null) !== self::FORMAT) {
            throw new \InvalidArgumentException('Invalid .project document: expected format "omega.project".');
        }
        $this->envelope = $envelope;
    }

    /** @param array<string, mixed> $overrides */
    public static function create(array $overrides = []): self
    {
        $defaults = [
            'dimension' => '3d',
            'sortingLayers' => ['Default'],
            'pixelsPerUnit' => 100,
            'pixelArt' => false,
            'loading' => [
                'scene' => null,
                'skip' => [],
            ],
        ];

        return new self([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'data' => array_replace_recursive($defaults, $overrides),
        ]);
    }

    public static function fromJson(string $json): self
    {
        $reader = new EngineJson();

        return new self($reader->decode($json, '.project'), $reader);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        $data = is_array($this->envelope['data'] ?? null) ? $this->envelope['data'] : [];
        foreach ($patch as $key => $value) {
            $value = ValueShape::fit($data[$key] ?? null, $value, (string) $key);
            if (is_array($value) && isset($data[$key]) && is_array($data[$key]) && !array_is_list($value)) {
                $data[$key] = array_replace_recursive($data[$key], $value);
            } else {
                $data[$key] = $value;
            }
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
