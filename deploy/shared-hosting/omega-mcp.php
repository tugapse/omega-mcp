<?php

/**
 * Docroot shim for shared PHP hosting environments where symlinks are disabled.
 * Place this file in your web docroot and point $mcpRoot to your omega-mcp directory.
 */

$mcpRoot = dirname(__DIR__, 3) . '/omega/mcp';
if (!is_file($mcpRoot . '/public/index.php')) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode(['detail' => 'Omega MCP installation not found.']);
    exit;
}

require $mcpRoot . '/public/index.php';
