#!/usr/bin/env bash
set -e

echo "Waiting for the database to accept connections..."
until php -r "
try {
    new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
    exit(0);
} catch (Throwable \$e) {
    exit(1);
}
"; do
    sleep 2
done
echo "Database is up."

php artisan migrate --force
php artisan l5-swagger:generate

exec "$@"
