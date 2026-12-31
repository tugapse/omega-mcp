<?php

namespace Omega\Mcp\Domain\Audio;

use Omega\Mcp\Domain\Behaviour\AudioFilterFactory;
use Omega\Mcp\Schema\EngineJson;
use Omega\Mcp\Schema\KnownFields;

/**
 * Pure domain model for Build/sound.json matching omega-editor's SoundSettingsReader.
 */
final class SoundSettingsDocument
{
    public const VIRTUAL_PATH = 'Build/sound.json';

    /** @var array<string, mixed> */
    private array $data;

    /** @param array<string, mixed> $data */
    private function __construct(array $data, private readonly EngineJson $json = new EngineJson())
    {
        $this->data = [
            'master' => self::clamp((float) ($data['master'] ?? 1.0), 0.0, 1.0),
            'sfx' => self::clamp((float) ($data['sfx'] ?? 1.0), 0.0, 2.0),
            'music' => self::clamp((float) ($data['music'] ?? 1.0), 0.0, 2.0),
            'synth' => self::clamp((float) ($data['synth'] ?? 1.0), 0.0, 2.0),
            'maxVoices' => max(1, min(128, (int) ($data['maxVoices'] ?? 32))),
            'presets' => self::normalizePresets((array) ($data['presets'] ?? [])),
        ];
    }

    public static function defaults(): self
    {
        return new self([]);
    }

    public static function fromJson(string $json): self
    {
        $reader = new EngineJson();

        return new self($reader->decode($json, 'Build/sound.json'), $reader);
    }

    /** @param array<string, mixed> $patch */
    public function update(array $patch): void
    {
        KnownFields::require($patch, ['master', 'sfx', 'music', 'synth', 'maxVoices', 'presets'], 'Build/sound.json');
        if (isset($patch['master'])) {
            $this->data['master'] = self::clamp((float) $patch['master'], 0.0, 1.0);
        }
        foreach (['sfx', 'music', 'synth'] as $bus) {
            if (isset($patch[$bus])) {
                $this->data[$bus] = self::clamp((float) $patch[$bus], 0.0, 2.0);
            }
        }
        if (isset($patch['maxVoices'])) {
            $this->data['maxVoices'] = max(1, min(128, (int) $patch['maxVoices']));
        }
        if (isset($patch['presets']) && is_array($patch['presets'])) {
            $this->data['presets'] = self::normalizePresets($patch['presets']);
        }
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->data;
    }

    public function toJson(): string
    {
        return $this->json->encode($this->data, pretty: true);
    }

    private static function clamp(float $v, float $min, float $max): float
    {
        return max($min, min($max, $v));
    }

    /**
     * @param array<int, mixed> $presets
     * @return list<array{name: string, filters: list<array<string, mixed>>}>
     */
    private static function normalizePresets(array $presets): array
    {
        $out = [];
        foreach ($presets as $p) {
            if (!is_array($p) || !isset($p['name']) || trim((string) $p['name']) === '') {
                continue;
            }
            $filters = [];
            foreach ((array) ($p['filters'] ?? []) as $f) {
                if (!is_array($f) || !isset($f['className'])) {
                    continue;
                }
                $built = AudioFilterFactory::create((string) $f['className'], $f);
                unset($built['uuid'], $built['_uuid']);
                $filters[] = $built;
            }
            $out[] = ['name' => trim((string) $p['name']), 'filters' => $filters];
        }

        return $out;
    }
}
