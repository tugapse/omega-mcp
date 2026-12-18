<?php

namespace App\Mcp;

use Mcp\Server\Server;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Builds the stateless MCP Server wired to Symfony's container and cached attribute discovery. */
final class McpServerFactory
{
    public function __construct(
        #[Autowire(service: 'service_container')]
        private readonly ContainerInterface $container,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function create(): Server
    {
        return Server::builder()
            ->setServerInfo('omega-mcp', '0.1.0')
            ->setPaginationLimit(200)
            ->setContainer($this->container)
            ->setDiscovery($this->projectDir.'/src', ['Mcp/Tool', 'Mcp/Resource', 'Mcp/Prompt'], cache: $this->cache)
            ->build();
    }
}
