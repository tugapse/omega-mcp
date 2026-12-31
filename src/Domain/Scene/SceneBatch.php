<?php

namespace Omega\Mcp\Domain\Scene;

/** Applies a list of operations to one scene, in order; the entities it makes can be named and used by the next ones. */
final class SceneBatch
{
    /** @var array<string, string> name of the operation => method of SceneOperations */
    public const OPERATIONS = [
        'create' => 'create',
        'create_primitive' => 'createPrimitive',
        'instantiate_prefab' => 'instantiatePrefab',
        'update' => 'update',
        'reparent' => 'reparent',
        'duplicate' => 'duplicate',
        'delete' => 'delete',
        'add_behaviour' => 'addBehaviour',
        'update_behaviour' => 'updateBehaviour',
        'remove_behaviour' => 'removeBehaviour',
    ];
    public const MAX_OPERATIONS = 500;

    /** Arguments that hold an entity, where "$name" stands for one made before. */
    private const ENTITY_ARGUMENTS = ['entity', 'parentEntity', 'newParentEntity'];

    /** @var array<string, string> "$name" => entity uuid */
    private array $made = [];

    public function __construct(private readonly SceneOperations $operations)
    {
    }

    /**
     * @param array<mixed> $list
     * @return list<array<string, mixed>> a short line for each operation
     */
    public function run(array $list): array
    {
        if ($list === [] || !array_is_list($list) || count($list) > self::MAX_OPERATIONS) {
            throw new \InvalidArgumentException(sprintf('operations must be a list of 1 to %d operations.', self::MAX_OPERATIONS));
        }

        $results = [];
        foreach ($list as $i => $operation) {
            try {
                $results[] = $this->runOne(is_array($operation) ? $operation : throw new \InvalidArgumentException('not an object.'));
            } catch (\InvalidArgumentException $e) {
                $label = is_array($operation) && is_string($operation['op'] ?? null) ? " ({$operation['op']})" : '';
                throw new \InvalidArgumentException("Operation $i$label: {$e->getMessage()} Nothing was saved.", 0, $e);
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $operation
     * @return array<string, mixed>
     */
    private function runOne(array $operation): array
    {
        $name = $operation['op'] ?? null;
        $method = is_string($name) ? self::OPERATIONS[$name] ?? null : null;
        if ($method === null) {
            throw new \InvalidArgumentException('"op" must be one of: '.implode(', ', array_keys(self::OPERATIONS)).'.');
        }
        $as = $operation['as'] ?? null;
        unset($operation['op'], $operation['as']);
        foreach (self::ENTITY_ARGUMENTS as $argument) {
            if (is_string($operation[$argument] ?? null) && str_starts_with($operation[$argument], '$')) {
                $operation[$argument] = $this->made[$operation[$argument]] ?? throw new \InvalidArgumentException("No operation before this one made '{$operation[$argument]}'.");
            }
        }
        self::checkArguments($method, $operation);

        try {
            $result = $this->operations->$method(...$operation);
        } catch (\TypeError $e) {
            throw new \InvalidArgumentException('an argument has the wrong type: '.preg_replace('/^.*Argument #\d+ \(\$(\w+)\)( must be .*?), called in.*$/s', '$1$2', $e->getMessage()).'.', 0, $e);
        }

        if (is_string($as) && $as !== '' && isset($result['entity'])) {
            $this->made['$'.ltrim($as, '$')] = (string) $result['entity']['uuid'];
        }

        return ['op' => $name, ...self::brief($result)];
    }

    /** @param array<string, mixed> $arguments */
    private static function checkArguments(string $method, array $arguments): void
    {
        $known = $missing = [];
        foreach ((new \ReflectionMethod(SceneOperations::class, $method))->getParameters() as $parameter) {
            $known[] = $parameter->getName();
            if (!$parameter->isOptional() && !array_key_exists($parameter->getName(), $arguments)) {
                $missing[] = $parameter->getName();
            }
        }
        if ($missing !== []) {
            throw new \InvalidArgumentException('missing '.implode(', ', $missing).'.');
        }
        $unknown = array_diff(array_map(strval(...), array_keys($arguments)), $known);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('unknown argument '.implode(', ', $unknown).'. It takes: '.implode(', ', $known).'.');
        }
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private static function brief(array $result): array
    {
        $entity = $result['entity'] ?? null;
        $behaviour = $result['behaviour'] ?? null;

        return match (true) {
            $entity !== null => [
                'entity' => $entity['uuid'],
                'name' => $entity['name'] ?? '',
                'behaviours' => array_map(static fn (array $b) => ['className' => $b['className'] ?? '', 'uuid' => $b['uuid'] ?? ''], $entity['behaviours'] ?? []),
            ],
            $behaviour !== null => ['behaviour' => $behaviour['uuid'] ?? null, 'className' => $behaviour['className'] ?? null],
            default => $result,
        };
    }
}
