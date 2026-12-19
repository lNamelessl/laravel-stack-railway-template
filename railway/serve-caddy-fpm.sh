#!/usr/bin/env bash
# Web role, PHP-FPM behind Caddy: starts both processes and stops both when either one
# exits, so Railway restarts the container instead of serving errors.
set -uo pipefail

cd /app

php-fpm -F --fpm-config /usr/local/etc/php-fpm.conf &
fpm_pid=$!

caddy run --config /etc/caddy/Caddyfile &
caddy_pid=$!

stop() {
    kill -TERM "$fpm_pid" "$caddy_pid" 2>/dev/null || true
    wait
    exit 0
}

trap stop TERM INT

wait -n "$fpm_pid" "$caddy_pid"
status=$?

kill -TERM "$fpm_pid" "$caddy_pid" 2>/dev/null || true
wait

exit "$status"
