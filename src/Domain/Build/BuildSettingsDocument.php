<?php

namespace Omega\Mcp\Domain\Build;

/**
 * Pure domain model for Build/settings.json matching omega-editor's BuildSettingsFile.
 */
final class BuildSettingsDocument
{
    public const VIRTUAL_PATH = 'Build/settings.json';

    /** @var array{excludedScenes: list<string>, include: list<string>, background: ?string} */
    private array $data;

    /** @param array<string, mixed> $data */
    private function __construct(array $data)
    {
        $bg = $data['background'] ?? null;
        $this->data = [
            'excludedScenes' => array_values(array_unique(array_map('strval', (array) ($data['excludedScenes'] ?? [])))),
            'include' => array_values(array_unique(array_map('strval', (array) ($data['include'] ?? [])))),
            'background' => is_string($bg) && trim($bg) !== '' ? trim($bg) : null,
        ];
    }

    public static function defaults(): self
    {
        return new self([]);
    }

    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true);

        return new self(is_array($decoded) ? $decoded : []);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        if (isset($patch['excludedScenes']) && is_array($patch['excludedScenes'])) {
            $this->data['excludedScenes'] = array_values(array_unique(array_map('strval', $patch['excludedScenes'])));
        }
        if (isset($patch['include']) && is_array($patch['include'])) {
            $this->data['include'] = array_values(array_unique(array_map('strval', $patch['include'])));
        }
        if (array_key_exists('background', $patch)) {
            $bg = $patch['background'];
            $this->data['background'] = is_string($bg) && trim($bg) !== '' ? trim($bg) : null;
        }
    }

    /** @return array{excludedScenes: list<string>, include: list<string>, background: ?string} */
    public function raw(): array
    {
        return $this->data;
    }

    public function toJson(): string
    {
        return json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
