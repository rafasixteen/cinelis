# Cinelis

Cinelis is a cinema management system built from several PHP applications,
shared domain code, a native Android prototype, and Docker-based infrastructure.

## Repository

- [`api`](api/README.md) — HTTP API
- [`backoffice`](backoffice/README.md) — internal administration
- [`frontoffice`](frontoffice/README.md) — public cinema website
- [`console`](console/README.md) — Yii migrations and CLI commands
- [`android`](android/README.md) — Android UI prototype
- [`common`](common/README.md) — shared PHP code
- [`infra`](infra/README.md) — Docker Compose, PostgreSQL, and Caddy
- `docs/` — local API documentation assets

PHP applications run in Docker containers. Source changes are mounted for
development; Caddy is the local HTTP entrypoint.

## Requirements

- [mise](https://mise.jdx.dev/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- Git

### Windows

Install the prerequisites from PowerShell:

```powershell
winget install --id Microsoft.PowerShell --exact
winget install --id jdx.mise --exact
winget install --id Docker.DockerDesktop --exact
winget install --id Git.Git --exact
```

Open a new PowerShell window and run this once to activate mise in the current
and future terminals:

```powershell
if (-not (Test-Path $PROFILE)) { New-Item -ItemType File -Path $PROFILE -Force | Out-Null }; if (-not (Select-String -LiteralPath $PROFILE -Pattern 'mise activate pwsh' -Quiet -ErrorAction SilentlyContinue)) { Add-Content -LiteralPath $PROFILE -Value '$env:MISE_PWSH_CHPWD_WARNING = "0"; (& mise activate pwsh) | Out-String | Invoke-Expression' }; . $PROFILE
```

## Setup

From the repository root, install the development tools and PHP dependencies:

```sh
mise install
docker run --rm --user "$(id -u):$(id -g)" --volume "$PWD:/app" --workdir /app composer:2 install
```

On Windows PowerShell, run:

```powershell
mise install
docker run --rm --volume "${PWD}:/app" --workdir /app composer:2 install
```

For Android development, provision its SDK packages after the general
setup:

```powershell
cinelis android setup
```

The command leaves Android SDK license acceptance interactive.

Create `.env` from the example:

```sh
cp .env.example .env
```

On Windows PowerShell, use `Copy-Item .env.example .env` instead.

Verify the toolchain:

```powershell
mise doctor
cinelis --help
dekit --version
php --version
composer --version
```

## Development

After `mise install`, the Go developer CLI is available as `cinelis` in an
activated shell. Use `mise exec -- cinelis --help` to list its commands without
activating mise. The install hook builds the CLI from `tools/cli` into `bin/`.

Start the full stack:

```powershell
cinelis dev
```

Common commands:

- Reattach to the dekit TUI:

    ```powershell
    cinelis dev attach
    ```

- Stop the TUI and infrastructure:

    ```powershell
    cinelis dev stop
    ```

- Start or inspect infrastructure:

    ```powershell
    cinelis docker up -d --build --remove-orphans
    cinelis docker ps
    cinelis docker logs -f
    cinelis docker down
    ```

- Run migrations:

    ```powershell
    cinelis migrate
    cinelis migrate create name
    ```

- Initialize authentication and RBAC after migrations:

    ```powershell
    # Production deployment runs rbac/init automatically.
    # Use the production console container for an administrator:
    docker compose --env-file .env -f infra/prod/compose.yml run --rm --no-deps console php yii rbac/create-admin admin@cinelis.pt 'change-this-password' 'Administrador CineLis'
    ```

Anonymous front-office users receive the visitor default role. Front-office
registration creates a customer; employee and admin roles can access the
back-office, while user management is restricted to admin.

Local URLs:

- <http://cinelis.localhost/> — frontoffice
- <http://cinelis.localhost/admin/> — backoffice
- <http://cinelis.localhost/api/> — API
- <http://cinelis.localhost/docs/> — local documentation

## Conventions

Use Yii2 conventions and keep shared business logic under `common/`. Keep
application-specific HTTP code in its application directory. Do not edit
generated assets under `web/`.

Before committing, run the relevant checks and make sure the stack starts:

```powershell
cinelis format --check
cinelis docker up -d --build --remove-orphans
cinelis migrate
```

Do not commit `.env`, `vendor/`, runtime files, generated assets, or local IDE
configuration.

## Production deployment

Production uses its own Compose file and the manual deployment script:

```sh
cp .env.example .env
chmod 600 .env
./scripts/deploy.sh
```

The script defaults to `prod` and selects `infra/<target>/compose.yml`; pass
`dev`, `prod`, or another target with a matching Compose file when needed:

```sh
./scripts/deploy.sh dev
./scripts/deploy.sh prod
./scripts/deploy.sh staging
```

It updates the `main` checkout, builds the selected images, backs up
PostgreSQL, runs migrations and RBAC initialization, starts Caddy and the
applications, and checks `/api/health`. See [`infra/README.md`](infra/README.md)
for the server setup and rollback workflow.
