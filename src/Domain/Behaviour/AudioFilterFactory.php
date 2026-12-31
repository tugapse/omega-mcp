<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/** Builds serializable Omega Engine AudioFilter objects. */
final class AudioFilterFactory
{
    /** @var list<string> */
    public const SUPPORTED = [
        'LowPassFilter',
        'HighPassFilter',
        'BandPassFilter',
        'EchoFilter',
        'ReverbFilter',
        'DistortionFilter',
    ];

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public static function create(string $className, array $params = []): array
    {
        $base = [
            ...EngineValueFactory::base($className, (string) ($params['name'] ?? $className)),
            'enabled' => (bool) ($params['enabled'] ?? true),
        ];

        return match ($className) {
            'LowPassFilter', 'HighPassFilter' => [
                ...$base,
                'frequency' => (float) ($params['frequency'] ?? 1000.0),
                'resonance' => (float) ($params['resonance'] ?? 0.0),
            ],
            'BandPassFilter' => [
                ...$base,
                'frequency' => (float) ($params['frequency'] ?? 1000.0),
                'width' => (float) ($params['width'] ?? 2.0),
            ],
            'EchoFilter' => [
                ...$base,
                'time' => min(2.0, max(0.0, (float) ($params['time'] ?? 0.3))),
                'feedback' => min(0.95, max(0.0, (float) ($params['feedback'] ?? 0.4))),
                'mix' => min(1.0, max(0.0, (float) ($params['mix'] ?? 0.4))),
            ],
            'ReverbFilter' => [
                ...$base,
                'duration' => min(10.0, max(0.1, (float) ($params['duration'] ?? 2.0))),
                'decay' => max(0.1, (float) ($params['decay'] ?? 2.0)),
                'mix' => min(1.0, max(0.0, (float) ($params['mix'] ?? 0.4))),
            ],
            'DistortionFilter' => [
                ...$base,
                'amount' => min(1.0, max(0.0, (float) ($params['amount'] ?? 0.3))),
            ],
            default => throw new \InvalidArgumentException(sprintf(
                "Unknown audio filter '%s'. Supported: %s.",
                $className,
                implode(', ', self::SUPPORTED),
            )),
        };
    }
}
