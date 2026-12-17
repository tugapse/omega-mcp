# Omega MCP Server

Stateless PHP 8.5 Model Context Protocol (MCP) server for the Omega Game Engine & Editor ecosystem.

- **Transport**: MCP Streamable HTTP (stateless `POST /mcp`) + CLI `stdio` (`bin/omega-mcp`).
- **Backend**: `HttpApiBackend` talking to `omega-api` over REST (abstracted via `OmegaBackendInterface`).
- **Auth**: Forwards `Authorization: Bearer ...` (OAuth 2.1 + PKCE access tokens, Personal Access Tokens, or JWTs) to `omega-api`, exposing RFC 9728 `/.well-known/oauth-protected-resource` discovery.

## Local Development

```bash
composer install
php bin/phpunit
```
