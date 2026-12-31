<?php

namespace Omega\Mcp\Mcp\Attribute;

use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/** A tool that changes nothing: a client may run it without asking. */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class ReadTool extends McpTool
{
    public function __construct(string $name, string $description)
    {
        parent::__construct(name: $name, description: $description, annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false));
    }
}
