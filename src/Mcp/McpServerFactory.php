<?php

namespace Omega\Mcp\Mcp;

use Mcp\Server\Capability\Registry\ReferenceHandler;
use Mcp\Server\Server;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\Cache\Adapter\ProxyAdapter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Builds the stateless MCP Server wired to Symfony's container and cached attribute discovery. */
final class McpServerFactory
{
    private const DISCOVERED = ['Mcp/Tool', 'Mcp/Resource', 'Mcp/Prompt'];
    public const VERSION = '0.4.0';
    private const INSTRUCTIONS = <<<'TEXT'
        Projects of the Omega game engine: scenes, prefabs, scripts and other assets.
        - Find ids first: project_list, then asset_list (compact=true, with type or search), then scene_summary (parent, search or behaviour narrow a big scene).
        - Entities can be named by uuid, or by name when only one has it. Rotations are Euler degrees, colours [r, g, b, a] from 0 to 1. The camera looks along its +Z: with rotation y 180 it faces -Z.
        - For more than one change to a scene use scene_edit: one call, saved together or not at all. End with scene_validate.
        - Every edit answers the new sha256 of the file. Pass it as expectedSha256 in the next one, so that changes the user makes in the editor at the same time are not overwritten; on a conflict read again.
        - An error says what was wrong with the call. "warnings" in an answer are things that were saved but may not do what you meant.
        - Scripts are TypeScript; the editor compiles them when it opens the project or presses Play. omega://docs/behaviours lists the built-in behaviours.
        - A whole project goes in and out through project_export and project_import, which give a shell command to run.
        TEXT;

    public function __construct(
        #[Autowire(service: 'service_container')]
        private readonly ContainerInterface $container,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    public function create(): Server
    {
        // Use the package's own src/ directory so discovery works both standalone and when installed under vendor/.
        $srcDir = dirname(__DIR__);

        return Server::builder()
            ->setServerInfo('omega-mcp', self::VERSION)
            ->setInstructions(self::INSTRUCTIONS)
            ->setPaginationLimit(200)
            ->setContainer($this->container)
            ->setReferenceHandler(new ToolAnswers(new ReferenceHandler($this->container)))
            ->setDiscovery($srcDir, self::DISCOVERED, cache: $this->discoveryCache($srcDir))
            ->build();
    }

    /**
     * What was discovered stays in the cache, also after an update of the package: each version of
     * these files has its own place there, or new tools would never be seen.
     */
    private function discoveryCache(string $srcDir): CacheItemPoolInterface
    {
        $newest = 0;
        foreach (self::DISCOVERED as $dir) {
            foreach (glob("$srcDir/$dir/*.php") ?: [] as $file) {
                $newest = max($newest, (int) filemtime($file));
            }
        }

        return new ProxyAdapter($this->cache, sprintf('omega_mcp_%s_%d_', str_replace('.', '_', self::VERSION), $newest));
    }
}
