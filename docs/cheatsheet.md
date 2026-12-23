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

Without `Content-Type: application/json`, `#[MapRequestPayload]` cannot read the body and the request fails (415 Unsupported Media Type).
