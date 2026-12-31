<?php

namespace Omega\Mcp\Controller;

use Omega\Mcp\Auth\TokenContext;
use Omega\Mcp\Mcp\McpServerFactory;
use Mcp\Server\Transport\Http\Middleware\PassthroughMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class McpController
{
    public function __construct(
        private readonly McpServerFactory $serverFactory,
        private readonly TokenContext $tokenContext,
        #[Autowire(env: 'OMEGA_PUBLIC_ORIGIN')]
        private readonly string $publicOrigin,
    ) {
    }

    #[Route('/mcp', methods: ['POST', 'OPTIONS', 'GET', 'DELETE'])]
    public function handle(Request $request): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return new Response('', 204, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'POST, OPTIONS',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type, Accept, Mcp-Protocol-Version',
            ]);
        }

        $token = $this->extractBearerToken($request);
        if ($token === null) {
            return $this->unauthorized($request);
        }

        $psr17 = new Psr17Factory();
        $psrRequest = (new PsrHttpFactory($psr17, $psr17, $psr17, $psr17))->createRequest($request);
        $transport = new StreamableHttpTransport(
            request: $psrRequest,
            responseFactory: $psr17,
            streamFactory: $psr17,
            middleware: [new PassthroughMiddleware()],
        );

        $this->tokenContext->set($token);
        try {
            $psrResponse = $this->serverFactory->create()->run($transport);
        } finally {
            $this->tokenContext->clear();
        }

        return (new HttpFoundationFactory())->createResponse($psrResponse);
    }

    private function extractBearerToken(Request $request): ?string
    {
        $header = $request->headers->get('Authorization', '');
        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return null;
        }

        return $matches[1];
    }

    private function unauthorized(Request $request): JsonResponse
    {
        $origin = rtrim($this->publicOrigin !== '' ? $this->publicOrigin : $request->getSchemeAndHttpHost(), '/');
        $metadataUrl = $origin.'/.well-known/oauth-protected-resource';

        return new JsonResponse(
            ['detail' => 'Not authenticated'],
            401,
            ['WWW-Authenticate' => sprintf('Bearer resource_metadata="%s"', $metadataUrl)],
        );
    }
}
