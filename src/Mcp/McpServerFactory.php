<?php

namespace Omega\Mcp\Mcp;

use Mcp\Server\Server;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Builds the stateless MCP Server wired to Symfony's container and cached attribute discovery. */
final class McpServerFactory
{
    public const VERSION = '0.2.0';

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
            ->setDiscovery($srcDir, ['Mcp/Tool', 'Mcp/Resource', 'Mcp/Prompt'], cache: $this->cache)
            ->build();
    }
}
