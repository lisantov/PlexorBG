#!/bin/sh
set -e

docker_cli() {
    if [ -n "${TASK_TEST_DOCKER_BINARY:-}" ] && [ -x "${TASK_TEST_DOCKER_BINARY}" ]; then
        echo "${TASK_TEST_DOCKER_BINARY}"
        return 0
    fi

    if command -v docker >/dev/null 2>&1; then
        command -v docker
        return 0
    fi

    if [ -x /usr/local/bin/docker ]; then
        echo /usr/local/bin/docker
        return 0
    fi

    return 1
}

wait_for_database() {
    host="${DB_HOST:-db}"
    port="${DB_PORT:-3306}"
    user="${DB_USERNAME:-plexor}"
    pass="${DB_PASSWORD:-plexor}"

    until php -r "
        try {
            new PDO('mysql:host=${host};port=${port}', '${user}', '${pass}');
            exit(0);
        } catch (Throwable \$e) {
            exit(1);
        }
    "; do
        echo "Waiting for database at ${host}:${port}..."
        sleep 2
    done
}

ensure_task_test_runner_image() {
    if ! docker_bin="$(docker_cli)"; then
        echo "WARNING: docker CLI не найден в queue — проверка решений через локальный Vitest (TASK_SOLUTION_RUNNER=local)."
        export TASK_SOLUTION_RUNNER=local
        return 0
    fi

    image="${TASK_TEST_RUNNER_IMAGE:-plexor-task-test-runner}"

    if "$docker_bin" image inspect "$image" >/dev/null 2>&1; then
        return 0
    fi

    echo "Образ ${image} не найден — собираем из deploy/task-test-runner (один раз)..."
    if "$docker_bin" build -t "$image" -f /var/www/deploy/task-test-runner/Dockerfile /var/www; then
        return 0
    fi

    echo "WARNING: не удалось собрать ${image} — проверка решений через локальный Vitest (TASK_SOLUTION_RUNNER=local)."
    export TASK_SOLUTION_RUNNER=local
}

wait_for_database
ensure_task_test_runner_image

exec "$@"