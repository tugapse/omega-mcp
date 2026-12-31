<?php

namespace Omega\Mcp\Mcp\Attribute;

use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/** A tool that removes something or replaces a whole file: a client should ask first. */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class DestructiveTool extends McpTool
{
    public function __construct(string $name, string $description)
    {
        parent::__construct(name: $name, description: $description, annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, openWorldHint: false));
    }
}
