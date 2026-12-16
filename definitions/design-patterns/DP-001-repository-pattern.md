---
title: "DP-001: Repository Pattern"
subtitle: "Design Patterns standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-05-07
template: sh
cover: true
toc: true
toc-depth: 3
---

# DP-001: Repository Pattern

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/design-patterns/DP-001-repository-pattern.md

## Check Method

| Method | Command |
|--------|---------|
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/design-patterns/DP-001-repository-pattern.prompt.txt)" --cwd .` |

## Definition

A **Repository** is the **only** boundary through which the application layer (UseCase, Service, Domain) reaches persistent state. It is split into two artifacts:

- A **Repository interface**, owned by the module/domain, expressed in **domain vocabulary** and free of any persistence technology in its public contract.
- One or more **concrete implementations** (e.g. `Doctrine{Name}Repository`, `Cached{Name}Repository`, `InMemory{Name}Repository`) that own the technology choice (Doctrine ORM, DBAL, Elasticsearch, Redis, in-memory) and implement the interface.

Persistence concerns — `EntityManagerInterface`, `QueryBuilder`, `Connection`, ORM-specific filters/listeners, raw SQL, cache keys — must remain inside the concrete implementation. Anything above the Repository (UseCase, Service, Domain entity, DTO) must depend only on the interface.

## Rules

### DP-001.1: Domain Vocabulary in the Interface

The Repository interface must speak the domain language: method names describe **what business intent** is being satisfied, not how persistence is achieved. Parameters are scalars, value objects, entities or other domain interfaces.

```php
// Correct
interface PlayerRepositoryInterface
{
    public function getOne(string $id): Player;
    public function findByTeam(string $teamId): array;
    public function search(FindPlayersCriteria $criteria, User $user): PaginatedCollection;
}

// Incorrect — exposes Doctrine, leaks query-building responsibility to caller
interface PlayerRepositoryInterface
{
    public function createQueryBuilder(): QueryBuilder;
    public function executeDql(string $dql, array $params): array;
}
```

### DP-001.2: No Persistence Types in the Interface Signature

Interface method signatures (parameter types and return types) and the surrounding `use` block must not reference vendor-specific persistence types. Forbidden in the interface:

- `Doctrine\ORM\EntityManagerInterface`
- `Doctrine\ORM\QueryBuilder`
- `Doctrine\DBAL\Connection`
- `Doctrine\Common\Collections\Collection` / `ArrayCollection`
- `Elastica\*`, `Predis\*`, `Aws\DynamoDb\*`, etc.
- Custom infrastructure helpers that are themselves typed against the above (e.g. an `AccessFilterBuilder` whose `apply()` takes a `QueryBuilder` — using it as a parameter type forces the caller into Doctrine-land even though the symbol name doesn't say "Doctrine").

If the interface needs to expose a collection, return a domain-owned shape (an `array` of entities, `iterable<T>`, or a project-owned `PaginatedCollection<T>`), never a Doctrine collection.

### DP-001.3: Persistence Technology Stays in the Concrete Implementation

`EntityManagerInterface`, `QueryBuilder`, ORM filters and similar plumbing are injected **into the concrete repository's constructor** (or composed inside it). The concrete repository is the single owner of the technology decision.

```php
// Correct — Doctrine concerns confined to the implementation
final readonly class DoctrinePlayerRepository implements PlayerRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private AccessFilterBuilder $accessFilter,   // OK here — it's the Doctrine impl
    ) {}

    public function search(FindPlayersCriteria $criteria, User $user): PaginatedCollection
    {
        $qb = $this->em->createQueryBuilder()->from(Player::class, 'p')->select('p');
        $this->accessFilter->apply($qb, 'p', 'player', 'can_read', $user);
        return QueryBuilderPaginator::paginate($qb, $criteria->pagination, $criteria->sort, 'p', [...]);
    }
}
```

### DP-001.4: No `EntityManagerInterface` (or Equivalent) Above the Repository

UseCases, application Services, domain Entities, DTOs and Controllers must not inject:

- `EntityManagerInterface`, `ManagerRegistry`, `ObjectManager`
- `Connection` (DBAL)
- `EntityRepository`-typed dependencies obtained via `$em->getRepository(Foo::class)`
- Any ORM-level cache, lifecycle listener or unit-of-work primitive

Every persistence access goes through the module's Repository interface.

```php
// Violation — UseCase reaches into Doctrine
final readonly class GoogleAuthUseCase
{
    public function __construct(private EntityManagerInterface $em) {}    // VIOLATION (DP-001.4)

    public function __invoke(GoogleAuthDto $dto): Result
    {
        $user = $this->em->getRepository(User::class)               // VIOLATION (DP-001.4)
            ->findOneBy(['email' => $dto->getEmail()]);
        // ...
    }
}

// Correct — same use case, depends on a domain interface
final readonly class GoogleAuthUseCase
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function __invoke(GoogleAuthDto $dto): Result
    {
        $user = $this->users->findOneByEmail($dto->getEmail());
        // ...
    }
}
```

### DP-001.5: One Persistence Layer per Module

A module owns its Repository interface and its primary concrete implementation. Other modules read that module's data **only** through the interface. Cross-module direct ORM access (e.g. module B doing `$em->getRepository(ModuleAEntity::class)`) is forbidden — module A is the only place allowed to know its tables and joins.

### DP-001.6: Decorators Implement the Same Interface

Cross-cutting wrappers (caching, logging, metrics, retry) are implemented as **decorators** that implement the same Repository interface. They wrap the inner repository through that interface — never through the concrete class.

```php
// Correct — same contract, decorates an interface, not a concrete class
#[AsDecorator(decorates: PlayerRepositoryInterface::class)]
final class CachedPlayerRepository implements PlayerRepositoryInterface
{
    public function __construct(
        #[AutowireDecorated] private PlayerRepositoryInterface $inner,
        private TagAwareCacheInterface $cache,
    ) {}

    public function getOne(string $id): Player
    {
        return $this->cache->get("player.$id", fn () => $this->inner->getOne($id));
    }
}
```

The decorator must not introduce new methods that bypass the interface, and must not add framework-specific parameters to existing methods.

### DP-001.7: No "Pseudo-Repositories" Disguised as Services

A class that injects `EntityManagerInterface` and exposes a handful of `find*` / `query*` methods is a Repository — name it that way and place it under `Repository/`, even if the data shape is denormalized or read-only (then prefer a `*ViewQuery` / `*Reader` repository, but still expose it via an interface and keep Doctrine inside it).

```php
// Violation — "Service" that is really a fan-out repository
final class TriggerDetectorService
{
    public function __construct(private EntityManagerInterface $em) {}    // VIOLATION (DP-001.7)

    // 20+ methods like:
    public function findPlayersWithLowAttendance(string $orgId): array
    {
        return $this->em->createQueryBuilder()->from(Player::class, 'p')->...->getResult();
    }
}

// Correct — split into a Reader (read-model) and an orchestrator Service
interface AttendanceReaderInterface
{
    public function findPlayersWithLowAttendance(string $organizationId): array;
}

final class TriggerDetectorService
{
    public function __construct(private AttendanceReaderInterface $attendance) {}
}
```

### DP-001.8: Return Domain Objects, Never Persistence Proxies

Methods on the Repository return domain entities, value objects, project-owned collection shapes (`PaginatedCollection<T>`, `iterable<T>`, `array`) or `null`. Returning a `Doctrine\ORM\Internal\*`, `LazyCriteriaCollection`, raw `Statement` or `Result` is a leak.

## Forbidden in Layers Above the Repository

| Symbol / Pattern                                    | Allowed in Concrete Repo? | Allowed in UseCase / Service / Controller / Entity? |
|-----------------------------------------------------|---------------------------|------------------------------------------------------|
| `Doctrine\ORM\EntityManagerInterface`               | yes                       | **no** (DP-001.4)                                    |
| `Doctrine\ORM\QueryBuilder`                         | yes                       | **no** (DP-001.2 / DP-001.4)                         |
| `Doctrine\DBAL\Connection`                          | yes                       | **no**                                               |
| `Doctrine\Common\Collections\Collection`            | yes (internally)          | **no** as return / param type                        |
| `$em->getRepository(Foo::class)`                    | yes                       | **no**                                               |
| Custom helpers typed against the above (e.g. `apply(QueryBuilder, ...)`) | yes | **no** (would re-introduce Doctrine through the back door) |
| `EntityRepository` injected directly                | n/a                       | **no** (use the module interface)                    |

## Correct Usage

```php
// 1) Domain-owned interface
namespace App\Modules\TeamManagement\Player\Repository;

use App\Modules\Identity\Authentication\Entity\User;
use App\Modules\TeamManagement\Player\Entity\Player;
use TeamMatePro\Contracts\Collection\PaginatedCollection;

interface PlayerRepositoryInterface
{
    public function getOne(string $id): Player;

    public function findOneByEmail(string $email): ?Player;

    /** @return PaginatedCollection<Player> */
    public function search(FindPlayersCriteria $criteria, User $user): PaginatedCollection;

    public function store(Player $player): void;

    public function remove(Player $player): void;
}
```

```php
// 2) Doctrine implementation owns the persistence stack
namespace App\Modules\TeamManagement\Player\Repository;

use App\Modules\Identity\Authorization\Filter\AccessFilterBuilder;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePlayerRepository implements PlayerRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private AccessFilterBuilder $accessFilter,
    ) {}

    public function search(FindPlayersCriteria $criteria, User $user): PaginatedCollection
    {
        $qb = $this->em->createQueryBuilder()->select('p')->from(Player::class, 'p');
        $this->accessFilter->apply($qb, 'p', 'player', 'can_read', $user);
        return QueryBuilderPaginator::paginate($qb, $criteria->pagination, $criteria->sort, 'p', [...]);
    }

    // ... other methods, all Doctrine-flavored, none of it visible upward.
}
```

```php
// 3) UseCase depends on the interface only
final readonly class FindPlayersUseCase
{
    public function __construct(
        private PlayerRepositoryInterface $players,
        private UserRepositoryInterface $users,
    ) {}

    public function __invoke(FindPlayersDtoInterface $dto): Result
    {
        $user = $this->users->getActive($dto->getUserId());
        return Result::create()->with($this->players->search($dto->toCriteria(), $user));
    }
}
```

## Violation Examples

```php
// Violation A: Doctrine type leaks into the interface contract
interface ExerciseRepositoryInterface
{
    public function search(
        FindExercisesCriteria $criteria,
        User $user,
        AccessFilterBuilder $filter,    // VIOLATION (DP-001.2): callers must know about Doctrine
    ): PaginatedCollection;
}
```

```php
// Violation B: UseCase injects EntityManagerInterface
final readonly class FacebookAuthUseCase
{
    public function __construct(
        private EntityManagerInterface $em,   // VIOLATION (DP-001.4)
    ) {}

    public function __invoke(FacebookAuthDto $dto): Result
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $dto->getEmail()]);
        // ...
    }
}
```

```php
// Violation C: Cross-module ORM access
final readonly class ExportInvoicesUseCase
{
    public function __construct(private EntityManagerInterface $em) {}

    public function __invoke(ExportInvoicesDto $dto): Result
    {
        // VIOLATION (DP-001.5): Finance module reaching into Player module's table directly
        $players = $this->em->getRepository(Player::class)->findBy(['organization' => $dto->getOrganizationId()]);
        // ...
    }
}
```

```php
// Violation D: Pseudo-repository labelled as a Service
final class TriggerDetectorService                          // VIOLATION (DP-001.7)
{
    public function __construct(private EntityManagerInterface $em) {}

    // 25 methods that all do `$this->em->createQueryBuilder()->...`
}
```

```php
// Violation E: Returning a Doctrine collection
interface RoleRepositoryInterface
{
    public function findByOrganization(string $organizationId): Collection;   // VIOLATION (DP-001.8)
}
```

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| DP-001.1 | Industry convention | Eric Evans, Domain-Driven Design (2003): Repository and ubiquitous language; Martin Fowler, Patterns of Enterprise Application Architecture (2002): Repository |
| DP-001.2 | Industry convention | Evans (Repository as a collection-like domain abstraction); DIP (Robert C. Martin); the explicit ban list, incl. Doctrine `Collection`, is a TMP decision |
| DP-001.3 | Industry convention | Alistair Cockburn, Hexagonal Architecture / Ports and Adapters (2005); Fowler, PoEAA: Repository |
| DP-001.4 | TMP decision | every persistence access goes through the module's Repository interface, applying DIP — note: Symfony and Doctrine docs routinely inject `EntityManagerInterface` into services and controllers |
| DP-001.5 | TMP decision | one module owns its tables and joins; related to DDD bounded contexts but the per-module rule is ours |
| DP-001.6 | Industry convention | GoF, Design Patterns (1994): Decorator; `#[AsDecorator]` is Symfony's mechanism for it |
| DP-001.7 | TMP decision | naming and placement (`Repository/`, `*Reader`, `*ViewQuery`) are ours, so query-heavy classes are visible as repositories |
| DP-001.8 | Industry convention | Evans, DDD: repositories return domain objects (aggregates); the allowed return shapes (`PaginatedCollection<T>`, `iterable<T>`, `array`) are a TMP decision |

## Rationale

1. **Stable domain, swappable infrastructure.** When the persistence technology changes (Doctrine → API Platform read model, MySQL → Postgres, ORM → DBAL projection), only the concrete repository moves. The interface, the UseCases that depend on it, and the tests stay untouched.

2. **Testability.** With a domain-only interface, UseCases are unit-testable using a hand-rolled or mocked repository — no Doctrine bootstrapping, no test database, no lifecycle hooks. The Doctrine implementation is exercised separately in integration tests.

3. **No leaky abstractions.** A method signature that takes a `QueryBuilder` (or a helper typed against one) silently forces every caller — and every caller's caller — to depend on Doctrine. The compiler never warns; the dependency graph just quietly grows roots into the ORM.

4. **Single source of persistence truth per module.** Without DP-001.5, two modules end up issuing different queries against the same table with different join strategies and divergent assumptions. Centralising those queries in one Repository keeps invariants and indexes obvious.

5. **Decorators stay honest.** Caching/logging decorators that implement the same interface (DP-001.6) cannot bypass the contract or sneak framework parameters through; they are drop-in replacements that preserve every guarantee the interface makes.

6. **Consistent boundary for future cross-cutting concerns.** Once the boundary is firm, it is easy to layer audit logging, metrics, retries, multi-tenancy, soft-delete filters, etc. as decorators — instead of scattering the same logic across UseCases.

7. **Matches the intent of `serek-dev/ssa-core-bundle` Result/Repository conventions and Symfony DI.** Both already nudge consumers toward depending on interfaces; DP-001 makes that explicit and enforceable.

## Relation to Other Standards

- **SOLID-005 (Dependency Inversion Principle):** DP-001 is the concrete shape of DIP for the persistence boundary. SOLID-005 says "depend on abstractions"; DP-001 names *which* abstraction (the Repository interface) and *what* must stay below it (Doctrine and friends).
- **SOLID-004 (Interface Segregation Principle):** Repository interfaces should be cohesive per aggregate. Splitting "read-side projection" methods into a `*ReaderInterface` is encouraged when the read shape diverges from write needs.
- **UCB-003 (No Authorization in UseCase):** Same boundary discipline, different cross-cutting concern. DP-001 keeps Doctrine out of UseCases; UCB-003 keeps Symfony Security out of them.

## Exceptions

- **Migration/CLI maintenance commands** that exist to manipulate raw schema state (e.g. `app:openfga:idiomatic-setup`, data-fix one-shots) may inject `EntityManagerInterface`/`Connection` directly when the operation is explicitly schema-level and would be absurd to express through a domain Repository. Mark such classes with a class-level comment justifying the exception.
- **Doctrine type/event listeners, lifecycle subscribers, fixtures and purger utilities** are infrastructure code that lives below the Repository boundary; DP-001 does not apply to them.
- **Read-models / projections** (`*ViewQuery`, `*Dbal`, `*Reader`) are still Repositories under DP-001.7 — they must expose a domain interface even when the implementation is raw SQL or Elastic.

<!-- bump: 2026-05-07 -->
