<?php

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class OAuthResourceMetadataController
{
    public function __construct(
        #[Autowire(env: 'OMEGA_PUBLIC_ORIGIN')]
        private readonly string $publicOrigin,
    ) {
    }

    /** RFC 9728 OAuth 2.0 Protected Resource Metadata for MCP clients. */
    #[Route('/.well-known/oauth-protected-resource', methods: ['GET'])]
    public function protectedResource(Request $request): JsonResponse
    {
        $origin = rtrim($this->publicOrigin !== '' ? $this->publicOrigin : $request->getSchemeAndHttpHost(), '/');

        return new JsonResponse([
            'resource' => $origin.'/mcp',
            'authorization_servers' => [$origin],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => [
                'projects:read',
                'projects:write',
                'projects:delete',
                'assets:read',
                'assets:write',
                'scenes:write',
                'scripts:write',
            ],
        ]);
    }

    #[Route('/mcp/health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'Healthy',
            'service' => 'Omega MCP',
            'transport' => 'streamable-http-stateless',
        ]);
    }
}
