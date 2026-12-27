# InsureX: Simple Plan for Jan 11

**Goal:** On Jan 11 you can build a small feature in PHP + Symfony + MySQL + React in 4 hours.
InsureX is your practice project. It does not need to be finished. It needs to make you fast.

## Rules for the next 20 days

- Learn PHP first. Then Symfony. Then React. Then practice under time.
- Use plain Symfony folders: `Controller`, `Entity`, `Repository`, `Service`, `Dto`. No DDD layers yet.
- One language only: German (`de-DE`). Use `Intl.NumberFormat('de-DE', ...)` in React for prices. No translation tables.
- Simple pricing: one function with a few rules. No pricing strategies.
- No login, no accounts, no caching, no CI. These come after Jan 11.
- Commit small and often, with clear messages.

## What InsureX must do by Jan 11

1. A form: car brand, car year, driver age, postcode, deductible.
2. Submit the form to the API. The API returns a list of fictional tariffs with a price.
3. A results list in React: sort by price, filter by deductible.
4. A detail page for one tariff.
5. A few PHPUnit tests and validation on every endpoint.

That is all.

## Day by day

| Date | What to do | Done when |
|---|---|---|
| **Fri 18 Dec** | PHP basics 1: variables, arrays, strings, functions, types (`int`, `string`, `?string`, union types). Run small scripts with `php file.php`. | You can write a function that takes an array and returns a filtered array. |
| **Sat 19 Dec** | PHP basics 2: classes, constructor promotion, `readonly`, interfaces, enums, `match`, exceptions, `null`-safe `?->`. | You can write a `Tariff` class and a `Deductible` enum without looking. |
| **Sun 20 Dec** | PHP basics 3: Composer, autoloading (PSR-4), namespaces, `use`. PHP 8.5 extras: pipe operator `\|>`, `array_first()` / `array_last()`. Small exercise: read a JSON file, sort it, print it. | You can create a Composer project and autoload your own class. |
| **Mon 21 Dec** | Finish Phase 0 (`.gitignore`, `.env`). Add PHP 8.5 Docker image. Create Symfony app with `symfony new` or Composer. Connect to MySQL. | `/health` returns `{"status":"ok"}`. |
| **Tue 22 Dec** | Doctrine: `make:entity` for `Provider` and `Tariff`, `make:migration`, `doctrine:migrations:migrate`. Add seed data with fixtures. | Tariffs are in MySQL. |
| **Wed 23 Dec** | API: `make:controller`, `#[Route]`, return JSON, `#[MapRequestPayload]` with a DTO, Validator rules (`NotBlank`, `Range`). | `GET /api/tariffs` and `POST /api/quotes` work in Postman or curl. |
| **Thu 24 Dec** | Light day. Read the Symfony docs pages for Routing, Controller, Doctrine, Validation. Write down commands you used this week. | You have a one-page cheat sheet. |
| **Fri 25 Dec** | Rest. | |
| **Sat 26 Dec** | Quote logic: a `PriceCalculator` service (base price + age rule + car year rule + deductible discount). Save the quote and its results. Sort and filter in the repository with QueryBuilder. | `POST /api/quotes` returns sorted prices; `?deductible=500` filters. |
| **Sun 27 Dec** | Tests: 3 to 5 PHPUnit tests for `PriceCalculator`, 1 or 2 API tests with `WebTestCase`. Add PHPStan. Add CORS (`nelmio/cors-bundle`). | Tests pass. React can call the API. |
| **Mon 28 Dec** | React: Vite + TypeScript. Form page with state, submit with `fetch`. Show loading and error. | The form sends data and shows the raw result. |
| **Tue 29 Dec** | React: results list, sort and filter buttons, price in euros with `Intl.NumberFormat`. Tariff detail page with React Router. | The full flow works in the browser. |
| **Wed 30 Dec** | Make a **starter template** from what you built: Docker, Symfony, MySQL, React, CORS, one example endpoint. Practice starting it from zero. | Setup from empty folder takes under 15 minutes. |
| **Thu 31 Dec** | **Mock task 1 (4 hours, timer on).** Example: "Add a comparison of 2 or 3 tariffs side by side." Then 30 min review: what was slow? | Notes on what slowed you down. |
| **Fri 1 Jan** | Rest. | |
| **Sat 2 Jan** | Fix your slow spots from mock 1. Repeat the commands you forgot. | |
| **Sun 3 Jan** | **Mock task 2 (4 hours).** New idea from scratch with the template. Example: "A small app to list and filter used cars with a price range." | |
| **Mon 4 Jan** | Review mock 2. Practice explaining your code out loud in English (5 minutes). | |
| **Tue 5 Jan** | **Mock task 3 (4 hours).** Example: "Add favourites: save a tariff and show a favourites page." Write a short README with trade-offs at the end. | |
| **Wed 6 Jan** | Review mock 3. Practise Mac shortcuts and the Option-key symbols (`[ ] { } \| \ @`). | You can type a PHP class at normal speed with a Mac keymap. |
| **Thu 7 Jan** | **Mock task 4 (4 hours).** Add a feature to a Symfony codebase you did not write (or to InsureX). Read it first: `debug:router`, entities, tests. Example: "Add a Hausrat quote: living space, postcode zone, deductible." | You found your way in under 20 minutes. |
| **Fri 8 Jan** | Review mock 4. Fix the slow spots. Explain your code out loud in English (5 minutes). | |
| **Sat 9 Jan** | Short: repeat your weakest area for 2 hours at most. Then rest. | |
| **Sun 10 Jan** | Light day. Read your cheat sheet. Sleep early. | Everything is ready. |
| **Mon 11 Jan** | **Probearbeitstag.** (CHECK24 provides a MacBook.) | |

## On the day (checklist)

1. Read the task twice. Ask questions before you start coding.
2. Say your plan out loud in 2 or 3 sentences.
3. Build the backend endpoint first, test it with curl, then the React part.
4. Commit every 30 to 45 minutes.
5. Stop new features 30 minutes before the end. Clean up and write a short README: what you built, what you skipped, what you would do with more time.
6. If you are stuck for 15 minutes, say so and ask.

## Symfony commands to know by heart

```
symfony new app --webapp      # or: composer create-project symfony/skeleton app
php bin/console make:entity
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console make:controller
php bin/console debug:router
php bin/console cache:clear
php bin/phpunit
```

## After Jan 11 (keep for later)

From your full plan: DDD layers, more languages (i18n), accounts and login, simulated applications, caching, CI, logging, translation coverage. Your full plan stays useful for talking points.
