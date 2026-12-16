---
title: "ARCH-003: REST API HTTP Semantics"
subtitle: "Architecture standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-12-16
template: sh
cover: true
toc: true
toc-depth: 3
---

# ARCH-003: REST API HTTP Semantics

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/architecture/ARCH-003-rest-api-http-semantics.md

## Check Method

| Method | Command |
|--------|---------|
| **PHPSTAN** | `composer phpstan` — `RestApiRoutePathRule` enforces ARCH-003.6 (`restApi.pathSegmentCase`, `restApi.trailingSlash`, `restApi.fileExtension`, `restApi.nestingDepth`) and ARCH-002.1 (`restApi.formatInPath`) on `#[Route]` attributes |
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/architecture/ARCH-003-rest-api-http-semantics.prompt.txt)" --cwd .` — full standard (ARCH-003.1 – ARCH-003.7) |

## Definition

[ARCH-001](./ARCH-001-rest-api-route-naming.md) defines what a route is called (plural nouns, no verbs, sub-resources). [ARCH-002](./ARCH-002-no-content-format-in-route-path.md) moves the response format from the path to the `Accept` header. ARCH-003 covers the rest of the HTTP contract: what each method may do, which status code it returns, how errors look, what a path looks like and how collections are filtered.

## Rules

### ARCH-003.1: Applicability

The standard applies when the project exposes a REST API: routes under `/api`, API Platform resources, or controllers returning JSON resources. A project without a REST API is reported as "not applicable".

Endpoints whose shape is dictated by a third party (payment webhooks, OAuth callbacks, health checks, framework routes) are listed in an explicit exemption list and skipped. For the PHPStan rule, exempt them with `ignoreErrors` and the rule identifier, or keep them outside the configured API prefix.

### ARCH-003.2: Method Semantics

| Method | Semantics |
|--------|-----------|
| `GET`, `HEAD` | safe: no side effects, no writes |
| `POST` | creates a resource or starts a non-idempotent operation |
| `PUT` | replaces a resource; idempotent |
| `PATCH` | partial update |
| `DELETE` | removes a resource; idempotent (a second call returns `404` or `204`, never `500`) |

### ARCH-003.3: Status Codes

| Situation | Status |
|-----------|--------|
| resource created | `201` + `Location` header (or the new identifier in the body) |
| deleted / no content to return | `204` |
| accepted for asynchronous processing | `202` |
| validation failed | `422` |
| state conflict (duplicate, wrong state, concurrent change) | `409` |
| missing or invalid authentication | `401` |
| authenticated, no permission | `403` |
| resource of another tenant (IDOR) | `403` or `404` — one choice per project |
| method not supported on the route | `405` |

An error is never returned as `200` with `{"error": ...}` in the body.

### ARCH-003.4: Content Negotiation

Completes [ARCH-002.3](./ARCH-002-no-content-format-in-route-path.md):

- an `Accept` header the endpoint cannot satisfy returns `406 Not Acceptable`,
- a request body with an unsupported `Content-Type` returns `415 Unsupported Media Type`,
- the response `Content-Type` matches the representation actually sent.

### ARCH-003.5: Error Format

All error responses share one shape across the API, preferably [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457) `application/problem+json`, with a machine-readable code (`type` / `code`) and, for validation, a violation `key` per field. Translated text alone is not enough: clients must not parse messages.

### ARCH-003.6: Path Format

- static segments in lowercase kebab-case: `/training-sessions`, not `/trainingSessions` or `/training_sessions`
- no trailing slash: `/api/players`, not `/api/players/`
- no file extensions: `/api/reports/{id}`, not `/api/reports/{id}.pdf` or `/{id}.{_format}`
- resource identifiers in the path, not in the query string: `/api/players/{id}`, not `/api/players?id=…`
- at most two path parameters: `/api/clubs/{clubId}/teams/{teamId}` is the limit; deeper resources become top-level resources with a filter (`/api/players?team={teamId}`)

Parameters starting with `_` (`{_locale}`) are framework parameters and do not count.

### ARCH-003.7: Collections via Query Parameters

Filtering, sorting and pagination use query parameters, not path segments:

```
GET /api/players?status=active&sort=-createdAt&page=2&limit=50   ✅
GET /api/players/active                                          ❌
GET /api/players/sorted-by-name                                  ❌
```

List responses carry pagination metadata in one consistent shape across the API.

## Configuration (PHPStan)

`RestApiRoutePathRule` checks only routes whose full path (class prefix + method path) starts with a configured prefix. The default is `/api`:

```neon
parameters:
    tmpStandards:
        restApiPathPrefixes:
            - /api
            - /v1
```

The rule reads string literals from `#[Route]` (`Symfony\Component\Routing\Attribute\Route` and the older `Annotation\Route`), including localized path arrays. Paths built from constants or YAML/XML routing are left to the AI check.

## Correct Usage

```php
#[Route('/api/clubs/{clubId}/training-sessions')]
final class TrainingSessionController extends AbstractRestApiController
{
    #[Route('', methods: ['GET'])]             // list, filters in the query: ?from=2026-01-01&sort=-startsAt
    public function listAction(): Response {}

    #[Route('', methods: ['POST'])]            // 201 + Location
    public function createAction(): Response {}

    #[Route('/{id}', methods: ['PATCH'])]      // 200 with the resource, 422 on validation, 409 on wrong state
    public function updateAction(): Response {}

    #[Route('/{id}', methods: ['DELETE'])]     // 204
    public function deleteAction(): Response {}
}
```

```http
HTTP/1.1 422 Unprocessable Content
Content-Type: application/problem+json

{
  "type": "validation_failed",
  "title": "Validation failed",
  "status": 422,
  "violations": [
    { "propertyPath": "startsAt", "key": "training.starts_at.in_past" }
  ]
}
```

## Violation

```php
#[Route('/api/trainingSessions/', methods: ['GET'])]                          // ❌ .6 camelCase, trailing slash
#[Route('/api/reports/{id}.{_format}', methods: ['GET'])]                     // ❌ .6 file extension
#[Route('/api/clubs/{clubId}/teams/{teamId}/players/{playerId}')]             // ❌ .6 three path parameters
#[Route('/api/players/active', methods: ['GET'])]                             // ❌ .7 filter as a path segment
#[Route('/api/players/{id}/deactivate', methods: ['GET'])]                    // ❌ .2 GET with a side effect (and ARCH-001.2 verb)
```

```php
return new JsonResponse(['error' => 'Player not found'], 200);                // ❌ .3 error with 200
return new JsonResponse(['message' => 'Nieprawidłowa data'], 400);            // ❌ .3 validation is 422, .5 no machine-readable code
```

### How to Fix

| Violation | Fix |
|-----------|-----|
| `/trainingSessions/` | `/training-sessions` |
| `/{id}.{_format}` | `/{id}` + `Accept` header (ARCH-002) |
| `/clubs/{c}/teams/{t}/players/{p}` | `/players/{p}`, or `/players?team={t}` for the list |
| `/players/active` | `/players?status=active` |
| `GET /players/{id}/deactivate` | `PATCH /players/{id}` with `{"status": "inactive"}` (ARCH-001.3) |
| `200` + `{"error"}` | `404` / `409` / `422` with the problem+json body |

## Rules Summary

- **ARCH-003.1:** Applies to projects exposing a REST API; third-party-shaped endpoints are listed as exemptions
- **ARCH-003.2:** `GET`/`HEAD` safe, `PUT`/`DELETE` idempotent, `POST` creates, `PATCH` partially updates
- **ARCH-003.3:** Status codes: `201` + `Location`, `204`, `202`, `422`, `409`, `401`, `403`, `403`/`404` for IDOR, `405`; never an error with `200`
- **ARCH-003.4:** Unsupported `Accept` → `406`, unsupported `Content-Type` → `415`
- **ARCH-003.5:** One error format, preferably RFC 9457 problem+json, with machine-readable codes
- **ARCH-003.6:** Lowercase kebab-case, no trailing slash, no file extensions, identifiers in the path, at most two path parameters (PHPStan)
- **ARCH-003.7:** Filtering, sorting and pagination via query parameters

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| ARCH-003.1 | TMP decision | scope and exemption list, so third-party-shaped endpoints are not reported |
| ARCH-003.2 | Industry standard | RFC 9110 (safe and idempotent methods); RFC 5789 (PATCH) |
| ARCH-003.3 (201, 202, 204, 401, 403, 405, 409) | Industry standard | RFC 9110 status code definitions |
| ARCH-003.3 (422 for validation) | Industry convention | 422 is defined in RFC 9110 and is Symfony's default for `MapRequestPayload` — note: Google AIP-193 and Microsoft REST API Guidelines use 400 |
| ARCH-003.3 (404 for IDOR) | Industry convention | hiding existence of foreign resources (OWASP guidance, GitHub API practice); "one choice per project" is a TMP decision |
| ARCH-003.3 (no error with 200) | Industry convention | Zalando RESTful API Guidelines, Microsoft REST API Guidelines |
| ARCH-003.4 | Industry standard | RFC 9110 (406, 415, content negotiation) — note: RFC 9110 lets a server ignore `Accept` and send a default; requiring 406 is stricter, a TMP decision |
| ARCH-003.5 (one error shape) | Industry convention | Zalando, Microsoft and Google API guidelines all define one error model |
| ARCH-003.5 (problem+json) | Industry standard | RFC 9457 — note: optional; Google AIP-193 uses its own error model |
| ARCH-003.6 (kebab-case) | Industry convention | Zalando RESTful API Guidelines — note: Google AIP-122 uses lowerCamelCase collection IDs |
| ARCH-003.6 (no trailing slash, no extensions, IDs in path) | Industry convention | common API guideline practice; RFC 3986 treats `/a` and `/a/` as different URIs |
| ARCH-003.6 (max two path parameters) | TMP decision | Zalando suggests at most 3 sub-resource levels, Microsoft "collection/item/collection"; the limit of 2 is ours |
| ARCH-003.7 | Industry convention | Zalando, Microsoft and Google API guidelines (filtering, sorting, pagination in query parameters) |

## Rationale

1. **Predictability**: a client that knows one endpoint knows them all — same methods, same codes, same errors.

2. **Correct caching and retries**: proxies, browsers and HTTP clients rely on `GET` being safe and `PUT`/`DELETE` being idempotent. A `GET` with side effects gets triggered by prefetching and retries.

3. **Error handling without guessing**: status codes and machine-readable error codes let the frontend react (`409` → refresh, `422` → highlight the field) without parsing messages.

4. **Flat, stable URLs**: shallow, kebab-case paths are easy to read, generate (TypeScript API layers) and secure; deep nesting multiplies authorization checks on every level.

5. **Cheap enforcement**: the mechanical part (path format) is checked by PHPStan on every run; the semantic part by the AI review.

## Related Standards

- [ARCH-001: REST API Route Naming Convention](./ARCH-001-rest-api-route-naming.md) - plural nouns, no verbs, sub-resources
- [ARCH-002: No Content Format in Route Paths](./ARCH-002-no-content-format-in-route-path.md) - format via the `Accept` header
- [TEST-005: Test Level Responsibilities and Shared Test Data](../tests/TEST-005-test-level-responsibilities.md) - Application tests check this contract (401, 403, IDOR, schema)
