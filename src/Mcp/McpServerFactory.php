<?php

namespace Omega\Mcp\Mcp;

use Mcp\Server\Server;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\Cache\Adapter\ProxyAdapter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Builds the stateless MCP Server wired to Symfony's container and cached attribute discovery. */
final class McpServerFactory
{
    private const DISCOVERED = ['Mcp/Tool', 'Mcp/Resource', 'Mcp/Prompt'];
    public const VERSION = '0.3.0';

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
            ->setPaginationLimit(200)
            ->setContainer($this->container)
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
