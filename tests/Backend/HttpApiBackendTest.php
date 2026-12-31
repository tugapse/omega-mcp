<?php

namespace Omega\Mcp\Tests\Backend;

use Omega\Mcp\Auth\TokenContext;
use Omega\Mcp\Backend\BackendException;
use Omega\Mcp\Backend\HttpApiBackend;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpApiBackendTest extends TestCase
{
    public function testForwardsBearerTokenAndMapsErrors(): void
    {
        $capturedAuth = null;
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$capturedAuth): MockResponse {
            $capturedAuth = $options['normalized_headers']['authorization'][0] ?? null;
            if (str_ends_with($url, '/projects')) {
                return new MockResponse(json_encode([['id' => 'p1', 'name' => 'World']]));
            }

            return new MockResponse(json_encode(['detail' => 'Not found']), ['http_code' => 404]);
        });

        $tokens = new TokenContext();
        $tokens->set('omg_pat_abc_123');
        $backend = new HttpApiBackend($http, $tokens, 'http://omega-api.test/api');

        $projects = $backend->listProjects();
        self::assertSame('Authorization: Bearer omg_pat_abc_123', $capturedAuth);
        self::assertCount(1, $projects);

        $this->expectException(BackendException::class);
        $this->expectExceptionCode(404);
        $backend->getProject('missing');
    }

    public function testLinksOfTheApiCanBeReachedFromOutsideOfDocker(): void
    {
        $asked = [];
        $http = new MockHttpClient(function (string $method, string $url) use (&$asked): MockResponse {
            $asked[] = "$method $url";

            return new MockResponse(json_encode(['url' => 'http://host.docker.internal:8080/api/transfers/abc', 'filename' => 'a.omega.zip', 'expiresAt' => 'x']));
        });
        $tokens = new TokenContext();
        $tokens->set('omg_pat_abc_123');
        $backend = new HttpApiBackend($http, $tokens, 'http://host.docker.internal:8080/api');

        self::assertSame('http://localhost:8080/api/transfers/abc', $backend->createExportLink('p1')['url']);
        self::assertSame('http://localhost:8080/api/transfers/abc', $backend->createImportLink('Copy')['url']);
        self::assertSame(['POST http://host.docker.internal:8080/api/projects/p1/export-link', 'POST http://host.docker.internal:8080/api/projects/import-link'], $asked);
    }

    public function testWriteAssetTextDetectsSha256Conflict(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'projectId' => 'p1',
                'totalAssets' => 1,
                'totalSizeBytes' => 10,
                'folders' => [],
                'assets' => [
                    ['id' => 'a1', 'virtualPath' => 'Scripts/main.ts', 'sha256' => 'current-sha'],
                ],
            ])),
        ]);

        $tokens = new TokenContext();
        $tokens->set('omg_pat_abc_123');
        $backend = new HttpApiBackend($http, $tokens, 'http://omega-api.test/api');

        $this->expectException(BackendException::class);
        $this->expectExceptionCode(409);
        $backend->writeAssetText('p1', 'a1', 'new content', 'stale-sha');
    }
}
