<?php

namespace Omega\Mcp\Backend;

use Omega\Mcp\Auth\TokenContext;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Talks to omega-api over REST, forwarding the caller's Bearer token.
 */
final class HttpApiBackend implements OmegaBackendInterface
{
    private readonly string $baseUrl;

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly TokenContext $tokenContext,
        #[Autowire(env: 'OMEGA_API_BASE_URL')] string $baseUrl,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function listTemplates(): array
    {
        return $this->jsonRequest('GET', '/project-templates');
    }

    public function listProjects(): array
    {
        return $this->jsonRequest('GET', '/projects');
    }

    public function getProject(string $projectId): array
    {
        return $this->jsonRequest('GET', "/projects/$projectId");
    }

    public function createProject(array $payload): array
    {
        return $this->jsonRequest('POST', '/projects', ['json' => $payload]);
    }

    public function updateProject(string $projectId, array $payload): array
    {
        return $this->jsonRequest('PATCH', "/projects/$projectId", ['json' => $payload]);
    }

    public function duplicateProject(string $projectId, ?string $name = null): array
    {
        $payload = $name !== null ? ['name' => $name] : [];

        return $this->jsonRequest('POST', "/projects/$projectId/duplicate", ['json' => $payload]);
    }

    public function deleteProject(string $projectId): array
    {
        return $this->jsonRequest('DELETE', "/projects/$projectId");
    }

    public function createExportLink(string $projectId): array
    {
        return $this->reachable($this->jsonRequest('POST', "/projects/$projectId/export-link"));
    }

    public function createImportLink(?string $name = null): array
    {
        return $this->reachable($this->jsonRequest('POST', '/projects/import-link', ['json' => array_filter(['name' => $name])]));
    }

    public function getProjectRevision(string $projectId): array
    {
        return $this->jsonRequest('GET', "/projects/$projectId/revision");
    }

    public function listAssets(string $projectId): array
    {
        return $this->jsonRequest('GET', "/projects/$projectId/assets");
    }

    public function listTrash(string $projectId): array
    {
        $data = $this->jsonRequest('GET', "/projects/$projectId/assets/trash");

        return $data['assets'] ?? [];
    }

    public function readAssetText(string $projectId, string $assetId): string
    {
        $response = $this->rawRequest('GET', "/projects/$projectId/assets/$assetId/text");

        return $response->getContent(false);
    }

    public function readAssetBinary(string $projectId, string $assetId): string
    {
        $response = $this->rawRequest('GET', "/projects/$projectId/assets/$assetId");

        return $response->getContent(false);
    }

    public function writeAssetText(string $projectId, string $assetId, string $text, ?string $expectedSha256 = null): array
    {
        if ($expectedSha256 !== null && $expectedSha256 !== '') {
            $index = $this->listAssets($projectId);
            foreach ($index['assets'] as $asset) {
                if (($asset['id'] ?? null) === $assetId) {
                    $current = (string) ($asset['sha256'] ?? '');
                    if (!hash_equals($expectedSha256, $current)) {
                        throw new BackendException(
                            "Conflict: asset sha256 changed (expected $expectedSha256, current $current). Re-read the asset before writing.",
                            409,
                        );
                    }
                    break;
                }
            }
        }

        return $this->jsonRequest('PUT', "/projects/$projectId/assets/$assetId/text", [
            'json' => ['text' => $text],
        ]);
    }

    public function uploadAsset(
        string $projectId,
        string $virtualPath,
        string $content,
        ?string $assetType = null,
        string $onConflict = 'fail',
    ): array {
        $filename = basename($virtualPath);
        $fields = [
            'file' => new DataPart($content, $filename),
            'virtual_path' => $virtualPath,
            'on_conflict' => $onConflict,
        ];
        if ($assetType !== null && $assetType !== '') {
            $fields['asset_type'] = $assetType;
        }

        $form = new FormDataPart($fields);

        return $this->jsonRequest('POST', "/projects/$projectId/assets", [
            'headers' => $form->getPreparedHeaders()->toArray(),
            'body' => $form->bodyToIterable(),
        ]);
    }

    public function moveAsset(string $projectId, string $assetId, array $payload): array
    {
        return $this->jsonRequest('PATCH', "/projects/$projectId/assets/$assetId", ['json' => $payload]);
    }

    public function deleteAsset(string $projectId, string $assetId, bool $permanent = false): array
    {
        $query = $permanent ? '?permanent=1' : '';

        return $this->jsonRequest('DELETE', "/projects/$projectId/assets/$assetId$query");
    }

    public function restoreAsset(string $projectId, string $assetId): array
    {
        return $this->jsonRequest('POST', "/projects/$projectId/assets/$assetId/restore");
    }

    public function getAssetUsages(string $projectId, string $assetId): array
    {
        $data = $this->jsonRequest('GET', "/projects/$projectId/assets/$assetId/usages");

        return $data['usages'] ?? [];
    }

    public function createFolder(string $projectId, string $path): array
    {
        return $this->jsonRequest('POST', "/projects/$projectId/assets/folders", ['json' => ['path' => $path]]);
    }

    public function moveFolder(string $projectId, string $from, string $to): array
    {
        return $this->jsonRequest('PATCH', "/projects/$projectId/assets/folders", ['json' => ['from' => $from, 'to' => $to]]);
    }

    public function deleteFolder(string $projectId, string $path): array
    {
        return $this->jsonRequest('DELETE', "/projects/$projectId/assets/folders?path=".rawurlencode($path));
    }

    public function listPackages(): array
    {
        return $this->jsonRequest('GET', '/packages');
    }

    public function createPackage(array $payload): array
    {
        return $this->jsonRequest('POST', '/packages', ['json' => $payload]);
    }

    public function publishPackage(string $packageId, array $payload): array
    {
        return $this->jsonRequest('PUT', "/packages/$packageId/contents", ['json' => $payload]);
    }

    public function updatePackage(string $packageId, array $payload): array
    {
        return $this->jsonRequest('PATCH', "/packages/$packageId", ['json' => $payload]);
    }

    public function deletePackage(string $packageId): array
    {
        return $this->jsonRequest('DELETE', "/packages/$packageId");
    }

    public function listInstalledPackages(string $projectId): array
    {
        return $this->jsonRequest('GET', "/projects/$projectId/packages");
    }

    public function installPackage(string $projectId, string $packageId): array
    {
        return $this->jsonRequest('POST', "/projects/$projectId/packages/$packageId");
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function jsonRequest(string $method, string $path, array $options = []): array
    {
        $response = $this->rawRequest($method, $path, $options);
        $raw = $response->getContent(false);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The API makes a link with the host name it was asked on. The one that Docker has for the
     * computer it runs on means nothing outside of the container.
     *
     * @param array<string, mixed> $link
     * @return array<string, mixed>
     */
    private function reachable(array $link): array
    {
        $link['url'] = str_replace('//host.docker.internal', '//localhost', (string) ($link['url'] ?? ''));

        return $link;
    }

    /** @param array<string, mixed> $options */
    private function rawRequest(string $method, string $path, array $options = []): ResponseInterface
    {
        $token = $this->tokenContext->get();
        if ($token === null) {
            throw new BackendException('Not authenticated: missing Bearer token.', 401);
        }

        $headers = $options['headers'] ?? [];
        $headers['Authorization'] = 'Bearer '.$token;
        $headers['Accept'] = 'application/json';
        $options['headers'] = $headers;

        $response = $this->http->request($method, $this->baseUrl.$path, $options);
        $status = $response->getStatusCode();
        if ($status >= 400) {
            $body = $response->getContent(false);
            $decoded = json_decode($body, true);
            $detail = is_array($decoded)
                ? (string) ($decoded['detail'] ?? $decoded['message'] ?? $decoded['title'] ?? "Omega API error ($status)")
                : "Omega API error ($status)";

            throw new BackendException($detail, $status);
        }

        return $response;
    }
}
