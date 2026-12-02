#!/bin/sh
set -eu

cd /var/www/html
until php bin/console doctrine:query:sql 'SELECT 1' --env=prod >/dev/null 2>&1; do
    echo "Waiting for MySQL..."
    sleep 2
done

php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console app:seed-demo --env=prod
chown -R www-data:www-data var

exec "$@"
