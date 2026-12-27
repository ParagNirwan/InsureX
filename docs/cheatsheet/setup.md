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
