<?php
namespace Mcp\Server\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION | \Attribute::TARGET_CLASS)]
class McpTool
{
    public function __construct(public ?string $name = null, public ?string $description = null)
    {
    }
}
