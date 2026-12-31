<?php

namespace Omega\Mcp\Mcp;

use Mcp\Schema\Content\Content;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\Capability\Registry\ElementReference;
use Mcp\Server\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Server\Capability\Registry\ToolReference;
use Mcp\Server\Exception\ToolCallException;
use Mcp\Server\RequestContext;
use Mcp\Schema\Exception\ExceptionInterface as McpException;
use Omega\Mcp\Backend\BackendException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Runs the tools and shapes their answers: a refusal reaches the client with its reason, and
 * results are sent as compact JSON (the SDK indents them, which a model pays for in tokens).
 */
final class ToolAnswers implements ReferenceHandlerInterface
{
    public function __construct(private readonly ReferenceHandlerInterface $tools)
    {
    }

    public function handle(ElementReference $reference, array $arguments): mixed
    {
        if (!$reference instanceof ToolReference) {
            return $this->tools->handle($reference, $arguments);
        }

        try {
            $result = $this->tools->handle($reference, $arguments);
        } catch (McpException $e) {
            throw $e;
        } catch (\InvalidArgumentException|BackendException|HttpExceptionInterface $e) {
            throw self::isForTheClient($e) ? new ToolCallException($e->getMessage(), 0, $e) : $e;
        }

        return self::isPlainData($result) ? self::compact($reference, $result, $arguments) : $result;
    }

    /** What failed inside the server stays in its log. */
    private static function isForTheClient(\Throwable $e): bool
    {
        $status = match (true) {
            $e instanceof BackendException => $e->statusCode,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 400,
        };

        return $status < 500 && $e->getMessage() !== '';
    }

    private static function isPlainData(mixed $result): bool
    {
        return is_array($result) && array_filter($result, static fn (mixed $item) => $item instanceof Content) === [];
    }

    /**
     * @param array<mixed>         $result
     * @param array<string, mixed> $arguments
     */
    private static function compact(ToolReference $reference, array $result, array $arguments): CallToolResult
    {
        $version = (new RequestContext($arguments['_session'], $arguments['_request']))->getProtocolVersion();
        $json = json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        return new CallToolResult([new TextContent($json)], structuredContent: $reference->extractStructuredContent($result, $version));
    }
}
