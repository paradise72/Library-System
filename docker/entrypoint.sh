#!/bin/sh
set -e

echo "Waiting for the database and running migrations..."
i=0
until php /var/www/html/bin/migrate.php; do
  i=$((i+1))
  if [ "$i" -ge 30 ]; then
    echo "Database not reachable after 30 attempts." >&2
    exit 1
  fi
  sleep 2
done

exec docker-php-entrypoint "$@"
