<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;

/**
 * ExampleTools — provides a few sample MCP tools to be discovered by the server.
 */
class ExampleTools
{
    #[McpTool(name: "server_info", description: "Get basic server info")] 
    public static function serverInfo(): array
    {
        return [
            'name' => 'ProcessWire MCP Server (scaffold)',
            'version' => '0.1.0',
            'php' => PHP_VERSION,
            'tools' => ['server_info', 'echo', 'update_page_field (simulated)']
        ];
    }

    #[McpTool(name: "echo", description: "Echo back a message (safe example)")]
    public static function echoMessage(string $message = ''): array
    {
        return ['echo' => $message];
    }

    // This example shows a write tool that should be locked in production by role checks
    #[McpTool(name: "update_page_field", description: "Simulate updating a page field (requires role)")]
    public static function updatePageField(int $id, string $field, $value): array
    {
        // In a real ProcessWire environment you would locate and update the page via $pages
        // Here we simulate a successful update response.
        return [
            'success' => true,
            'page_id' => $id,
            'field' => $field,
            'value' => $value
        ];
    }
}
