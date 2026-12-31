<?php

namespace Omega\Mcp\Auth;

/**
 * Holds the Bearer token for the current MCP request (HTTP request or CLI stdio session).
 */
final class TokenContext
{
    private ?string $token = null;

    public function set(?string $token): void
    {
        $this->token = $token !== '' ? $token : null;
    }

    public function get(): ?string
    {
        return $this->token;
    }

    public function clear(): void
    {
        $this->token = null;
    }
}
