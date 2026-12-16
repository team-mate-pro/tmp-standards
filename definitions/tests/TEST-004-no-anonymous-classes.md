# TEST-004: No Anonymous Classes

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/tests/TEST-004-no-anonymous-classes.md

## Check Method

| Method | Command |
|--------|---------|
| **PHPStan** | `NoAnonymousClassRule` (this bundle, enabled via `phpstan-extension.neon`) |
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/tests/TEST-004-no-anonymous-classes.prompt.txt)" --cwd .` |

> No *off-the-shelf* static analysis rule enforces this — see [Tooling](#tooling). This bundle
> ships its own: `TeamMatePro\TmpStandards\PHPStan\Rules\NoAnonymousClassRule`.

## Definition

An object that has a constructor, state, or more than a trivial method body must be a **named
class in its own file**. `new class (...) implements Foo { ... }` is a full-blown object without
a name: nothing else can reference it, nothing can extend it, a stack trace calls it
`class@anonymous`, and the next test that needs the same thing pastes it again.

This applies to production code and — because that is where the pattern breeds — especially to
tests, where anonymous classes are used as test doubles, DTOs, and stub implementations.

## Applies To

- Test classes (`tests/**`), where the pattern is most common
- UseCase, Service, Factory, and Controller classes
- Any file where an interface is implemented inline

## Rules

### TEST-004.1: No Anonymous Class Implementing a Project Interface

An interface owned by the project must be implemented by a named class. Implementing it with
`new class implements FooInterface` is a violation regardless of how short the body is.

### TEST-004.2: No Anonymous Class With a Constructor or State

An anonymous class that declares a constructor, a promoted property, or a property is a
violation. Constructor plus state plus methods is exactly what a named class is for.

### TEST-004.3: Test Doubles Live in a Shared Directory

Stubs, fakes, spies, and in-memory implementations used by tests must live in a dedicated
directory (`tests/Support/`, `tests/_Data/TestDouble/`, or whatever the project already uses),
one class per file — not inside the test that happens to need them first.

### TEST-004.4: No Second Class Declared in a Test File

A test file declares exactly one class: the test case. A helper class defined below (or inside)
the test case is a violation, named or not.

### TEST-004.5: Permitted Exceptions

An anonymous class is acceptable only when **all** of the following hold: it has no constructor,
no properties, and one method whose body is a single statement — and it exists to satisfy an
abstract framework class in a single place (for example a throwaway `Kernel` subclass in a
bootstrap file). Anything more gets a name.

## Correct Usage

### Test double as a named class

```php
<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\UseCase\ReportRoll\ReportRollDtoInterface;

final readonly class ReportRollDto implements ReportRollDtoInterface
{
    public function __construct(
        private string $orderId,
        private float $amount,
    ) {
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }
}
```

```php
// In the test — one readable line, reusable from every other test
$result = ($useCase)(new ReportRollDto('0192a1b2-0001-7c3d-8e4f-000000000001', 60.0));
```

### Capturing collaborator as a named class

```php
<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Psr\Log\AbstractLogger;

/**
 * Logger that keeps what it was told instead of writing it anywhere.
 */
final class CapturingLogger extends AbstractLogger
{
    /** @var list<array{level: mixed, message: string|\Stringable, context: array<string, mixed>}> */
    private array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => $message, 'context' => $context];
    }

    /** @return list<array{level: mixed, message: string|\Stringable, context: array<string, mixed>}> */
    public function records(): array
    {
        return $this->records;
    }
}
```

## Violation Examples

### Anonymous DTO in a test helper method

```php
// WRONG
private function report(string $orderId, float $amount): ReportRollDtoInterface
{
    return new class ($orderId, $amount) implements ReportRollDtoInterface {
        public function __construct(
            private readonly string $orderId,
            private readonly float $amount,
        ) {
        }

        public function getOrderId(): string
        {
            return $this->orderId;
        }

        public function getAmount(): float
        {
            return $this->amount;
        }
    };
}
```

**Problem:** twenty lines of object with no name. The next test case cannot call it, a failure
reports `class@anonymous%0` instead of a class, and the helper method exists only to hide the
declaration. Violates TEST-004.1 and TEST-004.2.

**Correct:** move it to `tests/Support/ReportRollDto.php` and call `new ReportRollDto(...)`.

### Anonymous repository stub

```php
// WRONG
$orders = new class implements ProductionOrderRepository {
    public function find(ProductionOrderId $id): ?ProductionOrder
    {
        return null;
    }

    public function store(ProductionOrder $order): void
    {
    }
};
```

**Problem:** every test that needs "the repository knows nothing" rewrites this block, and each
copy drifts when the interface gains a method. Violates TEST-004.1 and TEST-004.3.

**Correct:** one `InMemoryProductionOrderRepository` in the shared test-double directory; the
compiler then points at every test the moment the interface changes.

### Second class declared in the test file

```php
// WRONG — two classes in tests/Unit/ReportRollUseCaseTest.php
final class ReportRollUseCaseTest extends TestCase
{
    // ...
}

final class FailingEventPublisher implements EventsPublisherInterface
{
    // ...
}
```

**Problem:** the class is invisible to autoloading conventions and to anyone searching by file
name. Violates TEST-004.4.

**Correct:** its own file under the shared test-double directory.

### Anonymous class standing in for a value object

```php
// WRONG
$clock = new class {
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-01-01 08:00:00');
    }
};
```

**Problem:** the type is unnameable, so nothing can type-hint it, and the frozen instant is
buried in the middle of a test. Violates TEST-004.2.

**Correct:** `FrozenClock` implementing the project's clock interface.

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| TEST-004.1 | TMP decision | reuse and readable stack traces; note: symplify `NoTestMocksRule` recommends `new class implements SomeType {}` over mocks |
| TEST-004.2 | TMP decision | an object with state deserves a name that can be reused and type-hinted |
| TEST-004.3 | TMP decision | shared directory for reuse; stub/fake/spy vocabulary comes from G. Meszaros, xUnit Test Patterns |
| TEST-004.4 | Industry standard | PSR-1: each class is in a file by itself |
| TEST-004.5 | TMP decision | narrow escape hatch for throwaway framework subclasses |

## Rationale

1. **Reuse** — a named class is used by the second test; an anonymous one is retyped.
2. **Readability** — the test reads `new ReportRollDto(...)`; the object's shape is elsewhere,
   where it belongs. Twenty lines of scaffolding stop competing with the scenario.
3. **Diagnosability** — failures, stack traces, and coverage reports print a class name instead
   of `class@anonymous%0`.
4. **Type safety** — an anonymous class cannot be named in a type hint, a `@var`, a
   `#[CoversClass]`, or a `instanceof` in another file.
5. **Refactoring** — when the interface gains a method, one named implementation breaks in one
   place; five inline copies break in five, and are found one test run at a time.
6. **Single class per file** — the convention the rest of the codebase already follows
   (PSR-4), applied to tests too.

## Tooling

There is **no ready-made static analysis rule** for this at the time of writing:

| Tool | Status |
|---|---|
| PHPStan core (levels 0–10) | No rule. Anonymous classes are analysed like any other class. |
| `phpstan/phpstan-strict-rules` | No rule about anonymous classes. |
| `ergebnis/phpstan-rules` | 32 rules, none for this. Anonymous classes appear only as an *exemption* — `Classes\FinalRule` requires `final` of non-anonymous classes. |
| `shipmonk-rnd/phpstan-rules` | ~40 rules, nothing about anonymous classes. |
| `symplify/phpstan-rules` | The opposite: `NoTestMocksRule` **recommends** `new class implements SomeType {}` over PHPUnit mocks. |
| `spaze/phpstan-disallowed-calls` | Matches by name; an anonymous class has no name to match. |
| `ekino/phpstan-banned-code` | Node allow-list is closed (`Expr_Eval`, `Expr_Exit`, …); `Stmt_Class` is not supported. |
| `phpat/phpat` | Selectors work on class names and namespaces — outside its model. |
| `slevomat/coding-standard` | 40 sniffs under `Sniffs/Classes`, none for this. PHPCSExtra's `Universal.Classes.RequireAnonClassParentheses` is formatting only. |
| PHP-CS-Fixer | Only `class_definition` formatting. |
| PHPMD | No rule. |
| Rector | Can *create* anonymous classes; does not forbid them. |

This bundle therefore ships its own rule —
`TeamMatePro\TmpStandards\PHPStan\Rules\NoAnonymousClassRule`, registered in
`phpstan-extension.neon` and active in every project that requires `team-mate-pro/tmp-standards`.
It reports two identifiers:

| Identifier | Trigger |
|---|---|
| `class.anonymousImplementsInterface` | anonymous class with an `implements` clause (TEST-004.1) |
| `class.anonymous` | anonymous class with a constructor, a property, more than one method, or a method body longer than one statement (TEST-004.2) |

The TEST-004.5 exemption is built in: an anonymous class with no constructor, no state and at
most one single-statement method is not reported.

Implementation note — the rule checks `$node->getAttribute('anonymousClass')`, **not**
`$node->isAnonymous()`: PHPStan names anonymous classes `AnonymousClassXXXX` before rules see
them, so `isAnonymous()` always returns false ([phpstan#6214](https://github.com/phpstan/phpstan/issues/6214)).

Two practical notes for a project adopting it:

- Existing violations belong in `ignoreErrors` by identifier and path, not in a lowered
  strictness — fix them as the files are touched.
- A project whose `phpstan.dist.neon` analyses only `src` must add `tests` to `paths` first,
  or the rule will never see the code it exists for.

## Relation to Other Standards

- **TEST-003** requires a concrete `*Dto` class next to every `*DtoInterface`, which removes the
  most common reason to reach for an anonymous class. TEST-004 is the general rule; TEST-003 is
  the specific remedy for use-case DTOs.
- **TEST-001** defines the PHPUnit directory layout the shared test-double directory belongs to.
