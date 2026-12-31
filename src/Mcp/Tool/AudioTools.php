<?php

namespace Omega\Mcp\Mcp\Tool;

use Omega\Mcp\Backend\OmegaBackendInterface;
use Omega\Mcp\Domain\Audio\SoundSettingsDocument;
use Omega\Mcp\Domain\Behaviour\BehaviourFactory;
use Omega\Mcp\Domain\Scene\SceneDocument;
use Mcp\Server\Capability\Attribute\McpTool;

/** MCP tools for Build/sound.json project sound settings and 3D AudioEmitterBehaviour configuration. */
final class AudioTools
{
    public function __construct(
        private readonly OmegaBackendInterface $backend,
    ) {
    }

    /** @return array<string, mixed> */
    #[McpTool(name: 'sound_settings_get', description: 'Read Build/sound.json project sound settings (volumes, maxVoices, filter presets), or defaults if not created yet.')]
    public function getSoundSettings(string $projectId): array
    {
        $asset = $this->findSoundAsset($projectId);
        if ($asset === null) {
            return [
                'exists' => false,
                'virtualPath' => SoundSettingsDocument::VIRTUAL_PATH,
                'settings' => SoundSettingsDocument::defaults()->raw(),
            ];
        }

        $doc = SoundSettingsDocument::fromJson($this->backend->readAssetText($projectId, $asset['id']));

        return [
            'exists' => true,
            'assetId' => $asset['id'],
            'sha256' => $asset['sha256'] ?? null,
            'virtualPath' => SoundSettingsDocument::VIRTUAL_PATH,
            'settings' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, mixed> $settings Fields: master (0..1), sfx/music/synth (0..2), maxVoices (1..128), presets ([{name, filters[]}])
     * @return array<string, mixed>
     */
    #[McpTool(name: 'sound_settings_update', description: 'Create or update Build/sound.json project sound settings and audio filter presets.')]
    public function updateSoundSettings(
        string $projectId,
        array $settings,
        ?string $expectedSha256 = null,
    ): array {
        $existing = $this->findSoundAsset($projectId);
        $doc = $existing !== null
            ? SoundSettingsDocument::fromJson($this->backend->readAssetText($projectId, $existing['id']))
            : SoundSettingsDocument::defaults();

        $doc->update($settings);
        $saved = $existing !== null
            ? $this->backend->writeAssetText($projectId, $existing['id'], $doc->toJson(), $expectedSha256)
            : $this->backend->uploadAsset($projectId, SoundSettingsDocument::VIRTUAL_PATH, $doc->toJson(), 'text', 'replace');

        return [
            'assetId' => $saved['id'] ?? $existing['id'] ?? null,
            'sha256' => $saved['sha256'] ?? null,
            'settings' => $doc->raw(),
        ];
    }

    /**
     * @param array<string, mixed> $config AudioEmitterBehaviour options: clips ([{name, uri}]), volume, pitch, loop, playOnStart, bus, spatial, minDistance, maxDistance, rolloff, cone, reverb, filters
     * @return array<string, mixed>
     */
    #[McpTool(name: 'audio_emitter_configure', description: 'Add or update an AudioEmitterBehaviour on an entity in a scene with typed 3D audio and filter settings.')]
    public function configureAudioEmitter(
        string $projectId,
        string $sceneAssetId,
        string $entity,
        array $config,
        ?string $expectedSha256 = null,
    ): array {
        $scene = SceneDocument::fromJson($this->backend->readAssetText($projectId, $sceneAssetId));
        $behaviour = BehaviourFactory::create('AudioEmitterBehaviour', $config);

        $scene->mutateEntity($entity, static function (array &$e) use ($behaviour): void {
            foreach ($e['behaviours'] ?? [] as $i => $b) {
                if (($b['className'] ?? null) === 'AudioEmitterBehaviour') {
                    $behaviour['uuid'] = $b['uuid'];
                    $e['behaviours'][$i] = $behaviour;

                    return;
                }
            }
            $e['behaviours'][] = $behaviour;
        });

        $saved = $this->backend->writeAssetText($projectId, $sceneAssetId, $scene->toJson(), $expectedSha256);

        return [
            'sha256' => $saved['sha256'] ?? null,
            'behaviour' => $behaviour,
        ];
    }

    /** @return array<string, mixed>|null */
    private function findSoundAsset(string $projectId): ?array
    {
        $index = $this->backend->listAssets($projectId);
        foreach ($index['assets'] as $a) {
            if (($a['virtualPath'] ?? null) === SoundSettingsDocument::VIRTUAL_PATH) {
                return $a;
            }
        }

        return null;
    }
}
