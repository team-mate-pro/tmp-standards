---
title: "UCB-008: UseCase Must Return Result"
subtitle: "Use Case Bundle standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-10-09
template: sh
cover: true
toc: true
toc-depth: 3
---

# UCB-008: UseCase Must Return Result

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/use-case-bundle/UCB-008-use-case-must-return-result.md

## Check Method

| Method | Command |
|--------|---------|
| **PHPStan** | `vendor/bin/phpstan analyse` |
| **Rule class** | `TeamMatePro\TmpStandards\PHPStan\Rules\UseCaseMustReturnResultRule` |

## Definition

Every UseCase returns `TeamMatePro\Contracts\Collection\Result` (package `team-mate-pro/contracts`) from
`__invoke()` — always, and nothing else.
The payload (entity, collection, export DTO, …) travels **inside** the `Result`; the outcome
(success, not found, failure, …) is expressed by its `ResultType`. A UseCase never returns an arbitrary shape.

### UCB-008.1: `__invoke()` Declares `Result` as Its Native Return Type

The return type of `__invoke()` must be the native declaration `TeamMatePro\Contracts\Collection\Result`. A `@return Result` PHPDoc on an untyped
method does not count. Generic narrowing in PHPDoc (`@return Result<Shop>`) on top of the native type is encouraged.

### UCB-008.2: No Custom Return Shapes

A UseCase must not return an entity, a DTO, an array, a scalar, a `Response` or any purpose-built object — including
classes that merely carry the suffix (`ExportResult`, `ImportResult`) and a project's own class named `Result`
(`App\Shared\Result`). Such objects are a payload: pass them to
`Result::withItem()` / `Result::withCollection()`.

### UCB-008.3: No `void`, Nullable or Union Return Types

`void`, `?Result` and `Result|Something` are forbidden. A UseCase with nothing to return returns
`Result::create()`. "Not found" is `Result::create(ResultType::NOT_FOUND, …)`, not `null`.

## Detection

A class is treated as a UseCase when its class name ends with `UseCase` (same as UCB-002). The return type is
accepted only when it is a single class type that resolves to exactly `TeamMatePro\Contracts\Collection\Result` —
a class of the same short name from any other namespace is a violation. Classes without `__invoke()` are
skipped — that is reported by UCB-002.

## Violation

```php
// WRONG: returns a custom shape
final readonly class ExportJobPositionTemplatesUseCase
{
    public function __construct(
        private JobPositionTemplateRepositoryInterface $templates,
        private ContractorByIdInterface $contractors,
    ) {
    }

    public function __invoke(ExportJobPositionTemplatesDtoInterface $dto): JobPositionTemplateExport // VIOLATION (UCB-008.2)
    {
        $contractorId = $dto->getContractorId();
        $contractor = $this->contractors->getOne($contractorId);

        return new JobPositionTemplateExport(
            contractorName: $contractor->getCompany()->getName(),
            contractNumber: $contractor->getContract()->getContractNumber(),
            offerId: $contractor->getMedicalCareContractOfferId(),
            templates: $this->templates->findAllByContractor($contractorId),
        );
    }
}
```

```php
// WRONG: null instead of a NOT_FOUND result
public function __invoke(GetShopDtoInterface $dto): ?Result // VIOLATION (UCB-008.3)

// WRONG: nothing returned — the caller cannot tell success from failure
public function __invoke(ArchiveShopDtoInterface $dto): void // VIOLATION (UCB-008.3)

// WRONG: PHPDoc only
/** @return Result */
public function __invoke(GetShopDtoInterface $dto) // VIOLATION (UCB-008.1)
```

PHPStan error:
```
UseCase "ExportJobPositionTemplatesUseCase" must declare TeamMatePro\Contracts\Collection\Result as the return type of __invoke(). Wrap the payload in Result instead of returning a custom shape.
```

## Correct Usage

```php
use TeamMatePro\Contracts\Collection\Result;

final readonly class ExportJobPositionTemplatesUseCase
{
    public function __construct(
        private JobPositionTemplateRepositoryInterface $templates,
        private ContractorByIdInterface $contractors,
    ) {
    }

    /**
     * @return Result<JobPositionTemplateExport>
     */
    public function __invoke(ExportJobPositionTemplatesDtoInterface $dto): Result
    {
        $contractorId = $dto->getContractorId();
        $contractor = $this->contractors->getOne($contractorId);

        return Result::create()->withItem(new JobPositionTemplateExport(
            contractorName: $contractor->getCompany()->getName(),
            contractNumber: $contractor->getContract()->getContractNumber(),
            offerId: $contractor->getMedicalCareContractOfferId(),
            templates: $this->templates->findAllByContractor($contractorId),
        ));
    }
}
```

```php
// Nothing to return
public function __invoke(ArchiveShopDtoInterface $dto): Result
{
    // ...
    return Result::create();
}
```

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| UCB-008.1 | TMP decision | one return contract for every caller; `Result` from `team-mate-pro/contracts` |
| UCB-008.2 | TMP decision | outcome and payload travel together; result objects have precedent (S. Wlaschin, "Railway Oriented Programming"); note: many PHP codebases return the payload and signal failure with exceptions |
| UCB-008.3 | TMP decision | "not found" is a `ResultType`, not `null`; no void, nullable or union return types |

## Rationale

1. **One contract for every caller.** `AbstractRestApiController::response()` (UCB-004) maps `ResultType` to an
   HTTP status. A UseCase returning a custom object cannot go through it, so the controller starts building the
   response by hand — and the status-code mapping gets re-invented per endpoint.

2. **Failure has a place to live.** A custom shape can only describe success. Everything else leaks out as `null`,
   `false` or an exception used for control flow. `Result` carries the outcome type, message and error code next to
   the payload.

3. **Entry points stay interchangeable.** The same UseCase runs from HTTP, CLI and a message handler. All of them
   read the outcome the same way instead of learning a per-UseCase return shape.

4. **Signatures stop drifting.** When a UseCase that "always succeeds" gains its first failure path, a
   `Result`-returning signature does not change; a custom-shape one breaks every caller.

5. **Uniform tests.** Every UseCase test asserts `$result->getType()` first, then the payload (TEST-003).

## Exception

None. Abstract UseCases that declare `__invoke()` are checked as well.

## Related Standards

- **UCB-002**: UseCase Must Have Invoke Method
- **UCB-004**: Controller Must Use $this->response()
- **CC-002**: Fail Fast
