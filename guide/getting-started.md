# Getting Started

`omega-mcp` is a stateless PHP 8.5 / Symfony 7.4 MCP server exposing **82 tools**, **3 resources**, and **3 prompts** over Streamable HTTP (`POST /mcp`) and CLI `stdio` (`bin/omega-mcp`).

## 1. Remote Streamable HTTP (OAuth 2.1 + PKCE)

Recommended for interactive MCP clients:

```json
{
  "mcpServers": {
    "omega": {
      "url": "https://editor.omegagameengine.com/mcp"
    }
  }
}
```

When unauthenticated, `/mcp` responds with `401 WWW-Authenticate: Bearer resource_metadata="..."` pointing to `/.well-known/oauth-protected-resource`, allowing the client to open the Omega Editor approval screen automatically.

## 2. Personal Access Token (`omg_pat_...`)

For headless agents or clients without OAuth discovery:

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

## 3. Local Development & Custom Ports

By default, `docker-compose.yml` exposes port `8081` and connects to `omega-api` on `http://host.docker.internal:8080/api`. If another session is already using those ports, override them via environment variables:

```bash
OMEGA_MCP_PORT=8091 \
OMEGA_DOCKER_API_BASE_URL=http://host.docker.internal:8090/api \
OMEGA_DOCKER_PUBLIC_ORIGIN=http://127.0.0.1:8091 \
docker compose up -d
```

Verify health:

```bash
curl -s http://127.0.0.1:8091/mcp/health
curl -s http://127.0.0.1:8091/.well-known/oauth-protected-resource
```

## 4. Optimistic Concurrency (`expectedSha256`)

All text/scene/script write tools accept an optional `expectedSha256`. Pass the `sha256` returned by the preceding read so concurrent edits in Omega Editor are never silently overwritten (the server responds with `409 Conflict`).

## 5. Large Scene Payloads

Nginx deployments should keep `client_max_body_size 32m;` on `location ^~ /mcp` (included in `deploy/nginx/omega-mcp-location.conf` and `docker/nginx/default.conf`) so multi-megabyte painted terrain scenes do not trigger `413 Content Too Large`.

## 6. Moving a Whole Project

`project_export` and `project_import` copy a project, also from one server to another (a local one and the live one). They return a link and a `curl` command, so the files never go through the model:

1. `project_export` on the first server; run its `command` to save the zip.
2. `project_import` on the second; run its `command` with the path of that zip. The answer is the new project.

A link works once and for ten minutes. Exporting needs `projects:read` and `assets:read`, importing `projects:write`; a token restricted to some projects cannot import.
