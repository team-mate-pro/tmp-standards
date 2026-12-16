---
title: "TMP Standards"
subtitle: "Composer package aggregating coding standards, architectural guidelines and PHPStan rules"
author: "TMP Standards"
version: "v1.0"
date: 2026-05-04
template: sh
cover: true
toc: true
toc-depth: 3
---

# TMP Standards

A Composer package aggregating coding standards, architectural guidelines, and PHPStan rules for TMP organization.

## Check Methods

Each standard defines HOW it should be verified. Use this table to understand how to check compliance:

```
┌─────────────┬──────────────────────────────────────────────────────────────┐
│ Method      │ How to Check                                                 │
├─────────────┼──────────────────────────────────────────────────────────────┤
│ PHPSTAN     │ composer phpstan                                             │
│             │ Rule configured in phpstan-extension.neon                    │
├─────────────┼──────────────────────────────────────────────────────────────┤
│ SCRIPT      │ ./vendor/team-mate-pro/tmp-standards/definitions/            │
│             │    {category}/{STANDARD_ID}.sh                               │
├─────────────┼──────────────────────────────────────────────────────────────┤
│ AI          │ claude -p "$(cat vendor/team-mate-pro/tmp-standards/         │
│             │    definitions/{category}/{STANDARD_ID}.prompt.txt)"         │
│             │    --cwd .                                                   │
├─────────────┼──────────────────────────────────────────────────────────────┤
│ MANUAL      │ Human review required - see standard definition              │
└─────────────┴──────────────────────────────────────────────────────────────┘
```

## Project Structure

```
tmp-standards/
├── definitions/                    # Standard definitions (markdown + scripts/prompts)
│   ├── clean-code/
│   │   ├── CC-001-no-persist-in-creational-patterns.md
│   │   └── CC-001-no-persist-in-creational-patterns.prompt.txt  # AI prompt
│   ├── design-patterns/
│   │   └── solid/
│   │       ├── SOLID-001-single-responsibility-principle.md
│   │       ├── SOLID-001-single-responsibility-principle.prompt.txt
│   │       ├── SOLID-002-open-closed-principle.md
│   │       ├── SOLID-002-open-closed-principle.prompt.txt
│   │       ├── SOLID-003-liskov-substitution-principle.md
│   │       ├── SOLID-003-liskov-substitution-principle.prompt.txt
│   │       ├── SOLID-004-interface-segregation-principle.md
│   │       ├── SOLID-004-interface-segregation-principle.prompt.txt
│   │       ├── SOLID-005-dependency-inversion-principle.md
│   │       └── SOLID-005-dependency-inversion-principle.prompt.txt
│   ├── infrastructure/
│   │   ├── INF-001-infrastructure-local-makefile.md
│   │   └── INF-001-infrastructure-local-makefile.sh  # Validation script
│   └── use-case-bundle/
│       ├── UCB-001-use-case-abstract-dto.md
│       ├── UCB-002-use-case-invoke-method.md
│       ├── UCB-003-no-auth-in-use-case.md
│       ├── UCB-004-controller-must-use-response-method.md
│       ├── UCB-005-controller-action-method-suffix.md
│       ├── UCB-007-no-nested-use-case.md
│       └── UCB-008-use-case-must-return-result.md
├── src/                            # Source code
│   ├── Command/                    # Symfony console commands
│   │   ├── RunStandardCommand.php
│   │   └── RunStandardSuiteCommand.php
│   ├── PHPStan/
│   │   └── Rules/
│   │       ├── ControllerActionMethodSuffixRule.php
│   │       ├── UseCaseMustHaveInvokeMethodRule.php
│   │       └── UseCaseParameterMustBeInterfaceRule.php
│   ├── Standard/                   # Standard runner infrastructure
│   │   ├── CheckType.php
│   │   ├── StandardDefinition.php
│   │   ├── StandardRegistry.php
│   │   ├── StandardRunner.php
│   │   └── SuiteRegistry.php
│   └── TmpStandardsBundle.php
├── tests/                          # PHPUnit tests
├── docker/                         # Docker configuration
├── bin/console                     # Symfony console entrypoint
├── composer.json
├── phpstan-extension.neon          # PHPStan extension config
├── phpstan.neon                    # PHPStan config for this package
├── phpunit.xml.dist                # PHPUnit config
└── readme.md
```

## Standard Definitions

### Naming Convention

Each standard must follow the format: `{PREFIX}-{NUMBER}`, e.g., `UCB-001` (UseCase Bundle).
The standard name can be extended with a longer description.

### Prefixes

| Prefix | Category |
|--------|----------|
| `ARCH` | Architecture - REST API design standards |
| `CC`   | Clean Code - general coding best practices |
| `DP`   | Design Patterns - GoF / persistence / domain patterns (e.g. Repository) |
| `FE`   | Frontend - Vue/Nuxt component standards |
| `INF`  | Infrastructure - local development, CI/CD, tooling |
| `SOLID` | Design Patterns - SOLID principles |
| `TEST` | Tests - test structure and patterns |
| `UCB`  | UseCase Bundle - rules for UseCase pattern |

### Requirements

Each standard definition should clearly specify:
- What it applies to
- Usage examples (correct implementation)
- Violation examples (what to avoid)
- Source: where each rule comes from — **Industry standard** (RFC, PSR, …), **Industry convention** (published guidelines and literature) or **TMP decision** (our own choice)
- Rationale for the standard

### Available Standards

| Code | Title | Check Method |
|------|-------|--------------|
| [ARCH-001](definitions/architecture/ARCH-001-rest-api-route-naming.md) | REST API Route Naming Convention | AI |
| [ARCH-002](definitions/architecture/ARCH-002-no-content-format-in-route-path.md) | No Content Format in Route Paths | PHPSTAN + AI |
| [ARCH-003](definitions/architecture/ARCH-003-rest-api-http-semantics.md) | REST API HTTP Semantics | PHPSTAN + AI |
| [CC-001](definitions/clean-code/CC-001-no-persist-in-creational-patterns.md) | No Persistence in Creational Patterns | AI |
| [CC-002](definitions/clean-code/CC-002-fail-fast.md) | Fail Fast | AI |
| [CC-003](definitions/clean-code/CC-003-psr3-exception-logging.md) | PSR-3 Exception Logging Context | PHPSTAN + AI |
| [CC-004](definitions/clean-code/CC-004-no-superglobals-inject-configuration.md) | No Superglobals — Inject Configuration | PHPSTAN + AI |
| [DP-001](definitions/design-patterns/DP-001-repository-pattern.md) | Repository Pattern | AI |
| [FE-001](definitions/frontend/FE-001-component-app-prefix.md) | Custom Component App* Prefix Convention | AI |
| [FE-002](definitions/frontend/FE-002-component-data-attribute.md) | Component data-component Attribute | AI |
| [FE-003](definitions/frontend/FE-003-api-layer-abstractions.md) | API Layer Abstractions and Type Safety | MANUAL |
| [INF-001](definitions/infrastructure/INF-001-infrastructure-local-makefile.md) | Local Development Makefile | SCRIPT |
| [INF-002](definitions/infrastructure/INF-002-php-composer-dump-prod.md) | Composer Environment Dump for Production Builds | AI |
| [INF-003](definitions/infrastructure/INF-003-cicd-pipeline-docker-gitlab.md) | CI/CD Pipeline with Docker on GitLab | AI |
| [INF-004](definitions/infrastructure/INF-004-gitlab-merge-request-policy.md) | GitLab Merge Request Policy | MANUAL |
| [INF-005](definitions/infrastructure/INF-005-changelog-keepachangelog.md) | Changelog (Keep a Changelog) | AI |
| [INF-006](definitions/infrastructure/INF-006-jira-task-standard.md) | Jira Task Standard | AI + MANUAL |
| [INF-007](definitions/infrastructure/INF-007-client-feedback-document.md) | Client Feedback & Change Request Document | AI + MANUAL |
| [INF-008](definitions/infrastructure/INF-008-tag-driven-release-pipeline.md) | Tag-Driven Release Pipeline (variant of INF-003, blue/green) | AI + MANUAL |
| [INF-009](definitions/infrastructure/INF-009-documentation-concise-grouped-entries.md) | Documentation — Concise, Grouped Entries | AI |
| [INF-010](definitions/infrastructure/INF-010-docker-system-prune-force.md) | Docker System Prune Non-Interactive Mode | AI |
| [SOLID-001](definitions/design-patterns/solid/SOLID-001-single-responsibility-principle.md) | Single Responsibility Principle (SRP) | AI |
| [SOLID-002](definitions/design-patterns/solid/SOLID-002-open-closed-principle.md) | Open/Closed Principle (OCP) | AI |
| [SOLID-003](definitions/design-patterns/solid/SOLID-003-liskov-substitution-principle.md) | Liskov Substitution Principle (LSP) | AI |
| [SOLID-004](definitions/design-patterns/solid/SOLID-004-interface-segregation-principle.md) | Interface Segregation Principle (ISP) | AI |
| [SOLID-005](definitions/design-patterns/solid/SOLID-005-dependency-inversion-principle.md) | Dependency Inversion Principle (DIP) | AI |
| [TEST-001](definitions/tests/TEST-001-unified-phpunit-structure.md) | Unified PHPUnit Test Structure | SCRIPT |
| [TEST-002](definitions/tests/TEST-002-behavior-focused-given-when-then.md) | Behavior-Focused Tests with Given-When-Then | AI |
| [TEST-003](definitions/tests/TEST-003-use-case-dto-for-tests.md) | Use Case DTO Classes for Testing | MANUAL |
| [TEST-004](definitions/tests/TEST-004-no-anonymous-classes.md) | No Anonymous Classes | AI |
| [TEST-005](definitions/tests/TEST-005-test-level-responsibilities.md) | Test Level Responsibilities and Shared Test Data | AI |
| [UCB-001](definitions/use-case-bundle/UCB-001-use-case-abstract-dto.md) | UseCase Parameters Must Be Interfaces | PHPSTAN |
| [UCB-002](definitions/use-case-bundle/UCB-002-use-case-invoke-method.md) | UseCase Must Have Invoke Method | PHPSTAN |
| [UCB-003](definitions/use-case-bundle/UCB-003-no-auth-in-use-case.md) | No Authorization in UseCase Layer | AI |
| [UCB-004](definitions/use-case-bundle/UCB-004-controller-must-use-response-method.md) | Controller Must Use $this->response() | AI |
| [UCB-005](definitions/use-case-bundle/UCB-005-controller-action-method-suffix.md) | Controller Action Methods Must Have "Action" Suffix | PHPSTAN |
| [UCB-006](definitions/use-case-bundle/UCB-006-authorization-in-request.md) | Authorization Must Be Handled in Request Class | AI |
| [UCB-007](definitions/use-case-bundle/UCB-007-no-nested-use-case.md) | UseCase Must Not Depend on Another UseCase | PHPSTAN |
| [UCB-008](definitions/use-case-bundle/UCB-008-use-case-must-return-result.md) | UseCase Must Return Result | PHPSTAN |

## Console Commands

The bundle provides Symfony console commands to run standard checks from your project.

### Run a Single Standard

```bash
php bin/console tmp:standard {id}
```

Examples:

```bash
php bin/console tmp:standard test-001    # Run TEST-001 (script-based)
php bin/console tmp:standard ucb-001     # Run UCB-001 (PHPStan-based)
php bin/console tmp:standard cc-001      # Run CC-001 (AI prompt-based)
php bin/console tmp:standard inf-004     # Run INF-004 (manual — skipped with warning)
```

The command exits with code `1` if the check fails.

### Run a Suite

```bash
php bin/console tmp:standard:suite {name}
```

Available suites:

| Suite | Standards | Description |
|-------|-----------|-------------|
| `php-sf-app` | ARCH, CC, SOLID, INF, TEST, UCB | Full check for Symfony applications |
| `php-lib` | CC, SOLID, INF, TEST | Lighter check for PHP libraries |
| `frontend` | FE | Frontend standards |
| `infra` | INF | Infrastructure standards |

Example:

```bash
php bin/console tmp:standard:suite php-sf-app
```

The suite prints a summary table at the end and exits with code `1` if any check fails.

### Options

Both commands accept `--project-dir` to specify the project root (defaults to current directory):

```bash
php bin/console tmp:standard test-001 --project-dir=/path/to/project
```

### Check Types

| Type | Requires | Behavior |
|------|----------|----------|
| **script** | bash | Runs the `.sh` validation script |
| **prompt** | [Claude CLI](https://claude.ai/claude-code) | Runs AI review via Claude CLI |
| **phpstan** | composer phpstan | Runs PHPStan analysis (deduplicated across suite) |
| **manual** | human | Skips with warning (does not fail the suite) |

### Bundle Registration

If your project uses Symfony Flex, the bundle registers automatically. Otherwise, add to `config/bundles.php`:

```php
TeamMatePro\TmpStandards\TmpStandardsBundle::class => ['all' => true],
```

## Validation Scripts

Some standards include validation scripts that can be run to check project compliance.

### INF-001: Makefile Validator

Validates that your project's Makefile conforms to INF-001 standard.

```bash
# Run from project root
./vendor/team-mate-pro/tmp-standards/definitions/infrastructure/INF-001-infrastructure-local-makefile.sh

# Or specify a different path
./vendor/team-mate-pro/tmp-standards/definitions/infrastructure/INF-001-infrastructure-local-makefile.sh /path/to/project
```

**What it checks:**
- Required targets: `start`, `stop`, `fast`, `check`
- Recommended targets: `help`, `check_fast`, `fix`, `tests`
- Required variables: `docker-compose`, `main-container-name`, `vendor-dir`
- Optional include syntax (`-include`)
- Self-documenting `###` comments
- Common aliases (`c`, `cf`, `f`, `t`)

**Exit codes:** `0` = passed, `1` = failed

## PHPStan

This package provides PHPStan rules that enforce TMP coding standards.

### Installation

Add the package to your project using Composer:

```bash
composer require team-mate-pro/tmp-standards --dev
```

For private repository, add to your `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "git@github.com:team-mate-pro/tmp-standards.git"
        }
    ]
}
```

### Configuration

The PHPStan rules are auto-discovered via the `phpstan/extension-installer`. If you have it installed, no additional configuration is needed.

If you don't use the extension installer, include the extension manually in your `phpstan.neon`:

```neon
includes:
    - vendor/team-mate-pro/tmp-standards/phpstan-extension.neon
```

### Available Rules

| Rule | Identifier | Standard |
|------|------------|----------|
| `UseCaseMustHaveInvokeMethodRule` | `useCase.missingInvoke` | [UCB-002](definitions/use-case-bundle/UCB-002-use-case-invoke-method.md) |
| `UseCaseParameterMustBeInterfaceRule` | `useCase.parameterMustBeInterface` | [UCB-001](definitions/use-case-bundle/UCB-001-use-case-abstract-dto.md) |
| `ControllerActionMethodSuffixRule` | `controller.actionMethodSuffix` | [UCB-005](definitions/use-case-bundle/UCB-005-controller-action-method-suffix.md) |
| `PsrLoggerExceptionContextKeyRule` | `logger.exceptionContextKey` | [CC-003](definitions/clean-code/CC-003-psr3-exception-logging.md) |
| `NoSuperglobalAccessRule` | `superglobal.directAccess`, `superglobal.envFunctionCall` | [CC-004](definitions/clean-code/CC-004-no-superglobals-inject-configuration.md) |
| `NoNestedUseCaseRule` | `useCase.nestedUseCase` | [UCB-007](definitions/use-case-bundle/UCB-007-no-nested-use-case.md) |
| `NoAnonymousClassRule` | `class.anonymousImplementsInterface`, `class.anonymous` | [TEST-004](definitions/tests/TEST-004-no-anonymous-classes.md) |
| `UseCaseMustReturnResultRule` | `useCase.mustReturnResult` | [UCB-008](definitions/use-case-bundle/UCB-008-use-case-must-return-result.md) |
| `RestApiRoutePathRule` | `restApi.pathSegmentCase`, `restApi.trailingSlash`, `restApi.fileExtension`, `restApi.nestingDepth`, `restApi.formatInPath` | [ARCH-003](definitions/architecture/ARCH-003-rest-api-http-semantics.md), [ARCH-002](definitions/architecture/ARCH-002-no-content-format-in-route-path.md) |

### Disabling Rules

All rules are auto-discovered via `phpstan/extension-installer`. If you need to skip a specific rule in your project, disable it in your `phpstan.neon` using the `ignoreErrors` parameter with the rule identifier:

```neon
parameters:
    ignoreErrors:
        # Disable a rule entirely
        -
            identifier: controller.actionMethodSuffix

        # Disable a rule for specific paths
        -
            identifier: useCase.missingInvoke
            paths:
                - src/Legacy/*

        # Disable a rule with a message pattern
        -
            identifier: useCase.parameterMustBeInterface
            message: '#UseCase "Legacy.*" parameter#'
```

Available rule identifiers:

| Identifier | Rule |
|------------|------|
| `useCase.missingInvoke` | `UseCaseMustHaveInvokeMethodRule` |
| `useCase.parameterMustBeInterface` | `UseCaseParameterMustBeInterfaceRule` |
| `controller.actionMethodSuffix` | `ControllerActionMethodSuffixRule` |
| `logger.exceptionContextKey` | `PsrLoggerExceptionContextKeyRule` |

You can also ignore errors inline with PHPStan comments:

```php
/** @phpstan-ignore controller.actionMethodSuffix */
public function legacyEndpoint(): JsonResponse
{
    // ...
}
```

### Rule Details

#### UseCaseMustHaveInvokeMethodRule

Every class ending with `UseCase` must have an `__invoke()` method. Abstract classes are exempt.

```php
// CORRECT
final readonly class CreateUserUseCase
{
    public function __invoke(CreateUserDtoInterface $dto): Result
    {
        // ...
    }
}

// VIOLATION - missing __invoke()
final readonly class CreateUserUseCase
{
    public function execute(CreateUserDtoInterface $dto): Result
    {
        // ...
    }
}
```

See [UCB-002](definitions/use-case-bundle/UCB-002-use-case-invoke-method.md) for detailed documentation.

#### UseCaseParameterMustBeInterfaceRule

UseCase `__invoke()` method parameters must be **interfaces** or **scalar types**. Concrete classes are not allowed.

```php
// CORRECT - interface parameter
public function __invoke(CreateUserDtoInterface $dto): Result

// CORRECT - scalar parameters
public function __invoke(string $userId, int $limit): Result

// VIOLATION - concrete class parameter
public function __invoke(CreateUserRequest $request): Result
```

See [UCB-001](definitions/use-case-bundle/UCB-001-use-case-abstract-dto.md) for detailed documentation.

#### ControllerActionMethodSuffixRule

Public methods in controllers extending `AbstractRestApiController` must end with the `Action` suffix. Private, protected, static, and magic methods are exempt.

```php
// CORRECT - public methods have "Action" suffix
final class ShopController extends AbstractRestApiController
{
    public function getShopAction(): JsonResponse { /* ... */ }
    public function createShopAction(): JsonResponse { /* ... */ }

    private function logPayload(): void { /* ... */ } // exempt
}

// VIOLATION - missing "Action" suffix
final class CustomerController extends AbstractRestApiController
{
    public function importAllExternalCustomers(): JsonResponse { /* ... */ }
}
```

See [UCB-005](definitions/use-case-bundle/UCB-005-controller-action-method-suffix.md) for detailed documentation.

#### PsrLoggerExceptionContextKeyRule

When a `\Throwable` is passed to a PSR-3 `LoggerInterface` call (`error`, `critical`, `warning`, `notice`, `info`, `debug`, `log`), it **must** live under the context key `'exception'`. PSR-3 §1.3 reserves that key so Sentry/Monolog can extract the full stack trace and previous-exception chain. Any other key (`'error'`, `'throwable'`, `'e'`, `'ex'`, numeric) is flagged.

```php
// CORRECT
$this->logger->error('Payment failed', ['exception' => $e, 'orderId' => $order->getId()]);

// VIOLATION — wrong key
$this->logger->error('Payment failed', ['error' => $e]);

// VIOLATION — numeric key
$this->logger->error('Payment failed', [$e]);
```

See [CC-003](definitions/clean-code/CC-003-psr3-exception-logging.md) for detailed documentation (including the other CC-003.2 – CC-003.6 sub-rules, enforced via the AI prompt).

## Development

### Requirements

- Docker & Docker Compose

### Setup

```bash
make start
```

### Running All Checks

```bash
make check
```

This runs PHPCS, PHPStan, and unit tests with 100% coverage enforcement.

### Individual Commands

```bash
make phpcs          # Code style
make phpstan        # Static analysis
make tests_unit     # Unit tests with coverage
make fix            # Auto-fix code style
```

### Writing Definitions

All definition files (`definitions/**/*.md`) **must be written in English**. This ensures consistency across the codebase and makes definitions accessible to all team members.

A definition file must follow this structure:

```markdown
# {PREFIX}-{NUMBER}: {Title in English}

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/{category}/{FILENAME}.md

## Check Method
| Method | Command |
|--------|---------|
| **{METHOD}** | `{command}` |

## Definition
{Clear description of the standard in English}

## Correct Usage
{Code examples showing compliant implementation}

## Violation
{Code examples showing what to avoid}

## Rationale
{Numbered list explaining why this standard exists}
```

**Checklist for new definitions:**

1. Create `definitions/{category}/{PREFIX}-{NUMBER}-{slug}.md` — the definition itself (in English)
2. Add a `## Source` section with the origin of every rule (see `CLAUDE.md`, "Rule Origin")
3. Create the check method file alongside it:
   - PHPStan rule → `src/PHPStan/Rules/` + test in `tests/PHPStan/Rules/`
   - AI prompt → `{PREFIX}-{NUMBER}-{slug}.prompt.txt`
   - Script → `{PREFIX}-{NUMBER}-{slug}.sh`
4. Add the standard to the "Available Standards" table in this `readme.md`
5. Add a changelog entry in `CHANGELOG.md` under `[Unreleased]`

### Maintaining the Changelog

This project follows [INF-005](definitions/infrastructure/INF-005-changelog-keepachangelog.md) — the Keep a Changelog standard.

**When to update:** Every change that adds, modifies, or removes a standard must be recorded in `CHANGELOG.md`.

**How to update:**

1. Open `CHANGELOG.md` and find the `## [Unreleased]` section at the top
2. Add your entry under the correct category (in this order, skip empty ones):
   - `### Added` — new standards, new rules, new features
   - `### Changed` — modifications to existing standards or rules
   - `### Deprecated` — standards marked for removal
   - `### Removed` — deleted standards or rules
   - `### Fixed` — bug fixes in rules or scripts
   - `### Security` — security-related fixes
3. Write a short, human-readable description in Polish (preferred) or English — one feature = one bullet with a short label, related points as nested keyword sub-bullets ([INF-009](definitions/infrastructure/INF-009-documentation-concise-grouped-entries.md))
4. Link to Jira task if applicable: `[TMP-123](https://jira.team-mate.pl/browse/TMP-123)`
5. Link to `docs/changelog-details/{slug}.md` for complex/critical changes

**When releasing a version:**

1. Replace `## [Unreleased]` content with a versioned header: `## [X.Y.Z] - YYYY-MM-DD`
2. Add a fresh empty `## [Unreleased]` section above it
3. Add the diff link at the bottom of the file

**Example workflow:**

```markdown
## [Unreleased]

### Added
- Standard INF-006: nowy standard XYZ [TMP-999](https://jira.team-mate.pl/browse/TMP-999)

### Fixed
- Poprawiono regułę PHPStan UCB-001 dla nullable typów
```

## License

Proprietary - Team Mate Pro

<!-- bump: 2026-05-04T20:56:07Z -->
