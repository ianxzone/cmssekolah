<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MCP Server Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Model Context Protocol (MCP) HTTP endpoint (/mcp).
    | Set MCP_API_TOKEN in your .env file to enable authenticated AI access.
    |
    */

    'token' => env('MCP_API_TOKEN'),

    'server_name' => env('MCP_SERVER_NAME', 'sdit-cms-mcp'),

    'server_version' => '1.0.0',

    'protocol_version' => '2025-03-26',

    'default_author_id' => (int) env('MCP_DEFAULT_AUTHOR_ID', 1),

    'rate_limit_per_minute' => (int) env('MCP_RATE_LIMIT', 60),
];
