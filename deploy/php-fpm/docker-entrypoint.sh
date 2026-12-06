#!/bin/sh
set -e

fix_permissions() {
    chown -R www-data:www-data /var/www/storage
    chmod -R ug+rwx /var/www/storage

    mkdir -p /var/www/bootstrap/cache
    mount_uid="$(stat -c '%u' /var/www)"
    chown -R "${mount_uid}:www-data" /var/www/bootstrap/cache
    chmod -R ug+rwx /var/www/bootstrap/cache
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

run_migrations() {
    su -s /bin/sh www-data -c 'php artisan migrate --force --no-interaction'
}

ensure_storage_link() {
    public_link="/var/www/public/storage"
    storage_target="/var/www/storage/app/public"

    mkdir -p "$storage_target"

    # На bind-mount с хоста public/storage часто оказывается каталогом, а не ссылкой.
    # Laravel --force снимает только symlink, поэтому готовим путь вручную.
    if [ -L "$public_link" ]; then
        rm -f "$public_link"
    elif [ -e "$public_link" ]; then
        rm -rf "$public_link"
    fi

    su -s /bin/sh www-data -c 'php artisan storage:link --force --no-interaction' || {
        echo "artisan storage:link failed, creating symlink manually"
        ln -sfn "$storage_target" "$public_link"
    }
}

is_queue_worker() {
    for arg in "$@"; do
        if [ "$arg" = "queue:work" ]; then
            return 0
        fi
    done

    return 1
}

fix_permissions
wait_for_database

if is_queue_worker "$@"; then
    exec docker-php-entrypoint "$@"
fi

run_migrations
ensure_storage_link

exec docker-php-entrypoint "$@"