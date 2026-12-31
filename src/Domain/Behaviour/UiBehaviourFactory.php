<?php

namespace Omega\Mcp\Domain\Behaviour;

use Omega\Mcp\Schema\EngineValueFactory;

/**
 * Factory for Omega Engine UI behaviours (screen/world-space UI and loading screens).
 */
final class UiBehaviourFactory
{
    /** @var list<string> */
    public const CLASSES = [
        'UiCanvas',
        'UiRect',
        'UiPanel',
        'UiImage',
        'UiText',
        'UiProgress',
        'UiButton',
        'UiToggle',
        'UiSlider',
        'UiInput',
        'UiLayout',
        'UiScroll',
        'UiAppear',
        'LoadingProgressBehaviour',
    ];

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $properties
     * @return array<string, mixed>|null
     */
    public static function create(string $className, array $base, array $properties): ?array
    {
        if (!in_array($className, self::CLASSES, true)) {
            return null;
        }

        $defaults = match ($className) {
            'UiCanvas' => [
                'space' => (string) ($properties['space'] ?? 'screen'),
                'scaleMode' => (string) ($properties['scaleMode'] ?? 'scale'),
                'referenceWidth' => (float) ($properties['referenceWidth'] ?? 1280.0),
                'referenceHeight' => (float) ($properties['referenceHeight'] ?? 720.0),
                'sortOrder' => (int) ($properties['sortOrder'] ?? 0),
                'interactive' => (bool) ($properties['interactive'] ?? true),
            ],
            'UiRect' => [
                'anchorMin' => $properties['anchorMin'] ?? [0.5, 0.5],
                'anchorMax' => $properties['anchorMax'] ?? [0.5, 0.5],
                'pivot' => $properties['pivot'] ?? [0.5, 0.5],
                'offset' => $properties['offset'] ?? [0.0, 0.0],
                'size' => $properties['size'] ?? [200.0, 60.0],
            ],
            'UiPanel' => [
                'color' => isset($properties['color']) && is_array($properties['color'])
                    ? EngineValueFactory::normalizeColor($properties['color'])
                    : EngineValueFactory::color(0.12, 0.14, 0.18, 0.85),
                'radius' => (float) ($properties['radius'] ?? 6.0),
                'borderWidth' => (float) ($properties['borderWidth'] ?? 0.0),
            ],
            'UiImage' => [
                'imageUri' => (string) ($properties['imageUri'] ?? ''),
                'color' => isset($properties['color']) && is_array($properties['color'])
                    ? EngineValueFactory::normalizeColor($properties['color'])
                    : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
                'mode' => (string) ($properties['mode'] ?? 'stretch'),
            ],
            'UiText' => [
                'text' => (string) ($properties['text'] ?? 'Text'),
                'fontSize' => (float) ($properties['fontSize'] ?? 24.0),
                'color' => isset($properties['color']) && is_array($properties['color'])
                    ? EngineValueFactory::normalizeColor($properties['color'])
                    : EngineValueFactory::color(1.0, 1.0, 1.0, 1.0),
                'align' => (string) ($properties['align'] ?? 'center'),
                'verticalAlign' => (string) ($properties['verticalAlign'] ?? 'middle'),
            ],
            'UiProgress' => [
                'value' => (float) ($properties['value'] ?? 0.5),
                'min' => (float) ($properties['min'] ?? 0.0),
                'max' => (float) ($properties['max'] ?? 1.0),
                'direction' => (string) ($properties['direction'] ?? 'leftToRight'),
            ],
            'UiButton' => [
                'interactable' => (bool) ($properties['interactable'] ?? true),
            ],
            'UiToggle' => [
                'checked' => (bool) ($properties['checked'] ?? false),
                'interactable' => (bool) ($properties['interactable'] ?? true),
                'group' => (string) ($properties['group'] ?? ''),
            ],
            'UiSlider' => [
                'value' => (float) ($properties['value'] ?? 0.5),
                'min' => (float) ($properties['min'] ?? 0.0),
                'max' => (float) ($properties['max'] ?? 1.0),
                'step' => (float) ($properties['step'] ?? 0.0),
                'interactable' => (bool) ($properties['interactable'] ?? true),
            ],
            'UiInput' => [
                'value' => (string) ($properties['value'] ?? ''),
                'placeholder' => (string) ($properties['placeholder'] ?? ''),
                'maxLength' => (int) ($properties['maxLength'] ?? 128),
                'interactable' => (bool) ($properties['interactable'] ?? true),
            ],
            'UiLayout' => [
                'direction' => (string) ($properties['direction'] ?? 'column'),
                'gap' => (float) ($properties['gap'] ?? 8.0),
                'padding' => $properties['padding'] ?? [8.0, 8.0, 8.0, 8.0],
                'align' => (string) ($properties['align'] ?? 'start'),
                'justify' => (string) ($properties['justify'] ?? 'start'),
            ],
            'UiScroll' => [
                'horizontal' => (bool) ($properties['horizontal'] ?? false),
                'vertical' => (bool) ($properties['vertical'] ?? true),
            ],
            'UiAppear' => [
                'kind' => (string) ($properties['kind'] ?? 'fade'),
                'duration' => (float) ($properties['duration'] ?? 0.25),
                'delay' => (float) ($properties['delay'] ?? 0.0),
            ],
            'LoadingProgressBehaviour' => [
                'text' => (string) ($properties['text'] ?? '{percent}%'),
            ],
        };

        $extra = $properties;
        unset($extra['type'], $extra['className'], $extra['uuid'], $extra['name'], $extra['active']);

        return [...$base, ...$extra, ...$defaults];
    }
}
