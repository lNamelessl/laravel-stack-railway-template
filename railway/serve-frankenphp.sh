#!/bin/sh
# Web role, FrankenPHP classic mode: one process serves static files and runs PHP.
exec frankenphp run --config /etc/caddy/Caddyfile
