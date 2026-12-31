<?php

namespace Omega\Mcp\Domain\Script;

/** Generates valid Omega Engine TypeScript script templates. */
final class ScriptTemplates
{
    public static function render(string $template, string $className): string
    {
        return match ($template) {
            'game' => <<<TS
import { Engine } from 'omega-game-engine';

export class Game extends Engine {
    public override initialize(): boolean {
        return super.initialize();
    }
}
TS,
            'behaviour' => <<<TS
import { ClassType, EntityBehaviour, ObjectInstanciator } from 'omega-game-engine';

export class {$className} extends EntityBehaviour {
    protected override _className = '{$className}';

    public speed = 1;

    public static override instanciate(): {$className} {
        return new {$className}();
    }

    public override initialize(): boolean {
        return true;
    }

    public override update(elapsed: number): void {
        if (!this.scene?.isRunning) {
            return;
        }
        // Update logic while running
    }

    public override toJsonObject(): Record<string, unknown> {
        return this.serializeAutomatically();
    }

    public override fromJson(json: Record<string, unknown>): void {
        super.fromJson(json);
        this.deserializeAutomatically(json);
    }
}

ObjectInstanciator.addDependency('{$className}', {$className}.instanciate, {
    name: '{$className}',
    type: ClassType.EntityBehaviour,
    path: 'Scripts/{$className}',
    description: '{$className} behaviour',
});
TS,
            'class' => <<<TS
import { JsonSerializable } from 'omega-game-engine';

export class {$className} extends JsonSerializable {
    protected override _className = '{$className}';
}
TS,
            default => throw new \InvalidArgumentException("Unknown script template '$template'. Expected: game, behaviour, class."),
        };
    }
}
