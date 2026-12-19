#!/bin/sh
# Entrypoint of the Laravel Production Stack on Railway.
#
#   entrypoint.sh web        wait for Postgres and Valkey, run the migrations, seed the
#                            administrator once, then serve the application
#   entrypoint.sh worker     wait for the migrations, run Horizon (the queue worker)
#   entrypoint.sh scheduler  wait for the migrations, run the scheduler
#   entrypoint.sh reverb     wait for the migrations, run the Reverb server on $PORT
#   entrypoint.sh COMMAND    wait for Postgres and Valkey, then run COMMAND
#
# Only the web role migrates. When it is done it sets a flag in Valkey; the other
# roles wait for that flag, with a bound, so they never start before the tables
# they use exist.
set -eu

cd /app
export PORT="${PORT:-8080}"
ROLE="${1:-web}"
STARTUP_TIMEOUT="${STARTUP_TIMEOUT:-240}"

if [ "$#" -gt 0 ]; then
    shift
fi

say() { printf '%s\n' "$*"; }
die() { say "ERROR: $1" >&2; say "Next action: $2" >&2; exit 1; }

if [ -z "${APP_KEY:-}" ]; then
    die "APP_KEY is empty, so the application cannot start." \
        "Open the Variables tab of this service and restore APP_KEY to its generated value (base64: followed by 44 characters). Never replace it afterwards: it encrypts everything the application stores."
fi

# Laravel reads its configuration once per start. The caches depend on this
# deployment's variables, so they are built here rather than in the image.
php artisan config:cache > /dev/null
php artisan event:cache > /dev/null

if [ "$ROLE" = "web" ]; then
    php artisan route:cache > /dev/null
    php artisan view:cache > /dev/null
fi

# --- Wait for Postgres and Valkey ---------------------------------------------------
# On a fresh deployment they start at the same moment as this container, and
# Postgres needs a moment before it accepts connections. Each probe is a separate
# process with a time cap, so a connection that hangs cannot block the wait.
# (Elapsed time comes from date: this script runs under plain sh, not bash.)
started=$(date +%s)
deadline=$(( started + STARTUP_TIMEOUT ))
shown=0

while :; do
    if out=$(timeout 15 php artisan starter:probe 2>&1); then
        if [ "$shown" = 1 ]; then
            say "Postgres and Valkey are ready."
        fi
        break
    fi

    if [ "$shown" = 0 ]; then
        say "Postgres and Valkey are not both ready yet. Waiting up to ${STARTUP_TIMEOUT} seconds..."
        say "$out" | tail -n 2 | sed 's/^/    /'
        shown=1
    fi

    if [ "$(date +%s)" -ge "$deadline" ]; then
        say "$out" | tail -n 2 | sed 's/^/    /' >&2
        die "Postgres and Valkey did not become ready within ${STARTUP_TIMEOUT} seconds." \
            "Open the Deploy Logs of the Postgres and Valkey services of this project. If a password or host was changed, restore it: DB_URL must contain the Postgres service's own DATABASE_URL and REDIS_PASSWORD must be the Valkey service's own password."
    fi

    sleep 2
done

case "$ROLE" in
    web)
        php artisan starter:migrate || die "The database migrations did not complete." \
            "Read the lines above this one. They name the failing migration or the database error."
        exec /app/railway/serve.sh
        ;;
    worker)
        php artisan starter:wait-migrated --timeout="$STARTUP_TIMEOUT"
        exec php artisan horizon
        ;;
    scheduler)
        php artisan starter:wait-migrated --timeout="$STARTUP_TIMEOUT"
        exec php artisan schedule:work
        ;;
    reverb)
        php artisan starter:wait-migrated --timeout="$STARTUP_TIMEOUT"
        exec php artisan reverb:start --host=0.0.0.0 --port="$PORT"
        ;;
    *)
        exec "$@"
        ;;
esac
