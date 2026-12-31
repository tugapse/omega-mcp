<?php

namespace Omega\Mcp\Mcp\Attribute;

use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/** A tool that adds or changes things, but does not remove or replace a whole file. */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class EditTool extends McpTool
{
    public function __construct(string $name, string $description)
    {
        parent::__construct(name: $name, description: $description, annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, openWorldHint: false));
    }
}
