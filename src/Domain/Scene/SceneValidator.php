<?php

namespace Omega\Mcp\Domain\Scene;

/**
 * Validates structural and referential integrity of an Omega .scene document.
 */
final class SceneValidator
{
    /**
     * @param list<string> $projectAssetIds known asset UUIDs in the project
     * @return array{valid: bool, errors: list<string>, warnings: list<string>}
     */
    public static function validate(SceneDocument $scene, array $projectAssetIds = []): array
    {
        $raw = $scene->raw();
        $errors = [];
        $warnings = [];

        if (!is_array($raw['meshMaps'] ?? null)) {
            $errors[] = 'Missing required top-level "meshMaps" object (SceneManager.loadScene requires it).';
        }

        $objects = (array) ($raw['objects'] ?? []);
        $transforms = [];
        $parentMap = [];
        $hasMainCamera = false;
        $hasAnyCamera = false;

        foreach ($objects as $i => $e) {
            $label = ($e['name'] ?? "entity#$i").' ('.($e['uuid'] ?? 'no-uuid').')';
            $tUuid = $e['transform']['uuid'] ?? null;
            if (!is_string($tUuid) || $tUuid === '') {
                $errors[] = "Entity $label is missing transform.uuid.";
            } else {
                $transforms[$tUuid] = $label;
                if (isset($e['transform']['parent']) && is_string($e['transform']['parent']) && $e['transform']['parent'] !== '') {
                    $parentMap[$tUuid] = $e['transform']['parent'];
                }
            }

            if (($e['className'] ?? null) === 'Camera' && ($e['active'] ?? true)) {
                $hasAnyCamera = true;
                if (($e['isMain'] ?? false) === true) {
                    $hasMainCamera = true;
                }
            }
        }

        // Check orphan parents and cycles
        foreach ($parentMap as $childT => $parentT) {
            if (!isset($transforms[$parentT])) {
                $errors[] = "Entity {$transforms[$childT]} references missing parent transform '$parentT'.";
                continue;
            }
            $visited = [$childT => true];
            $curr = $parentT;
            while (isset($parentMap[$curr])) {
                if (isset($visited[$curr])) {
                    $errors[] = "Cycle detected in transform hierarchy involving {$transforms[$childT]}.";
                    break;
                }
                $visited[$curr] = true;
                $curr = $parentMap[$curr];
            }
        }

        if (!$hasAnyCamera) {
            $warnings[] = 'Scene has no active Camera entity.';
        } elseif (!$hasMainCamera) {
            $warnings[] = 'Scene has a Camera, but none is marked isMain=true (engine will fall back to the first active camera).';
        }

        // Check asset://<uuid> references against project asset index
        if ($projectAssetIds !== []) {
            $known = array_flip($projectAssetIds);
            $json = $scene->toJson();
            if (preg_match_all('#asset:(?://|\\\\/\\\\/)([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})#i', $json, $m)) {
                foreach (array_unique(array_map('strtolower', $m[1])) as $refId) {
                    if (!isset($known[$refId])) {
                        $errors[] = "Broken asset reference: asset://$refId does not exist in project.";
                    }
                }
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }
}
