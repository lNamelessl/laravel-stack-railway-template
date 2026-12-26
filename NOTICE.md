# NOTICE

This repository packages third-party software. The versions below are the ones
locked in `composer.lock` and `package-lock.json` when this file was written.
The full license texts ship inside the image, in each package's own directory.

## Application framework and first-party packages (MIT)

| Package | Version |
|---|---|
| laravel/framework | 13.48.0 |
| laravel/horizon | 5.52.0 |
| laravel/reverb | 1.15.0 |
| laravel/fortify | 1.45.0 |
| livewire/livewire | 4.4.13 |
| laravel/tinker | 3.2.0 |

The application was started from Laravel's official Livewire starter kit
(`laravel new --livewire`), which is part of the Laravel framework repository
and is MIT licensed.

## Flux (not open source)

| Package | Version | License |
|---|---|---|
| livewire/flux | 2.22.0 | Flux license (Composer reports "proprietary") |

Flux is free to use. Its license does not meet the Open Source Definition, so
read `vendor/livewire/flux/LICENSE` in the built image before you redistribute
this repository or a derived image.

## Frontend (MIT)

| Package | Version |
|---|---|
| laravel-echo | 2.6.3 |
| pusher-js | 8.6.0 |
| tailwindcss and @tailwindcss/vite | 4.3.5 |
| vite | 8.3.8001 |

## Runtime images

| Image | Version | License |
|---|---|---|
| dunglas/frankenphp (Debian Bookworm, PHP 8.5) | 1.14.2 | FrankenPHP MIT; Caddy Apache-2.0; PHP License 3.01 |
| ghcr.io/railwayapp-templates/postgres-ssl | 18 | PostgreSQL License |
| valkey/valkey (Alpine) | 9.2.2 | BSD-3-Clause |

Build stages only (not shipped): Composer 2.11.4 (MIT), Node.js 24.24.0 (MIT).

## Development tools (not shipped)

Pint 1.33.0, Larastan 3.16.0 (MIT); PHPUnit 12.5.50 (BSD-3-Clause).
