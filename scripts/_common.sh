#!/usr/bin/env bash
set -euo pipefail

MOODLE_PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
export MOODLE_PROJECT_ROOT

if ! command -v docker >/dev/null 2>&1; then
    docker_app_bin="/Applications/Docker.app/Contents/Resources/bin"
    if [ -x "${docker_app_bin}/docker" ]; then
        export PATH="${docker_app_bin}:${PATH}"
    fi
fi

if ! command -v docker >/dev/null 2>&1; then
    echo "Docker CLI not found. Start Docker Desktop and enable its CLI tools." >&2
    exit 1
fi

release_file="${MOODLE_PROJECT_ROOT}/.moodle-release"
if [ ! -f "${release_file}" ]; then
    echo "Missing ${release_file}" >&2
    exit 1
fi

set -a
source "${release_file}"
if [ -f "${MOODLE_PROJECT_ROOT}/.env" ]; then
    source "${MOODLE_PROJECT_ROOT}/.env"
else
    source "${MOODLE_PROJECT_ROOT}/.env.example"
fi
set +a

export MOODLE_DOCKER_WWWROOT="${MOODLE_PROJECT_ROOT}/core"
export MOODLE_DOCKER_DB=pgsql
export MOODLE_DOCKER_DB_VERSION=16
export MOODLE_DOCKER_PHP_VERSION=8.3
export MOODLE_DOCKER_WEB_HOST=localhost
export MOODLE_DOCKER_WEB_PORT="${MOODLE_DOCKER_WEB_PORT:-8000}"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-moodle_local}"

MOODLE_DOCKER_ROOT="${MOODLE_PROJECT_ROOT}/vendor/moodle-docker"
MOODLE_COMPOSE="${MOODLE_DOCKER_ROOT}/bin/moodle-docker-compose"

require_runtime() {
    if [ ! -f "${MOODLE_DOCKER_WWWROOT}/public/version.php" ]; then
        echo "Moodle core is missing. Run ./scripts/bootstrap first." >&2
        exit 1
    fi
    if [ ! -x "${MOODLE_COMPOSE}" ]; then
        echo "Moodle Docker tooling is missing. Run ./scripts/bootstrap first." >&2
        exit 1
    fi
}
