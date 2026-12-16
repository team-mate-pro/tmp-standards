---
title: "UCB-007: UseCase Must Not Depend on Another UseCase"
subtitle: "Use Case Bundle standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-08-21
template: sh
cover: true
toc: true
toc-depth: 3
---

# UCB-007: UseCase Must Not Depend on Another UseCase

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-007-no-nested-use-case.md

## Check Method

| Method | Command |
|--------|---------|
| **PHPStan** | `vendor/bin/phpstan analyse` |
| **Rule class** | `TeamMatePro\TmpStandards\PHPStan\Rules\NoNestedUseCaseRule` |

## Definition

A UseCase is a **leaf** of the application layer. It must not inject, hold, instantiate or invoke another UseCase.
Shared logic belongs to a domain service; sequencing of two business intentions belongs to the caller
(Controller, CLI Command, Message Handler, Saga).

### UCB-007.1: No UseCase Injected Into a UseCase

A UseCase constructor (including promoted properties) must not accept a parameter typed as another UseCase
(`*UseCase`, `*UseCaseInterface`).

### UCB-007.2: No UseCase in a Property or Method Signature

The same applies to typed properties, setters and any other method signature of the UseCase — the dependency is
forbidden regardless of how it is wired.

### UCB-007.3: No UseCase Instantiated Inside a UseCase

`new SomeOtherUseCase(...)` inside a UseCase body is forbidden — it hides the dependency from the container and
still nests the two intentions.

### UCB-007.4: Composition Belongs to the Caller

When one HTTP request must trigger two business intentions, the presentation layer invokes both UseCases in
sequence. When both UseCases share logic, that logic is extracted into a service/domain object injected into both.

## Detection

A class is treated as a UseCase when **either**:

- its class name ends with `UseCase` (e.g. `PublishArticleUseCase`), **or**
- its namespace contains a `UseCase` segment (e.g. `App\Article\UseCase\PublishArticleHandler`).

A dependency is treated as a UseCase when its class name ends with `UseCase` or `UseCaseInterface`.
The namespace is deliberately **not** used for dependencies — a `UseCase` namespace usually also contains DTO
interfaces and result objects, which are legal dependencies.

## Violation

```php
// WRONG: UseCase injects another UseCase
final readonly class PublishArticleUseCase
{
    public function __construct(
        private ArticleRepositoryInterface $articleRepository,
        private NotifyAuthorUseCase $notifyAuthorUseCase, // VIOLATION (UCB-007.1)
    ) {
    }

    public function __invoke(PublishArticleDtoInterface $dto): Result
    {
        $article = $this->articleRepository->find($dto->getArticleId());
        $article->publish();
        $this->articleRepository->save($article);

        ($this->notifyAuthorUseCase)(new NotifyAuthorDto($article)); // nested intention
        // WRONG: also a violation of UCB-007.3
        (new ArchiveDraftUseCase($this->articleRepository))($dto);

        return Result::success($article);
    }
}
```

```php
// WRONG: hidden behind an interface — still another UseCase
final readonly class RegisterUserUseCase
{
    public function __construct(
        private SendWelcomeEmailUseCaseInterface $sendWelcomeEmail, // VIOLATION (UCB-007.1)
    ) {
    }
}
```

## Correct Usage

### Option A — the caller orchestrates

```php
final class ArticleController extends AbstractRestApiController
{
    public function __construct(
        private PublishArticleUseCase $publishArticle,
        private NotifyAuthorUseCase $notifyAuthor,
    ) {
    }

    public function publishAction(PublishArticleRequest $request): JsonResponse
    {
        $result = ($this->publishArticle)($request);

        ($this->notifyAuthor)(new NotifyAuthorDto($result->getArticle()));

        return $this->response($result);
    }
}
```

### Option B — shared logic extracted into a service

```php
// Shared logic lives in a service, injected into both UseCases
final readonly class ArticleNotifier
{
    public function __construct(
        private MailerInterface $mailer,
    ) {
    }

    public function notifyAuthor(Article $article): void
    {
        // ...
    }
}

final readonly class PublishArticleUseCase
{
    public function __construct(
        private ArticleRepositoryInterface $articleRepository,
        private ArticleNotifier $notifier, // OK: a service, not a UseCase
    ) {
    }
}
```

### Option C — the second intention reacts to an event

```php
final readonly class PublishArticleUseCase
{
    public function __construct(
        private ArticleRepositoryInterface $articleRepository,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function __invoke(PublishArticleDtoInterface $dto): Result
    {
        // ...
        $this->eventDispatcher->dispatch(new ArticlePublishedEvent($article));

        return Result::success($article);
    }
}

// A listener/message handler triggers the second UseCase — outside the first one
final readonly class NotifyAuthorOnArticlePublished
{
    public function __construct(
        private NotifyAuthorUseCase $notifyAuthor,
    ) {
    }

    public function __invoke(ArticlePublishedEvent $event): void
    {
        ($this->notifyAuthor)(new NotifyAuthorDto($event->getArticle()));
    }
}
```

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| UCB-007.1 | TMP decision | one UseCase = one business intention; no single canonical source; note: UML use-case modeling allows «include» between use cases |
| UCB-007.2 | TMP decision | same as UCB-007.1, whatever the wiring |
| UCB-007.3 | TMP decision | same as UCB-007.1; `new` also hides the dependency from the container |
| UCB-007.4 | TMP decision | caller orchestrates, shared logic goes to a service or an event listener; no single canonical source |

## Rationale

1. **One UseCase = one business intention.** A UseCase calling another one means the class no longer answers
   "what does the user want to do" but "in what order do things happen" — that is orchestration, and it belongs
   to the layer that knows the context (Controller, Command, Handler).

2. **Reuse via UseCase is fake reuse.** The reusable part is almost never the whole intention — it is the two or
   three lines in the middle. Injecting the whole UseCase drags along its DTO, its validation, its transaction
   boundary and its result object. Extracting a service reuses exactly what is shared.

3. **Transaction and error boundaries stay predictable.** Two nested UseCases mean two flush/commit boundaries
   inside one call. When the inner one fails, the outer one is left half-applied — a bug that surfaces in
   production, not in tests.

4. **Testability.** A UseCase whose dependencies are repositories and services is tested against a handful of
   interfaces. A UseCase depending on another UseCase forces the test to build the inner UseCase's DTO and to
   know its rules — the test for A starts failing when B changes.

5. **Dependency graph stays acyclic.** UseCase → UseCase edges quickly become cycles (`A → B → A`), and Symfony
   reports them as a circular reference at container compile time, far away from the real cause.

6. **Clean Architecture.** UseCases sit on the same layer. Dependencies point *inward* — towards the domain —
   never sideways. A sideways edge makes the application layer a graph instead of a set of entry points.

7. **Reusability across entry points.** The same UseCase runs from HTTP, CLI and message queue. Nesting hardcodes
   the sequence into the inner call, so the CLI cannot invoke just the first half.

## Exception

None. If two intentions must always happen together as one transaction, that is a **single** business intention —
model it as one UseCase and extract the internals into domain services.

## Related Standards

- **UCB-001**: UseCase Parameters Must Be Interfaces
- **UCB-002**: UseCase Must Have Invoke Method
- **UCB-003**: No Authorization Decisions in UseCase Layer
- **DP-001**: Repository Pattern
