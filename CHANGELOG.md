# Changelog

## 0.1.3 (2026-12-26)

### Removed

- OAuth metadata: the old `scenes:write` and `scripts:write` scopes, which the API no longer has.

## 0.1.2 (2026-12-18)

### Fixed

- Prevented Docker Compose from inheriting `127.0.0.1:8080` from Symfony's `.env` for `OMEGA_API_BASE_URL` by using `OMEGA_DOCKER_API_BASE_URL` (defaulting to `http://host.docker.internal:8080/api`).

## 0.1.1 (2026-12-18)

### Fixed

- Removed redundant `docker-php-ext-install intl opcache` from `docker/php/Dockerfile` (`opcache` is built-in in PHP 8.5, which caused the Docker build to fail).

## 0.1.0 (2026-12-18)

### Added

- Stateless PHP 8.5 / Symfony 7.4 MCP server using `mcp/sdk` v0.10 over Streamable HTTP (`POST /mcp`) and CLI `stdio` (`bin/omega-mcp`).
- RFC 9728 OAuth 2.0 Protected Resource Metadata (`/.well-known/oauth-protected-resource`), `401 WWW-Authenticate` OAuth challenge, and `/mcp/health` endpoint.
- `HttpApiBackend` (behind `OmegaBackendInterface`) forwarding Bearer tokens to `omega-api` with `expectedSha256` optimistic conflict checks.
- 63 MCP tools across projects, templates, assets, folders, trash, TypeScript scripts, scenes, entities, 10 geometric primitives, built-in and custom behaviours, prefabs (with FNV-1a `prefabHash`), terrain/biomes/caves/`.relief` recipes, `.prop` recipes and `.prop.bin` (`OPRP` v1) inspection, 3D audio (`Build/sound.json`), and game build closure/reference audit (`Build/settings.json`).
- 3 MCP resources (`omega://projects`, `omega://docs/scripting-rules`, `omega://docs/behaviours`) and 3 MCP prompts (`write_omega_behaviour`, `build_scene_from_brief`, `audit_omega_project`).
- Docker dev stack, shared-hosting and Nginx deployment templates, GitHub Actions CI workflow, and full tools reference documentation.
