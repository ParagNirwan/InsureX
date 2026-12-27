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
