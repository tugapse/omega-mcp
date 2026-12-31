<?php

namespace Omega\Mcp\Domain\Project;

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
    private function __construct(array $envelope)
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
        try {
            $decoded = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Invalid .project JSON: '.$e->getMessage(), 0, $e);
        }
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('.project document must be a JSON object.');
        }

        return new self($decoded);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        $data = is_array($this->envelope['data'] ?? null) ? $this->envelope['data'] : [];
        foreach ($patch as $key => $value) {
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
        return json_encode($this->envelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
