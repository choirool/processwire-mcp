<?php
// Basic configuration file for local development and runtime settings.
// In production, override via environment variables or a secure store.

declare(strict_types=1);

return [
    // Server transport mode: stdio | http
    'transport' => getenv('MCP_TRANSPORT') ?: 'stdio',

    // HTTP transport settings
    'host' => getenv('MCP_HOST') ?: '127.0.0.1',
    'port' => intval(getenv('MCP_PORT') ?: 8080),

    // Authentication (simple token example)
    'auth_token' => getenv('MCP_AUTH_TOKEN') ?: 'change-me-in-prod',

    // Discovery/scanning options
    'tool_paths' => [
        __DIR__ . '/src/Tools'
    ],

    // Logging settings
    'log_file' => __DIR__ . '/storage/mcp.log'
];
