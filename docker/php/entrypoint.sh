#!/bin/sh
set -e

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan storage:link --force --no-interaction >/dev/null 2>&1 || true

    attempts=0
    until php artisan migrate --force --no-interaction; do
        attempts=$((attempts + 1))

        if [ "$attempts" -ge 10 ]; then
            echo "Database migrations failed after $attempts attempts." >&2
            exit 1
        fi

        echo "Waiting for the database (attempt $attempts)..." >&2
        sleep 3
    done

    touch /tmp/app-ready
fi

exec "$@"
