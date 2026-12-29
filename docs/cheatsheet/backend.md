# Backend: Symfony + Doctrine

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

Saving: `$entityManager->persist($obj);` then `$entityManager->flush();` (flush = actually runs the SQL).

### Picking field types in `make:entity`

| Data | Type | Why |
|---|---|---|
| Money | `integer`, in **cents** | Floats round wrong (`0.1 + 0.2`). |
| Count, year | `integer` | |
| Phone, contract number, postcode | `string` | No maths on it. A leading 0 or `+` is kept. INT max is 2,147,483,647, so an 11-digit phone number does not fit. |
| Date only | `date` (DATE_MUTABLE) | |
| Date + time | `datetime_immutable` | |

- **Never `number`**: it is BcMath `Number` (a decimal type), not an int.
- Unique column: `#[ORM\Column(length: 30, unique: true)]` creates a UNIQUE INDEX.
- Optional field: `nullable: true` in the column **and** `?string` in PHP.
- Entity = one table. A thing that exists 12 times (installments) is its **own entity** with ManyToOne, not a column.
- Do not run the migration yet? Delete the file, fix the entities, run `make:migration` again. After you have run `migrate`, every change becomes a **new** migration.
- "Unknown column ..." at runtime: the migration was generated but **not executed**. Run `doctrine:migrations:migrate`.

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
- A constraint with a list needs the **name**: `#[Assert\Choice(choices: [12, 4, 1])]`. `Assert\Choice([12, 4, 1])` gives a 500 in Symfony 8 ("Passing an array of options ... is no longer supported").
- Optional field: `public readonly ?string $email`. A missing JSON key becomes `null`.
- Email: `#[Assert\Email] #[Assert\Length(max: 25)]`. Keep the max equal to the DB column length, otherwise MySQL fails with a 500 instead of a 422.
- DTO fields are `public readonly`: read them directly (`$request->firstName`), there are no getters.
- int from JSON into an enum: `PaymentInterval::from($request->paymentInterval)`.

## Service

A plain class in `src/Service/`. Symfony injects what the constructor asks for (autowiring).

```php
readonly class ContractService
{
    public function __construct(
        private EntityManagerInterface $entityManager,     // use Doctrine\ORM\EntityManagerInterface;
        private InstallmentPlanner $planner,    // same namespace, no use line needed
    ) {}
}
```

In the controller, ask for it as an argument: `public function create(ContractService $service)`.

## Transaction + locking (Contract signing)

```php
use Doctrine\DBAL\LockMode;

return $this->entityManager->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($request) {
    // 1. load + lock the row that many requests fight over
    $tariff = $entityManager->find(Tariff::class, $id, LockMode::PESSIMISTIC_WRITE);   // SELECT ... FOR UPDATE

    // 2. check -> throw = ROLLBACK of everything
    if ($tariff->getRemainingContingent() !== null && $tariff->getRemainingContingent() <= 0) {
        throw new ContingentExhaustedException();
    }

    // 3. lock by something other than id -> DQL query
    $sequence = $entityManager->createQuery('SELECT s FROM App\Entity\ContractNumberSequence s WHERE s.Year = :year')
        ->setParameter('year', $year)
        ->setLockMode(LockMode::PESSIMISTIC_WRITE)
        ->getOneOrNullResult();

    // 4. create objects, persist() them, change managed objects (no persist needed)
    // ...
    return $contract;   // wrapInTransaction returns this
});                     // end: flush + COMMIT, locks released
```

- `wrapInTransaction` = begin, run the function, flush, commit. An exception -> rollback, and the exception goes on to the controller.
- `PESSIMISTIC_WRITE` = a second request **waits** at this line until the first commits. Without it, two requests read "1 left" at the same time, and both sell.
- `function (...) use ($a, $b) { }` = an anonymous function (closure). PHP closures do **not** see outside variables: list them in `use (...)`. (In JS, `x => ...` sees them automatically.)
- **DQL** = SQL with **entity and property names**: `App\Entity\ContractNumberSequence s`, `s.Year` (the PHP property, so watch the capital letter).
- `find()` and `findOneBy()` cannot lock. Use `find($class, $id, LockMode::...)` or a query with `setLockMode()`.
- An object loaded through Doctrine is **managed**: a setter call is enough, and flush saves it.

### Number sequence (IX-2026-000042)

A table with one row per year (`year` UNIQUE, `lastNumber`). Lock the row, add 1, format:

```php
if ($sequence === null) {               // first contract of the year
    $sequence = (new ContractNumberSequence())->setYear($year)->setLastNumber(0);
    $entityManager->persist($sequence);
}
$sequence->setLastNumber($sequence->getLastNumber() + 1);
$number = sprintf('IX-%d-%06d', $year, $sequence->getLastNumber());   // %06d: 42 -> 000042
```

Why not `COUNT(*) + 1` or the auto-increment id: two parallel requests get the same number, the id is known only after the insert, and the id does not restart every year.

## Own exception -> HTTP status

```php
// src/Exception/ContingentExhaustedException.php   (folder = namespace: App\Exception)
namespace App\Exception;
class ContingentExhaustedException extends \RuntimeException {}
```

```php
try {
    $contract = $service->sign($request);
} catch (ContingentExhaustedException) {          // catch ONLY your own exception
    return new JsonResponse(['error' => 'Tariff contingent exhausted'], 409);
}
return new JsonResponse(['contractNumber' => $contract->getContractNumber()], 201);
```

- Never `catch (\Exception)`: it also catches the 404 and turns every error into your 409.
- `throw new NotFoundHttpException('...')` (in `Symfony\Component\HttpKernel\Exception`) becomes a 404 without any catch.
- The namespace must match the folder (`src/Exception` -> `App\Exception`). Otherwise: "class not found".

## PHP traps from the contract mock

| Wrong | Right | Why |
|---|---|---|
| `$x != null` | `$x !== null` | With `!=`, PHP treats `0` as equal to `null`. |
| `!$x` to test for null | `$x === null` | `!0` is also `true`. |
| `(int)$enum` | `$enum->value` | An enum cannot be cast. |
| `round($cents / 12, 2)` | `intdiv($cents, 12)` | Cents are whole numbers. |
| `$arr[-1]` | `end($arr)` | PHP has no negative index. |
| `$list[] = $planner->plan(...)` | `$list = $planner->plan(...)` | `[]` appends the whole array as **one** item. |
| `"+12/$n months"` | `$step = 12 / $n;` then `"+{$step} months"` | No maths inside a string. |
| `$a - $b - 1 * $c` | `$a - ($b - 1) * $c` | `*` runs before `-`. |
| `$date->modify(...)` on a shared `\DateTime` | `clone $date` per object | `\DateTime` changes itself, so all objects end up with the last date. |
| `new Foo->bar()` | `(new Foo())->bar()` (PHP 8.4+: `new Foo()->bar()`) | |
| `->setA(1); ->setB(2);` | `->setA(1)->setB(2);` | Only the last call in a chain ends with `;`. |
| `$entityManager->find(...)` inside `if (...)` only | `$x = $entityManager->find(...); if (!$x) ...` | Store it, you need it later. |
| `try { find() } catch` for "not found" | `if ($x === null)` | `find()` returns null, it does not throw. |

## Money: float price -> cents

`QuoteResult::price` is a float, but **already in cents** (21912.0 = 219.12 €). Only round it:

```php
(int) round($quoteResult->getPrice())    // NOT * 100
```

If a price is in euros (`219.12`), use `(int) round($price * 100)`. Use `round` first, because `219.12 * 100` can be `21911.9999…`, and `(int)` alone cuts it to 21911. Check the unit of your data first: the fixtures (`basePrice: 31900`) and the frontend (`price / 100`) show it.

## Installment plan (split a premium)

```php
$count = $interval->value;            // 12, 4, 1
$base  = intdiv($premiumCents, $count);
$step  = 12 / $count;                 // months between installments
$date  = clone $start;
for ($i = 1; $i <= $count; $i++) {
    $list[] = (new Installment())->setAmountCents($base)->setDueDate(clone $date)->setPaid(false);
    $date->modify("+{$step} months");
}
end($list)->setAmountCents($premiumCents - ($count - 1) * $base);   // last one takes the remainder
```

100001 cents monthly: 11 × 8333 + 8338 = 100001.

Dates: `new \DateTime()` = now, `new \DateTime('today')` = today 00:00, `new \DateTime('2026-01-15')` = a fixed date (use this in tests).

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
