# InsureX Cheat Sheet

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

## Entity

```php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TariffRepository::class)]
class Tariff
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]                  // VARCHAR(100), NOT NULL by default
    private ?string $name = null;

    #[ORM\Column(nullable: true)]               // allow NULL
    private ?string $note = null;

    #[ORM\Column(enumType: Deductible::class)]  // backed enum column
    private ?Deductible $deductible = null;

    #[ORM\ManyToOne(inversedBy: 'tariffs')]     // many tariffs -> one provider
    #[ORM\JoinColumn(nullable: false)]
    private ?Provider $provider = null;
}

// Provider side:
#[ORM\OneToMany(targetEntity: Tariff::class, mappedBy: 'provider')]
private Collection $tariffs;   // = new ArrayCollection() in __construct
```

Saving: `$em->persist($obj);` then `$em->flush();` (flush = actually runs the SQL).

## Enum

```php
enum Deductible: int
{
    case Zero = 0;
    case UpperMid = 500;
}

Deductible::from(500);       // -> Deductible::UpperMid, error if invalid
Deductible::tryFrom(999);    // -> null if invalid
$d->value;                   // 500
$d->name;                    // 'UpperMid'
```

## Controller

```php
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class TariffController extends AbstractController
{
    #[Route('/api/tariffs', name: 'app_tariffs_list', methods: ['GET'])]
    public function list(TariffRepository $tariffRepository): JsonResponse
    {
        return $this->json($data);                     // 200
        // return $this->json($data, 201);             // custom status
        // throw $this->createNotFoundException();     // 404
    }

    #[Route('/api/tariffs/{id}', methods: ['GET'])]   // route parameter
    public function show(int $id, TariffRepository $repo): JsonResponse { ... }
}
```

The repository is **injected as a method argument** (autowiring). No `new`.

## DTO + Validation

```php
use Symfony\Component\Validator\Constraints as Assert;

final class QuoteRequest
{
    public function __construct(
        #[Assert\NotBlank] #[Assert\Length(max: 25)]
        public readonly string $carBrand,
        #[Assert\Range(min: 17, max: 99)]
        public readonly int $driverAge,
        #[Assert\Regex(pattern: '/^\d{5}$/')]
        public readonly string $postcode,
        #[Assert\Choice(choices: ['basic', 'premium'])]
        public readonly string $plan,
        public readonly Deductible $deductible,   // JSON 500 -> enum automatically
    ) {}
}
```

Controller argument:

```php
public function create(#[MapRequestPayload] QuoteRequest $quoteDTO): JsonResponse
```

- JSON body -> DTO + validation happen automatically **before** your code runs.
- Validation fails -> Symfony returns **422** with the errors. You write no code for it.
- Query string (`?deductible=500`) -> `#[MapQueryString]` instead.

## Repository

| Method | Returns | Nothing found |
|---|---|---|
| `find($id)` | **one** object | `null` |
| `findOneBy(['name' => 'X'])` | **one** object | `null` |
| `findAll()` | array of objects | `[]` |
| `findBy(['deductible' => $d], ['basePrice' => 'ASC'])` | array of objects | `[]` |

2nd argument of `findBy` = ORDER BY.

### Custom query with QueryBuilder

Use it when `findBy` is not enough: a join, or a filter that is optional.

```php
// QuoteResultRepository
public function findByQuoteSortedByPrice(Quote $quote, ?Deductible $deductible): array
{
    $qb = $this->createQueryBuilder('qr')          // FROM quote_result qr
        ->join('qr.tariff', 't')                    // JOIN tariff t (via the relation, no ON)
        ->andWhere('qr.quote = :quote')             // WHERE qr.quote_id = ...
        ->setParameter('quote', $quote)             // fills :quote (entity -> its id)
        ->orderBy('qr.price', 'ASC');               // ORDER BY qr.price ASC

    if ($deductible !== null) {                     // optional filter
        $qb->andWhere('t.deductible = :deductible');
        $qb->setParameter('deductible', $deductible); // enum -> its value
    }

    return $qb->getQuery()->getResult();            // runs the query, returns QuoteResult[]
}
```

Rules:
- `'qr'` and `'t'` are **aliases**. `createQueryBuilder('qr')` creates `qr` for the repository's entity. `join('qr.tariff', 't')` creates `t`.
- Everything inside `join`, `andWhere` and `orderBy` is a **string** (DQL), with no spaces in `qr.price`.
- Placeholder = `:name` (colon, no space). Every placeholder needs one `setParameter('name', $value)`.
- Never concatenate values into the string (SQL injection). Always use `setParameter`.
- Use `andWhere`, not `where`: `where()` removes the conditions added before it.
- With an `if` in the middle, store the builder in `$qb`, then `return $qb->getQuery()->getResult()`.
- Nothing runs until `getQuery()->getResult()`.

### Query parameter into an enum

```php
#[MapQueryParameter] ?Deductible $deductible = null,   // last in the argument list
```
`?deductible=500` -> `Deductible::UpperMid`. Missing -> `null`. Invalid (`?deductible=123`) -> 404.

## Mapping entities -> JSON (uses **getters**)

Without pipe:

```php
$tariffs = $tariffRepository->findAll();
$data = array_map(fn(Tariff $tariff) => [
    'id' => $tariff->getId(),
    'name' => $tariff->getName(),
    'provider' => $tariff->getProvider()->getName(),   // object -> its name
    'deductible' => $tariff->getDeductible()->value,   // enum -> 500
], $tariffs);
return $this->json($data);
```

With pipe:

```php
$data = $tariffRepository->findAll()
    |> (fn(array $tariffs) => array_map(fn(Tariff $tariff) => [
        'id' => $tariff->getId(),
        // ...
    ], $tariffs));
```

Rules:
- `array_map(callback, array)`: callback **first**. (`array_filter(array, callback)` is the other way round.)
- The right side of `|>` must be a **callable**, not a call. Write `(fn(...) => ...)` in parentheses, or `trim(...)`.
- One-argument functions pipe directly: `$name |> trim(...) |> ucfirst(...)`

## Testing an endpoint

```bash
curl http://localhost:8000/api/tariffs

curl -X POST http://localhost:8000/api/quotes \
  -H "Content-Type: application/json" \
  -d '{"carBrand":"VW","carYear":2018,"driverAge":30,"postcode":"10115","deductible":500}'

curl -i ...      # -i also shows the status code + headers (check for 422)
```

In PowerShell 7: use `curl.exe` and plain quotes inside single quotes, with no `\"`:
```powershell
curl.exe -X POST "http://localhost:8000/api/quotes?deductible=500" -H "Content-Type: application/json" -d '{"carBrand":"VW","carYear":2010,"driverAge":22,"postcode":"10115","deductible":500}'
```

An HTML error page: the real message is in the first line, `<!-- ... (500 Internal Server Error) -->`.

Without `Content-Type: application/json`, `#[MapRequestPayload]` cannot read the body and the request fails (415 Unsupported Media Type).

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

## PHPUnit

```bash
composer require --dev symfony/test-pack       # once: PHPUnit + browser-kit
php bin/phpunit                                # all tests
php bin/phpunit tests/Controller               # one folder
php bin/phpunit tests/Service/PriceCalculatorTest.php
php bin/phpunit --filter testCreateQuoteWithInvalidAge
php bin/phpunit --testdox                      # tests as readable sentences
```

- File: `tests/` mirrors `src/`. `src/Service/X.php` -> `tests/Service/XTest.php`, namespace `App\Tests\Service`.
- The class name ends in `Test`. The method is `public`, starts with `test`, returns `void`.
- `.` = pass, `F` = failure, `R` = risky (no assertion), `E` = error.

### Unit test (no Symfony, no database)

```php
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    public function testAppliesDeductibleDiscount(): void
    {
        // Arrange
        $tariff = new Tariff();
        $tariff->setBasePrice(400);
        $tariff->setDeductible(Deductible::UpperMid);
        $request = new QuoteRequest(carBrand: 'VW', carYear: (int) date('Y'), driverAge: 30, postcode: '10115', deductible: Deductible::UpperMid);

        // Act
        $price = (new PriceCalculator())->calculatePrice($request, $tariff);

        // Assert
        $this->assertSame(320.0, $price);   // expected first, actual second
    }
}
```

- `assertSame` = `===`: value **and** type. `320` (int) is not `320.0` (float).
- `assertEquals` = `==`: `320` equals `320.0`.
- Write the expected value as a number worked out by hand. Don't copy the formula from the code.
- `date('Y')` returns a string. Cast it: `(int) date('Y')`.

### Data provider (one test, many rows)

```php
use PHPUnit\Framework\Attributes\DataProvider;

/** @return array<string, array{int, int, float}> [driverAge, carAge, expectedPrice] */
public static function priceCases(): array
{
    return [
        'driver aged 24 is still young' => [24, 0, 336.0],
        'driver aged 25 is not young'   => [25, 0, 320.0],
    ];
}

#[DataProvider('priceCases')]
public function testCalculatesPrice(int $driverAge, int $carAge, float $expected): void { ... }
```

- The provider is `public static`, so it cannot use `$this`.
- PHPUnit runs the test once per row. Each row is a separate test, and the key is its name.
- PHPUnit 12+ only accepts the attribute. The old `@dataProvider` comment no longer works.

Which cases to test: not every combination. Test each rule **at its boundary** (age 24/25, car 10/11 years), with the other rules off, plus **one** row where the rules combine.

### API test (real HTTP request through Symfony)

```php
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class QuoteControllerTest extends WebTestCase
{
    public function testCreateQuoteWithInvalidAge(): void
    {
        $client = static::createClient();          // boots Symfony in the test env

        $payload = ['carBrand' => 'VW', 'carYear' => 2015, 'driverAge' => 16, 'postcode' => '10115', 'deductible' => 500];
        $client->request('POST', '/api/quotes', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload));

        $this->assertResponseStatusCodeSame(422);
    }
}
```

`request()` arguments: `(method, url, formParams, files, serverHeaders, body)`. For JSON, argument 3 is `[]`, 5 is the header, 6 is `json_encode($payload)`.

Useful assertions:
```php
$this->assertResponseIsSuccessful();                                 // 2xx
$this->assertResponseStatusCodeSame(422);
$this->assertResponseHeaderSame('content-type', 'application/json');
$data = json_decode($client->getResponse()->getContent(), true);     // true -> array
$this->assertNotEmpty($data);
```

- An API test sends **JSON**, the way React does. Don't build the DTO yourself.
- Send enums as their number (`'deductible' => 500`), not `Deductible::UpperMid`.
- `json_encode($payload)`, not `json_encode([$payload])`: the extra `[ ]` turns the object into a list.

## Test database

`WebTestCase` uses the **test** env. Doctrine adds `_test` to the database name (`when@test` in `doctrine.yaml`), so tests use `insurex_test`, never the dev database.

```bash
# once, as MySQL root (password: MYSQL_ROOT_PASSWORD in the root .env, not committed)
docker compose exec database mysql -uroot -p                  # type the password at the prompt
# with the password inline: -pPASSWORD, no space after -p
GRANT ALL PRIVILEGES ON insurex_test.* TO 'insurex_user'@'%';

# inside the php container
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:fixtures:load --env=test --no-interaction
php bin/console dbal:run-sql "SELECT COUNT(*) FROM tariff" --env=test
```

Order: database -> tables (migrate) -> data (fixtures) -> check.

Which `DATABASE_URL` wins: real env var (docker-compose `environment:`) > `.env.test.local` > `.env.test` > `.env.local` > `.env`.

## PHPStan

```bash
composer require --dev phpstan/phpstan phpstan/phpstan-doctrine phpstan/extension-installer
vendor/bin/phpstan analyse            # reads phpstan.dist.neon
```

- It checks code **without running it**: types, possible `null`, unknown methods.
- Levels 0 to 10. This project uses 6. Level 6 wants the content type of every `array`:
  `/** @return QuoteResult[] */` above a method that returns `: array`.
- Read the identifier (🪪) to know what kind of error it is.
- `phpstan-doctrine` knows that Doctrine sets `$id`. `extension-installer` turns extensions on without config.
- Entities from `make:entity` (`?string $name = null` for a NOT NULL column) need this in `phpstan.dist.neon`:
  ```neon
  parameters:
      doctrine:
          allowNullablePropertyForRequiredField: true
  ```

Docblock = a comment that starts with `/**` (two stars). PHP ignores it. PHPStan and the IDE read its `@` lines.

## CORS

The browser blocks a request from `localhost:5173` (React) to `localhost:8000` (API), because the port differs. The API must answer with `Access-Control-Allow-Origin`. For a POST with JSON, the browser first sends a **preflight** `OPTIONS` request.

```bash
composer require nelmio/cors-bundle
```

`config/packages/nelmio_cors.yaml`:
```yaml
nelmio_cors:
    defaults:
        origin_regex: true
        allow_methods: ['GET', 'OPTIONS', 'POST', 'PUT', 'PATCH', 'DELETE']
        allow_headers: ['Content-Type', 'Authorization']
        max_age: 3600
    paths:
        '^/api/':
            allow_origin: ['%env(CORS_ALLOW_ORIGIN)%']
```

`.env`: `CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'`

`defaults` also apply to every path that matches no entry under `paths`. Put `allow_origin` under `'^/api/'` so that only the API sends CORS headers.

Check with curl:
```bash
curl -i -H "Origin: http://localhost:5173" http://localhost:8000/api/tariffs
# -> Access-Control-Allow-Origin: http://localhost:5173

curl -i -X OPTIONS -H "Origin: http://localhost:5173" -H "Access-Control-Request-Method: POST" -H "Access-Control-Request-Headers: Content-Type" http://localhost:8000/api/quotes
# -> Access-Control-Allow-Methods / -Headers / -Origin
```
