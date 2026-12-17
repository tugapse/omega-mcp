# Omega MCP Server

Stateless PHP 8.5 **Model Context Protocol (MCP)** server for the Omega Game Engine & Editor ecosystem (`omega-api`, `omega-editor`, `omega-engine`).

Enables AI coding agents (Claude Code, Antigravity, Cursor, VS Code, etc.) to inspect and edit Omega projects, assets, `.scene` hierarchies, geometric primitives, built-in and custom behaviours, `.prefab` assets, terrain settings/biomes/caves/`.relief` recipes, `.prop` recipes / `.prop.bin` headers, TypeScript scripts, 3D audio (`Build/sound.json`), and game build closure (`Build/settings.json`) entirely server-side — without requiring a browser.

## Architecture

- **Transport**: MCP **Streamable HTTP (stateless)** (`POST /mcp`, built on the official `mcp/sdk` v0.10 + Symfony 7.4) — works on standard PHP-FPM / shared PHP hosting without `proc_open` or persistent daemons. Also includes a CLI `stdio` entrypoint (`bin/omega-mcp`) for local development.
- **Backend**: `HttpApiBackend` (behind `OmegaBackendInterface`) talks to `omega-api` over REST, forwarding the caller's `Authorization: Bearer ...` header and enforcing optional `expectedSha256` optimistic conflict checks on writes.
- **Authentication**:
  - **OAuth 2.1 + PKCE (`S256`)** (recommended for interactive MCP clients): exposes RFC 9728 `/.well-known/oauth-protected-resource` discovery and returns `401 WWW-Authenticate: Bearer resource_metadata="..."` when unauthenticated so clients open the Omega Editor approval screen automatically.
  - **Personal Access Tokens (`omg_pat_...`)** or standard `omega-api` JWTs via `Authorization: Bearer <token>`.
- **Capabilities**: **63 MCP Tools**, **3 MCP Resources**, and **3 MCP Prompts** — see [docs/tools-reference.md](docs/tools-reference.md).

## Connecting an MCP Client

### 1. Remote Streamable HTTP (OAuth 2.1 + PKCE)

Point your MCP client at the hosted endpoint:

```json
{
  "mcpServers": {
    "omega": {
      "url": "https://editor.omegagameengine.com/mcp"
    }
  }
}
```

On first connection, the client automatically opens the Omega authorization page in your browser to grant access.

### 2. Remote or Local Streamable HTTP (Personal Access Token)

If your client does not use interactive OAuth, pass a Personal Access Token (`omg_pat_...`) in the `Authorization` header:

```json
{
  "mcpServers": {
    "omega": {
      "url": "https://editor.omegagameengine.com/mcp",
      "headers": {
        "Authorization": "Bearer omg_pat_your_token_here"
      }
    }
  }
}
```

### 3. Local `stdio` Mode (CLI)

You can also run `omega-mcp` locally over `stdio` against a local or remote `omega-api`:

```json
{
  "mcpServers": {
    "omega-local": {
      "command": "php",
      "args": ["/path/to/omega-mcp/bin/omega-mcp"],
      "env": {
        "OMEGA_API_BASE_URL": "http://127.0.0.1:8080/api",
        "OMEGA_MCP_TOKEN": "omg_pat_your_token_here"
      }
    }
  }
}
```

## Local Development

### With Docker

```bash
composer install --no-scripts
docker compose up -d
# MCP endpoint: http://127.0.0.1:8081/mcp
# Health check: http://127.0.0.1:8081/mcp/health
```

### Configuration (`.env.local`)

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV` | `dev` | `dev` or `prod` |
| `APP_SECRET` | `change-me-in-env-local` | Symfony application secret |
| `OMEGA_API_BASE_URL` | `http://127.0.0.1:8080/api` | Base URL of `omega-api` |
| `OMEGA_PUBLIC_ORIGIN` | `http://127.0.0.1:8080` | Public origin advertised in OAuth metadata & `WWW-Authenticate` |
| `OMEGA_MCP_TOKEN` | *(empty)* | Bearer token used by `bin/omega-mcp` (`stdio` mode only) |

### Running Tests

```bash
php vendor/bin/phpunit
```

## Deployment

Generic deployment templates are included under `deploy/`:

- **Shared PHP hosting (Apache / LiteSpeed, no symlinks, no `proc_open`)**:
  - Install dependencies with `composer install --no-dev --no-scripts --optimize-autoloader`.
  - Copy `deploy/shared-hosting/omega-mcp.php` into your web docroot and adjust `$mcpRoot`.
  - Add the rewrite rules from `deploy/shared-hosting/htaccess-snippet.conf` before the SPA fallback rule.
- **Nginx + PHP-FPM**: see `deploy/nginx/omega-mcp-location.conf`.

## Known Server-Side Boundaries (Phase 1)

- **Script compilation (`Scripts/*.ts` → `Build/scripts.js`)**: `omega-mcp` creates/edits TypeScript scripts and reports when `Build/scripts.js` is stale; Omega Editor compiles `Build/scripts.js` in the browser (`esbuild-wasm`) on open, revision reload, or Play/Build.
- **Procedural prop baking (`.prop` → `.prop.bin`)**: `omega-mcp` creates/edits `.prop` recipes and inspects `.prop.bin` (`OPRP` v1) headers; mesh/texture baking runs in Omega Editor.
- **3D model import (`.fbx`/`.dae` → `.prefab`)**, **heightfield/erosion baking**, and **WebGL thumbnails**: handled in Omega Editor.
