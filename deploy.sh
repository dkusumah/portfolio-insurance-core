#!/usr/bin/env bash
#
# RiskExchange — one-command deployment runner (Docker Compose).
#
#   ./deploy.sh                        Build images, start the stack, migrate, verify
#   ./deploy.sh --fresh                DESTRUCTIVE: drop schema, migrate & seed demo data
#   ./deploy.sh --no-build             Re-use the images currently on the host
#   ./deploy.sh --api-url https://api.example.com/api/v1
#                                      Rebuild both SPAs against a different API base URL
#   ./deploy.sh status                 Show container state + endpoint health
#   ./deploy.sh logs [service]         Follow container logs (api|app|admin|gateway|...)
#   ./deploy.sh down [--volumes]       Stop the stack (--volumes also wipes the database)
#
# Every step is idempotent: re-running the script re-deploys the current working
# tree without touching existing data, unless --fresh is supplied.

set -Eeuo pipefail

SCRIPT_NAME="$(basename "$0")"
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

# ---------------------------------------------------------------------------
# Defaults
# ---------------------------------------------------------------------------
ACTION="deploy"
DO_BUILD=1
DO_FRESH=0
DO_SEED=0
DO_OPTIMIZE=1
DROP_VOLUMES=0
API_BASE_URL=""
LOG_SERVICE=""
# Resolved from the environment, then ./.env, then 180s (see bootstrap_env_files).
DEPLOY_TIMEOUT="${DEPLOY_TIMEOUT:-}"

if [ -t 1 ]; then
  C_RESET=$'\033[0m'; C_BOLD=$'\033[1m'; C_DIM=$'\033[2m'
  C_CYAN=$'\033[36m'; C_GREEN=$'\033[32m'; C_YELLOW=$'\033[33m'; C_RED=$'\033[31m'
else
  C_RESET=""; C_BOLD=""; C_DIM=""; C_CYAN=""; C_GREEN=""; C_YELLOW=""; C_RED=""
fi

# ---------------------------------------------------------------------------
# Logging helpers
# ---------------------------------------------------------------------------
log()  { printf '%s[deploy]%s %s\n' "$C_CYAN" "$C_RESET" "$*"; }
ok()   { printf '%s  ok%s %s\n' "$C_GREEN" "$C_RESET" "$*"; }
warn() { printf '%s[deploy]%s %s\n' "$C_YELLOW" "$C_RESET" "$*" >&2; }
step() { printf '\n%s>> %s%s\n' "$C_BOLD" "$*" "$C_RESET"; }
fail() { printf '%s[deploy]%s %s\n' "$C_RED" "$C_RESET" "$*" >&2; exit 1; }

on_error() {
  local code=$?
  trap - ERR
  printf '%s[deploy]%s command failed (line %s, exit %s)\n' "$C_RED" "$C_RESET" "$1" "${code}" >&2
  exit "$code"
}
trap 'on_error $LINENO' ERR

usage() {
  cat <<EOF
${C_BOLD}RiskExchange deployment runner${C_RESET}

Usage: ./${SCRIPT_NAME} [action] [options]

${C_BOLD}Actions${C_RESET}
  deploy (default)        Build + start the stack, run migrations, verify endpoints
  status                  Print container state and endpoint health
  logs [service]          Follow logs (api, app, admin, gateway, postgres, redis)
  down                    Stop and remove the containers/network
  help                    Show this message

${C_BOLD}Options${C_RESET}
  --build                 Rebuild the Docker images (default)
  --no-build              Skip the build step and start existing images
  --seed                  Run the database seeder after migrating
  --fresh                 Run "migrate:fresh --seed" (${C_RED}drops all data${C_RESET})
  --no-optimize           Skip "artisan optimize" (config/route/view caching)
  --api-url <url>         Build the SPAs with VITE_API_BASE_URL=<url>
  --volumes               With "down": also delete the pg data + vendor volumes
  -h, --help              Show this message

${C_BOLD}Environment${C_RESET}
  Ports, database credentials, FRONTEND_URL and DEPLOY_TIMEOUT are read from
  ./.env (${C_DIM}APP_PORT=8090 ADMIN_PORT=8091 API_PORT=8092${C_RESET}).
  FRONTEND_URL is the public client SPA URL the API host root redirects to
  (${C_DIM}https://arx.kusumah.my.id${C_RESET} by default) and is mirrored into
  apps/api/.env on every run.

${C_BOLD}Examples${C_RESET}
  ./${SCRIPT_NAME}                                  # routine redeploy
  ./${SCRIPT_NAME} --no-build                       # restart without rebuilding
  ./${SCRIPT_NAME} --fresh                          # reset demo data
  ./${SCRIPT_NAME} --api-url https://api.acme.com/api/v1
  ./${SCRIPT_NAME} logs api                         # tail API logs
  ./${SCRIPT_NAME} down --volumes                   # full teardown
EOF
}

# ---------------------------------------------------------------------------
# Argument parsing
# ---------------------------------------------------------------------------
while [ "$#" -gt 0 ]; do
  case "$1" in
    deploy|up)          ACTION="deploy" ;;
    down|stop)          ACTION="down" ;;
    status|ps)          ACTION="status" ;;
    logs)
      ACTION="logs"
      if [ "$#" -ge 2 ] && [ "${2#-}" = "$2" ]; then
        LOG_SERVICE="$2"
        shift
      fi
      ;;
    --build)            DO_BUILD=1 ;;
    --no-build)         DO_BUILD=0 ;;
    --seed)             DO_SEED=1 ;;
    --fresh)            DO_FRESH=1; DO_SEED=1 ;;
    --optimize)         DO_OPTIMIZE=1 ;;
    --no-optimize)      DO_OPTIMIZE=0 ;;
    --volumes)          DROP_VOLUMES=1 ;;
    --api-url)
      [ "$#" -ge 2 ] || fail "--api-url requires a value, e.g. --api-url https://api.example.com/api/v1"
      API_BASE_URL="$2"
      shift
      ;;
    --api-url=*)        API_BASE_URL="${1#*=}" ;;
    -h|--help|help)     usage; exit 0 ;;
    *)                  fail "unknown argument: $1 (run ./${SCRIPT_NAME} --help)" ;;
  esac
  shift
done

# ---------------------------------------------------------------------------
# Environment / preflight
# ---------------------------------------------------------------------------
COMPOSE=()

detect_compose() {
  command -v docker >/dev/null 2>&1 \
    || fail "Docker is not installed or not on PATH — see https://docs.docker.com/engine/install/"

  if docker compose version >/dev/null 2>&1; then
    COMPOSE=(docker compose)
  elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE=(docker-compose)
  else
    fail "Docker Compose v2 is required (docker compose / docker-compose)."
  fi

  docker info >/dev/null 2>&1 \
    || fail "Cannot talk to the Docker daemon — is Docker Desktop / the engine running?"
}

# Non-interactive Compose wrapper: keeps build/up/exec from ever blocking on
# stdin (matters when the script is run from CI, cron or a background shell).
compose_run() {
  "${COMPOSE[@]}" "$@" </dev/null
}

display_path() {
  printf '%s' "${1#"${ROOT_DIR}"/}"
}

ensure_file() {
  local example="$1" target="$2"
  if [ ! -f "$target" ]; then
    [ -f "$example" ] || fail "missing $(display_path "$example")"
    cp "$example" "$target"
    ok "created $(display_path "$target") from $(display_path "$example")"
  fi
}

# Append KEY=value to an env file only when the key is absent, so deployments
# created before a new setting existed still pick up a sane default.
ensure_env_key() {
  local file="$1" key="$2" value="$3"
  [ -f "$file" ] || fail "missing $(display_path "$file")"
  if grep -qE "^[[:space:]]*${key}[[:space:]]*=" "$file"; then
    return 0
  fi
  printf '%s=%s\n' "$key" "$value" >>"$file"
  ok "added ${key}=${value} to $(display_path "$file")"
}

# Read a single KEY=VALUE entry from an env file without sourcing it (sourcing
# would expand `$` and break on characters commonly used in passwords).
env_value() {
  local key="$1" default="$2" value=""
  if [ -f "$ROOT_DIR/.env" ]; then
    value="$(grep -E "^[[:space:]]*${key}[[:space:]]*=" "$ROOT_DIR/.env" \
      | tail -n 1 | cut -d= -f2- || true)"
    value="${value#"${value%%[![:space:]]*}"}"          # trim leading spaces
    value="${value%"${value##*[![:space:]]}"}"          # trim trailing spaces
    value="${value%\"}"; value="${value#\"}"            # strip double quotes
    value="${value%\'}"; value="${value#\'}"            # strip single quotes
  fi
  printf '%s' "${value:-$default}"
}

bootstrap_env_files() {
  step "Preparing environment files"
  ensure_file "$ROOT_DIR/.env.example"           "$ROOT_DIR/.env"
  ensure_file "$ROOT_DIR/apps/api/.env.example"   "$ROOT_DIR/apps/api/.env"
  ensure_file "$ROOT_DIR/apps/app/.env.example"   "$ROOT_DIR/apps/app/.env"
  ensure_file "$ROOT_DIR/apps/admin/.env.example" "$ROOT_DIR/apps/admin/.env"

  APP_PORT="$(env_value APP_PORT 8090)"
  ADMIN_PORT="$(env_value ADMIN_PORT 8091)"
  API_PORT="$(env_value API_PORT 8092)"
  POSTGRES_DB="$(env_value POSTGRES_DB riskexchange)"
  POSTGRES_USER="$(env_value POSTGRES_USER rx_user)"
  API_BASE_URL="${API_BASE_URL:-$(env_value VITE_API_BASE_URL https://arx-api.kusumah.my.id/api/v1)}"
  FRONTEND_URL="${FRONTEND_URL:-$(env_value FRONTEND_URL https://arx.kusumah.my.id)}"
  DEPLOY_TIMEOUT="${DEPLOY_TIMEOUT:-$(env_value DEPLOY_TIMEOUT 180)}"

  # The API host root (/) redirects browsers to ${FRONTEND_URL}/login, so the
  # value has to be present in apps/api/.env — including on hosts that were
  # deployed before the setting was introduced.
  ensure_env_key "$ROOT_DIR/apps/api/.env" FRONTEND_URL "$FRONTEND_URL"

  ok "ports — client ${APP_PORT}, admin ${ADMIN_PORT}, api ${API_PORT}"
  ok "database — ${POSTGRES_USER}@${POSTGRES_DB}"
  ok "api root redirects to — ${FRONTEND_URL%/}/login"
}


# ---------------------------------------------------------------------------
# Readiness probes
# ---------------------------------------------------------------------------
artisan() {
  compose_run exec -T api php artisan "$@"
}

wait_for_postgres() {
  local elapsed=0
  log "waiting for PostgreSQL to accept connections ..."
  while [ "$elapsed" -lt "$DEPLOY_TIMEOUT" ]; do
    if compose_run exec -T postgres \
        pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB" >/dev/null 2>&1; then
      ok "PostgreSQL is ready"
      return 0
    fi
    sleep 2
    elapsed=$((elapsed + 2))
  done
  fail "PostgreSQL did not become ready within ${DEPLOY_TIMEOUT}s (./${SCRIPT_NAME} logs postgres)"
}

wait_for_api() {
  local elapsed=0
  log "waiting for the Laravel API container (PHP-FPM + migrations autoload) ..."
  while [ "$elapsed" -lt "$DEPLOY_TIMEOUT" ]; do
    if artisan --version >/dev/null 2>&1; then
      ok "Artisan responded: $(artisan --version 2>/dev/null | tr -d '\r')"
      return 0
    fi
    sleep 2
    elapsed=$((elapsed + 2))
  done
  fail "The api container never answered (./${SCRIPT_NAME} logs api)"
}

http_ok() {
  local url="$1"
  if command -v curl >/dev/null 2>&1; then
    curl -fsS -o /dev/null --max-time 5 "$url" >/dev/null 2>&1
  else
    compose_run exec -T gateway wget -q -O /dev/null --timeout=5 "$url" >/dev/null 2>&1
  fi
}

wait_for_http() {
  local label="$1" url="$2" elapsed=0
  log "waiting for ${label} at ${url} ..."
  while [ "$elapsed" -lt "$DEPLOY_TIMEOUT" ]; do
    if http_ok "$url"; then
      ok "${label} responded"
      return 0
    fi
    sleep 2
    elapsed=$((elapsed + 2))
  done
  fail "${label} did not respond at ${url} within ${DEPLOY_TIMEOUT}s (./${SCRIPT_NAME} logs gateway)"
}

# ---------------------------------------------------------------------------
# Database state helpers
# ---------------------------------------------------------------------------
database_is_initialised() {
  local result
  result="$(compose_run exec -T postgres psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" \
      -tAc "SELECT to_regclass('public.migrations') IS NOT NULL" 2>/dev/null | tr -d '[:space:]')" || return 1
  [ "$result" = "t" ]
}

app_key_is_set() {
  grep -qE '^APP_KEY=.+' "$ROOT_DIR/apps/api/.env"
}

# ---------------------------------------------------------------------------
# Deployment steps
# ---------------------------------------------------------------------------
build_images() {
  step "Building Docker images"
  if [ -n "$API_BASE_URL" ]; then
    log "SPAs will call the API at ${API_BASE_URL}"
    compose_run build --build-arg "VITE_API_BASE_URL=${API_BASE_URL}"
  else
    compose_run build
  fi
  ok "images built"
}

start_stack() {
  step "Starting the microservice stack"
  if [ "$DO_BUILD" -eq 1 ]; then
    compose_run up -d --no-build --remove-orphans
  else
    log "skipping build (--no-build); Compose builds only missing images"
    compose_run up -d --remove-orphans
  fi
  compose_run ps
}

prepare_application() {
  step "Bootstrapping the Laravel application"

  compose_run exec -T api chmod -R 777 /var/www/api/storage /var/www/api/bootstrap/cache || true

  if app_key_is_set; then
    ok "APP_KEY already present"
  else
    artisan key:generate --force >/dev/null
    ok "generated a new APP_KEY"
  fi

  local first_run=0
  if ! database_is_initialised; then
    first_run=1
    log "fresh database detected — demo seed will be applied"
  fi

  if [ "$DO_FRESH" -eq 1 ]; then
    warn "running migrate:fresh --seed — ALL EXISTING DATA WILL BE DROPPED"
    artisan migrate:fresh --seed --force
    ok "schema rebuilt and demo data seeded"
  else
    artisan migrate --force
    ok "migrations up to date"

    if [ "$DO_SEED" -eq 1 ] || [ "$first_run" -eq 1 ]; then
      artisan db:seed --force
      ok "demo data seeded"
    fi
  fi

  if [ "$DO_OPTIMIZE" -eq 1 ]; then
    log "caching config / routes / views ..."
    artisan optimize:clear >/dev/null
    artisan optimize >/dev/null
    ok "application optimised"
  else
    warn "skipping artisan optimize (--no-optimize)"
  fi
}

verify_endpoints() {
  step "Verifying public endpoints"
  wait_for_http "REST API health" "http://localhost:${API_PORT}/api/v1/health"
  wait_for_http "Client workspace" "http://localhost:${APP_PORT}/"
  wait_for_http "Admin console"    "http://localhost:${ADMIN_PORT}/"
}

print_summary() {
  cat <<EOF

${C_GREEN}${C_BOLD}RiskExchange is deployed.${C_RESET}

  Client workspace   http://localhost:${APP_PORT}
  Admin console      http://localhost:${ADMIN_PORT}
  REST API           http://localhost:${API_PORT}/api/v1
  API health check   http://localhost:${API_PORT}/api/v1/health

  ${C_BOLD}Demo credentials${C_RESET} (password: Password123!)
    demo@riskexchange.demo     client risk manager
    broker@riskexchange.demo   broker account executive
    admin@riskexchange.demo    platform administrator

  ${C_DIM}./${SCRIPT_NAME} logs api    ./${SCRIPT_NAME} status    ./${SCRIPT_NAME} down${C_RESET}
EOF
}


# ---------------------------------------------------------------------------
# Non-deploy actions
# ---------------------------------------------------------------------------
check_endpoint() {
  local label="$1" url="$2"
  if http_ok "$url"; then
    ok "${label} — ${url}"
    return 0
  fi
  printf '%s  down%s %s — %s\n' "$C_RED" "$C_RESET" "$label" "$url"
  return 1
}

show_status() {
  step "Container status"
  compose_run ps

  step "Endpoint health"
  # Each endpoint is probed through the published gateway ports, exactly as a
  # browser would reach it.
  local failures=0
  check_endpoint "REST API health (gateway)"  "http://localhost:${API_PORT}/api/v1/health" || failures=$((failures + 1))
  check_endpoint "Client workspace (gateway)" "http://localhost:${APP_PORT}/"             || failures=$((failures + 1))
  check_endpoint "Admin console (gateway)"    "http://localhost:${ADMIN_PORT}/"            || failures=$((failures + 1))

  if [ "$failures" -gt 0 ]; then
    warn "${failures} endpoint(s) unhealthy — inspect with ./${SCRIPT_NAME} logs"
    return 1
  fi
  ok "all endpoints healthy"
}

teardown() {
  step "Stopping the stack"
  if [ "$DROP_VOLUMES" -eq 1 ]; then
    warn "removing containers AND named volumes — the database will be recreated empty"
    compose_run down --remove-orphans --volumes
  else
    compose_run down --remove-orphans
  fi
  ok "stack stopped"
}

follow_logs() {
  step "Streaming container logs (ctrl+c to stop)"
  if [ -n "$LOG_SERVICE" ]; then
    exec "${COMPOSE[@]}" logs -f --tail=100 "$LOG_SERVICE"
  fi
  exec "${COMPOSE[@]}" logs -f --tail=100
}

# ---------------------------------------------------------------------------
# Entry point
# ---------------------------------------------------------------------------
main() {
  detect_compose
  bootstrap_env_files

  case "$ACTION" in
    logs)
      follow_logs
      ;;
    down)
      teardown
      ;;
    status)
      show_status || exit 1
      ;;
    deploy)
      if [ "$DO_BUILD" -eq 1 ]; then
        build_images
      fi
      start_stack
      wait_for_postgres
      wait_for_api
      prepare_application
      verify_endpoints
      print_summary
      ;;
    *)
      fail "unsupported action: ${ACTION}"
      ;;
  esac
}

main "$@"

