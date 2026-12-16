# CC-004: No Superglobals — Inject Configuration

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/clean-code/CC-004-no-superglobals-inject-configuration.md

## Check Method

| Method | Command |
|--------|---------|
| **PHPSTAN** | `composer phpstan` — rules `superglobal.directAccess` and `superglobal.envFunctionCall` enforce CC-004.1 and CC-004.2 |
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/clean-code/CC-004-no-superglobals-inject-configuration.prompt.txt)" --cwd .` — full standard (CC-004.1 – CC-004.4) |

## Definition

Application code **must not** read global state directly. Configuration comes in through the constructor; request data comes in through the `Request` object. `$_ENV`, `$_SERVER`, `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_SESSION`, `$_FILES`, `$GLOBALS`, `getenv()` and `putenv()` are forbidden outside the framework bootstrap.

## Applies To

- Every class under `src/` — entities, use cases, services, controllers, repositories, message handlers, commands
- Twig extensions, event listeners, validators, and any code running inside the container

**Exempt (bootstrap only):** `public/index.php`, `bin/console`, `src/Kernel.php`, `tests/bootstrap.php`, and Symfony's own `Dotenv`/`Request::createFromGlobals()` plumbing.

## Rules

### CC-004.1: No Superglobal Access

No `$_ENV`, `$_SERVER`, `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_SESSION`, `$_FILES`, `$GLOBALS` in application code.

### CC-004.2: No `getenv()` / `putenv()`

Environment variables are read once, by the framework, and exposed as container parameters. `putenv()` mutates process-wide state and is never acceptable in application code.

### CC-004.3: Configuration Is a Constructor Dependency

A value from the environment must arrive as a typed constructor argument — `#[Autowire('%env(APP_SECRET)%')]`, `#[Autowire('%env(bool:APP_EIH_AVAILABLE)%')]`, or a bound container parameter. Typed env processors (`bool:`, `int:`, `float:`, `json:`, `csv:`) replace hand-rolled `filter_var()` / `(int)` casts at the call site.

### CC-004.4: Request Data Comes From `Request`

HTTP input is read from the `Request` object (controller argument or `RequestStack`), never from `$_GET` / `$_POST` / `$_SERVER`. Entities must not read the request at all — the caller passes the value in.

## Correct Usage

```php
final readonly class OrderVersionFactory
{
    public function __construct(
        #[Autowire('%env(int:APP_ORDER_VERSION)%')]
        private int $orderVersion,
    ) {}

    public function create(): Order
    {
        return new Order($this->orderVersion);
    }
}
```

```php
// Request data — controller, not superglobal
public function showAction(Request $request): Response
{
    $orderId = $request->query->getInt('orderId');
    $ip      = $request->getClientIp();
    // ...
}
```

```yaml
# config/services.yaml — bind a value used in many services
services:
    _defaults:
        bind:
            string $appSecret: '%env(APP_SECRET)%'
```

## Violation

```php
// WRONG — entity reaches into global state
final class Order
{
    public function bumpVersion(): void
    {
        $this->version = (int) $_ENV['APP_ORDER_VERSION']; // ❌ CC-004.1
    }
}

// WRONG — hidden dependency, untestable, no typing
final class Feature
{
    public function isAvailable(): bool
    {
        return (bool) filter_var(getenv('APP_EIH_AVAILABLE'), FILTER_VALIDATE_BOOLEAN); // ❌ CC-004.2
    }
}

// WRONG — request data outside the Request object
$order = $this->repository->find($_GET['orderId']); // ❌ CC-004.4
```

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| CC-004.1 | Industry convention | Symfony docs: request data via the `Request` object, configuration via `%env()%` parameters; the forbidden list and the exempt bootstrap files are a TMP decision |
| CC-004.2 | TMP decision | env vars are read once by the framework; `putenv()` mutates process-wide state that leaks between requests in long-running workers |
| CC-004.3 | Industry convention | Martin Fowler, "Inversion of Control Containers and the Dependency Injection pattern" (2004, constructor injection); Symfony docs on env var processors and `#[Autowire]` |
| CC-004.4 | Industry convention | Symfony docs "The Request object"; the ban on entities reading the request is a TMP decision |

## Rationale

1. **Hidden dependencies.** A constructor signature is the contract of a class. `$_ENV['X']` deep inside a method is a dependency nobody can see from the outside, so nothing warns you when the variable is missing until production throws an undefined-key error.
2. **Untestable.** Testing a class that reads `$_ENV` means mutating process-global state in the test and restoring it afterwards — order-dependent, leaky, and impossible to run in parallel. An injected `string $appSecret` needs no setup at all.
3. **`$_ENV` is not reliable.** It is populated only when `variables_order` includes `E`. Under PHP-FPM, in workers, and in CLI images with a trimmed `php.ini`, the same code silently reads `null` — while `%env(...)%` always resolves through Symfony's `Dotenv` + container.
4. **No typing, no validation.** Superglobals are `mixed` strings. Env processors (`int:`, `bool:`, `json:`) convert and validate once, at container compile time, instead of a cast repeated at every call site.
5. **Cacheable and auditable.** Values resolved through the container land in the compiled container: one place lists every environment variable the application needs. Scattered `$_ENV` reads cannot be enumerated, which makes deployments and env-var audits guesswork.
6. **Global writes are shared mutable state.** `putenv()` and `$_SERVER['X'] = …` mutate the whole process — in a long-running worker (Messenger, RoadRunner, FrankenPHP) that state leaks into the next request.

## Reference

- [Symfony — Configuration Based on Environment Variables](https://symfony.com/doc/current/configuration.html#configuration-based-on-environment-variables)
- [Symfony — Environment Variable Processors](https://symfony.com/doc/current/configuration/env_var_processors.html)
- [Symfony — Accessing Request Data](https://symfony.com/doc/current/controller.html#the-request-object)
- [PHP — `variables_order`](https://www.php.net/manual/en/ini.core.php#ini.variables-order)
