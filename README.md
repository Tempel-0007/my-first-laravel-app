<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Running with Docker

The repository ships a production-style stack: nginx, PHP-FPM, a database queue worker, and MySQL 8.4.

### Prerequisites

- Docker Engine 24+ with Compose v2 (`docker compose version`)

### Configure `.env`

The Compose file reads its values from `.env` in the project root. At minimum, set:

```dotenv
APP_KEY=base64:...
MYSQL_APP_PASSWORD=choose-a-strong-password
MYSQL_ROOT_PASSWORD=choose-another-strong-password
```

| Variable | Required | Default | Purpose |
| --- | --- | --- | --- |
| `APP_KEY` | yes | — | Laravel encryption key; generate with `php artisan key:generate` or `docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32));"` |
| `MYSQL_APP_PASSWORD` | yes | — | Password for the application database user |
| `MYSQL_ROOT_PASSWORD` | yes | — | MySQL root password, used for the container healthcheck |
| `MYSQL_APP_USER` | no | `laravel` | Application database user |
| `DB_DATABASE` | no | `employee_management` | Database name created on first boot |
| `HTTP_PORT` | no | `8080` | Host port nginx is published on |
| `APP_URL` | no | `http://localhost:8080` | Public URL used for generated links |

`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, and the session/cache/queue drivers are set by Compose and do not need to be changed for the containers.

### Start the stack

```sh
cp .env.example .env   # first time only, then fill in the required values above
docker compose up -d --build
```

The app is served at <http://localhost:8080>. On startup the `app` container creates the `public/storage` link and runs `php artisan migrate --force`, then reports healthy; the `worker` container skips migrations and starts `php artisan queue:work` only after that, so it never races an empty schema. nginx also waits for the app to be ready.

### Seed demo data

A fresh database has no users, so seed the demo accounts before signing in:

```sh
docker compose exec app php artisan db:seed --force
```

Demo logins (all use the password `password`): `admin@northwind.test` (super admin), `hr@northwind.test` (HR admin), `maya@northwind.test` (employee).

### Day-to-day commands

```sh
docker compose ps                              # service status
docker compose logs -f app worker              # follow application and queue logs
docker compose exec app php artisan <command>  # run any Artisan command
docker compose restart worker                  # reload queue workers after a deploy
docker compose down                            # stop, keep database and uploads
docker compose down -v                         # stop and delete database and uploads
```

### Data and rebuilds

- `mysql_data` holds the MySQL data directory and `storage_public` holds uploaded employee photos; both survive `docker compose down` and image rebuilds.
- Frontend assets are compiled into the image during `docker compose build`, so rerun `docker compose up -d --build` after changing CSS or JavaScript.
- The app container runs as `www-data` and logs to stdout/stderr (`docker compose logs app`).

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
