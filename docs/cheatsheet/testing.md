# Testing: curl, PHPUnit, test database, PHPStan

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

### POST from the Chrome console

The address bar sends only GET. For POST: open a tab on `localhost:8000` (otherwise CORS blocks it), press F12, go to Console:

```js
fetch('http://localhost:8000/api/contracts', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ quoteResultId: 1, paymentInterval: 12, firstName: 'Anna', phone: '15112345678' })
}).then(async r => console.log(r.status, await r.text()))   // status + raw body, works for JSON and HTML
```

- Use `r.text()`, not `r.json()`. A 500 is an HTML page, and `r.json()` then fails with "Unexpected token '<'".
- Only the error title of a 500: `.then(r => r.text()).then(t => console.log(t.match(/<title>([\s\S]*?)<\/title>/)[1]))`
- Full error: Network tab -> click the request -> Response.
- No `var/log/dev.log` in this setup: the error is only in the response.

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
