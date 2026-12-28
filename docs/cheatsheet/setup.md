# Setup: Docker, Composer, Symfony console

## Docker

```bash
docker compose up -d              # start in background (-d = detached)
docker compose down               # stop + remove containers (DB data stays in the volume)
docker compose ps                 # what is running
docker compose logs -f php        # follow logs of the php service
docker compose exec php bash      # shell inside the php container
docker compose up -d --build      # rebuild after changing Dockerfile.php
```

Service names come from `docker-compose.yml` (`php`, `database`), **not** the container names.
Inside Docker the DB host is `database` (the service name), not `localhost`.

## Symfony console (run inside the php container)

```bash
php bin/console make:entity                   # create/extend an entity (interactive)
php bin/console make:migration                # generate SQL from entity changes
php bin/console doctrine:migrations:migrate   # run it (asks y/n)
php bin/console doctrine:fixtures:load        # wipe DB + load fixtures (asks y/n)
php bin/console make:controller QuoteController
php bin/console debug:router                  # list all routes
php bin/console cache:clear                   # rarely needed in dev
composer require symfony/validator            # add a package
```

From outside: `docker compose exec php php bin/console debug:router`

Java annotations = PHP **attributes**: `#[Something(arg: value)]`

## Composer

| Command | What it does |
|---|---|
| `composer require x` | adds package x to `composer.json` and installs it |
| `composer require --dev x` | the same, under `require-dev` (tests, tools) |
| `composer require --dev a b` | several packages in one command |
| `composer install` | installs exactly what `composer.lock` lists (after `git clone`) |
| `composer update` | updates packages to newer versions |

`php bin/console ...` runs Symfony commands. It never installs packages.

A recipe from **recipes-contrib** asks "Do you want to execute this recipe?" and waits. Answer `y`.

## From zero (only if the test machine has no setup)

### Files in the project root

`docker-compose.yml`

```yaml
services:
  database:
    image: mysql:8.4
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: app
      MYSQL_USER: app_user
      MYSQL_PASSWORD: ${MYSQL_PASSWORD}
    ports:
      - "127.0.0.1:3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h localhost -uroot -p$$MYSQL_ROOT_PASSWORD"]
      interval: 5s
      retries: 10

  php:
    build:
      context: .
      dockerfile: Dockerfile.php
    environment:
      APP_ENV: dev
      DATABASE_URL: ${DATABASE_URL}
    volumes:
      - ./backend:/var/www/html
    ports:
      - "8000:8000"
    depends_on:
      database:
        condition: service_healthy

volumes:
  mysql_data:
```

`Dockerfile.php`

```dockerfile
FROM php:8.5-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
```

`.env` (not committed)

```dotenv
MYSQL_ROOT_PASSWORD=root
MYSQL_PASSWORD=secret
DATABASE_URL="mysql://app_user:secret@database:3306/app?serverVersion=8.4&charset=utf8mb4"
```

### Commands in order

```bash
# 1. Symfony skeleton (on the host, or in a throwaway php container)
composer create-project symfony/skeleton backend
docker compose up -d --build

# 2. Packages (inside: docker compose exec php bash)
composer require symfony/orm-pack symfony/serializer symfony/validator nelmio/cors-bundle
composer require --dev symfony/maker-bundle symfony/test-pack doctrine/doctrine-fixtures-bundle phpstan/phpstan

# 3. DB check
php bin/console doctrine:migrations:migrate   # "no migrations" is fine = connection works

# 4. React (on the host)
npm create vite@latest frontend -- --template react-ts
cd frontend && npm install && npm install react-router-dom && npm run dev
```

### CORS: `config/packages/nelmio_cors.yaml`

```yaml
nelmio_cors:
    defaults:
        origin_regex: true
        allow_methods: ['GET', 'OPTIONS', 'POST', 'PUT', 'PATCH', 'DELETE']
        allow_headers: ['Content-Type']
    paths:
        '^/api/':
            allow_origin: ['%env(CORS_ALLOW_ORIGIN)%']
```

In `backend/.env`: `CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'`

Inside Docker the DB host is `database`, not `localhost`. Composer's `DATABASE_URL` in `backend/.env` is overridden by the one from `docker-compose.yml`.
