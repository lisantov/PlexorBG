#!/bin/sh
set -e

fix_permissions() {
    chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
    chmod -R ug+rwx /var/www/storage /var/www/bootstrap/cache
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
    su -s /bin/sh www-data -c 'php artisan storage:link --force --no-interaction'
}

fix_permissions
wait_for_database
run_migrations
ensure_storage_link

exec docker-php-entrypoint "$@"