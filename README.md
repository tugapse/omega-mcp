# Omega MCP Server

Stateless PHP 8.5 **Model Context Protocol (MCP)** server for the Omega Game Engine & Editor ecosystem (`omega-api`, `omega-editor`, `omega-engine`).

Enables AI coding agents (Claude Code, Antigravity, Cursor, VS Code, etc.) to inspect and edit Omega projects, assets, `.scene` hierarchies, geometric primitives, all ~43 built-in behaviours (3D, UI, 2D, terrain) and custom scripts, `.prefab` assets, terrain settings/biomes/caves/`.relief` recipes, `.prop` 0.39 recipes / `.prop.bin` headers, TypeScript scripts (`Scripts/` and `Packages/`), `.vscript` and `.shadergraph` inspection, `Settings/Project.project`, `.quality` profiles, `.cubemap` assets, library packages, 3D audio (`Build/sound.json`), and game build closure (`Build/settings.json`) entirely server-side — without requiring a browser.

> **Compatibility:** Aligned with **Omega Engine 10.1**, **Omega Editor 0.39**, and **Omega API 1.18**.

## Documentation

- **Practical Guide**: [guide/README.md](guide/README.md) (getting started, scenes & behaviours, terrain & props, scripts/graphs/packages, project config & build).
- **Tools Reference**: [docs/tools-reference.md](docs/tools-reference.md) (**82 MCP Tools**, **3 MCP Resources**, **3 MCP Prompts**).

## Architecture

- **Transport**: MCP **Streamable HTTP (stateless)** (`POST /mcp`, built on the official `mcp/sdk` v0.10 + Symfony 7.4) — works on standard PHP-FPM / shared PHP hosting without `proc_open` or persistent daemons. Also includes a CLI `stdio` entrypoint (`bin/omega-mcp`) for local development.
- **Backend**: `HttpApiBackend` (behind `OmegaBackendInterface`) talks to `omega-api` over REST, forwarding the caller's `Authorization: Bearer ...` header and enforcing optional `expectedSha256` optimistic conflict checks on writes.
- **Authentication**:
  - **OAuth 2.1 + PKCE (`S256`)** (recommended for interactive MCP clients): exposes RFC 9728 `/.well-known/oauth-protected-resource` discovery and returns `401 WWW-Authenticate: Bearer resource_metadata="..."` when unauthenticated so clients open the Omega Editor approval screen automatically.
  - **Personal Access Tokens (`omg_pat_...`)** or standard `omega-api` JWTs via `Authorization: Bearer <token>`.
- **Capabilities**: **82 MCP Tools**, **3 MCP Resources**, and **3 MCP Prompts** — see [docs/tools-reference.md](docs/tools-reference.md).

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

### 3. Local `stdio` Mode (CLI or Docker)

You can also run `omega-mcp` locally over `stdio` against a local or remote `omega-api`.

With PHP installed locally:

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

Or via Docker (no local PHP required):

```json
{
  "mcpServers": {
    "omega-local-docker": {
      "command": "docker",
      "args": [
        "compose",
        "-f", "/path/to/omega-mcp/docker-compose.yml",
        "run", "--rm", "-T", "--no-deps",
        "-e", "OMEGA_API_BASE_URL=http://host.docker.internal:8080/api",
        "-e", "OMEGA_MCP_TOKEN=omg_pat_your_token_here",
        "app", "php", "bin/omega-mcp"
      ]
    }
  }
}
```

## Local Development

### Running with Docker (No Local PHP Required)

1. Build the PHP 8.5 image and install Composer dependencies inside the container:

```bash
docker compose build
docker compose run --rm --no-deps app composer install --no-interaction --no-scripts
```

2. Start the MCP server (`nginx` + `php-fpm` on port `8081` by default, talking to `omega-api` on `http://host.docker.internal:8080/api`):

```bash
docker compose up -d
```

To point at a different `omega-api` URL or port:

```bash
OMEGA_MCP_PORT=8081 \
OMEGA_API_BASE_URL=http://host.docker.internal:8080/api \
OMEGA_PUBLIC_ORIGIN=http://127.0.0.1:8081 \
docker compose up -d
```

3. Verify the server is healthy:

```bash
curl -s http://127.0.0.1:8081/mcp/health
curl -s http://127.0.0.1:8081/.well-known/oauth-protected-resource
```

4. Stop the stack when done:

```bash
docker compose down
```

### Configuration (`.env.local`)

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV` | `dev` | `dev` or `prod` |
| `APP_SECRET` | `change-me-in-env-local` | Symfony application secret |
| `OMEGA_API_BASE_URL` | `http://127.0.0.1:8080/api` | Base URL of `omega-api` (`http://host.docker.internal:8080/api` in Docker) |
| `OMEGA_PUBLIC_ORIGIN` | `http://127.0.0.1:8080` | Public origin advertised in OAuth metadata & `WWW-Authenticate` |
| `OMEGA_MCP_TOKEN` | *(empty)* | Bearer token used by `bin/omega-mcp` (`stdio` mode only) |
| `OMEGA_MCP_PORT` | `8081` | Host port exposed by `docker-compose.yml` |

### Running Tests

With Docker:

```bash
docker compose run --rm --no-deps app php vendor/bin/phpunit
```

Or with local PHP 8.2+:

```bash
php vendor/bin/phpunit
```

To also run the live end-to-end suite (`tests/E2E/LiveApiMcpE2eTest.php`) against a running `omega-api` and `omega-mcp` stack (e.g. on isolated ports):

```bash
OMEGA_E2E_API_URL=http://127.0.0.1:18080/api \
OMEGA_E2E_MCP_URL=http://127.0.0.1:18081 \
php vendor/bin/phpunit
```

## Deployment

Generic deployment templates are included under `deploy/`:

- **Shared PHP hosting (Apache / LiteSpeed, no symlinks, no `proc_open`)**:
  - Install dependencies with `composer install --no-dev --no-scripts --optimize-autoloader`.
  - Copy `deploy/shared-hosting/omega-mcp.php` into your web docroot and adjust `$mcpRoot`.
  - Add the rewrite rules from `deploy/shared-hosting/htaccess-snippet.conf` before the SPA fallback rule.
- **Nginx + PHP-FPM**: see `deploy/nginx/omega-mcp-location.conf`.

## Known Server-Side Boundaries

- **Script & Visual Script compilation (`Scripts/*.ts`, `Packages/**/*.ts`, `*.vscript` → `Build/scripts.js`)**: `omega-mcp` creates/edits TypeScript scripts, inspects `.vscript` graphs, and reports when `Build/scripts.js` is stale; Omega Editor compiles `Build/scripts.js` in the browser (`esbuild-wasm`) on open, save, revision reload, or Play/Build.
- **Shader Graph compilation (`.shadergraph` → `.shader.json`)**: `omega-mcp` inspects `.shadergraph`/`.shadernode` documents and attaches `GraphShader`/`GraphMaterial`; GLSL code generation runs in Omega Editor.
- **Procedural prop baking (`.prop` → `.prop.bin`)**: `omega-mcp` creates/edits `.prop` recipes and inspects `.prop.bin` (`OPRP` v1) headers; mesh/texture baking runs in Omega Editor.
- **3D model import (`.glb`/`.fbx`/`.dae` → `.prefab`)**, **heightfield/erosion baking**, and **WebGL thumbnails**: handled in Omega Editor.
