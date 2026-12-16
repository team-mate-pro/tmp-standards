---
title: "TEST-005: Test Level Responsibilities and Shared Test Data"
subtitle: "Testing standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-12-16
template: sh
cover: true
toc: true
toc-depth: 3
---

# TEST-005: Test Level Responsibilities and Shared Test Data

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/tests/TEST-005-test-level-responsibilities.md

## Check Method

| Method | Command |
|--------|---------|
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/tests/TEST-005-test-level-responsibilities.prompt.txt)" --cwd .` |

## Definition

Each test level has one job. Logic is tested where it is cheapest and most stable, and every level above it checks only what the lower levels cannot see.

| Level | Directory (TEST-001) | Checks | Does not check |
|-------|----------------------|--------|----------------|
| **Unit** | `tests/Unit/` | all business logic: entities, value objects, policies, calculations, DTO validation, mapping to views, choice of `ResultType` in a use case | container, database, HTTP |
| **Integration** | `tests/Integration/` | a use case as a whole when the flow crosses several services, the database (queries, access filters), transactions, events, message bus or authorization backend | HTTP requests; logic branches already covered in Unit |
| **Application** | `tests/Application/` | the HTTP contract: authentication (401), authorization (403/404), IDOR, response schema, status and `errorCode` of refusals, request → DTO mapping, query budget (N+1) | logic variants, validation variants, calculations |

Everything above Unit needs setup and is slower by orders of magnitude. In a measured Symfony project (~15 000 tests) Unit tests averaged 7 ms, Integration 245 ms and Application 931 ms. Application tests were 29% of the tests and 85% of the suite time. Every logic variant pushed up to HTTP costs time and makes the suite more sensitive to changes.

## Rules

### TEST-005.1: Business Logic Is Tested in Unit Tests

Entities, value objects, policies, calculations and validation rules are tested in `tests/Unit/` without the container, database or HTTP. Use real test doubles (in-memory repositories, `Collecting*` / `Fake*` stubs, a mock clock, Object Mothers) instead of call expectations on mocks.

### TEST-005.2: Flows Across Services Are Tested at the Use Case Level

When a flow cannot be checked in isolation (several services, repository queries, transactions, domain events and their subscribers, lifecycle reactions, the message bus), the test is an Integration test that **invokes the use case with a DTO** (TEST-003). It does not call the endpoint.

Logic that lives in queries (filters, access conditions in DQL/SQL) cannot be unit-tested. It belongs in Integration tests against a real database.

### TEST-005.3: Application Tests Check the HTTP Contract Only

A typical Application test class contains:

- **one happy path per endpoint** with a response schema assertion (proves routing, deserialization, wiring and serialization work together),
- **authentication**: 401 without a token,
- **authorization matrix**: an allowed role gets 2xx, a role without permission gets 403,
- **IDOR**: a resource of another tenant (club, team, person) requested by its ID only gets 403/404,
- **refusals**: status code and machine-readable `errorCode` / violation `key`,
- **request mapping**: **one** invalid payload case (e.g. 422 + violation key), not every variant,
- optionally a **query budget** guard against N+1.

Validation variants, calculations, limits and state transitions do not belong here (TEST-005.1, TEST-005.2).

### TEST-005.4: No Duplication Across Levels

A case covered at a lower level is not repeated higher up. When a variant moves from Application to Unit, one representative HTTP case stays (e.g. one 422 with its `key`). The rest of the variants run only in Unit.

### TEST-005.5: Permission Matrix — One Setup, Many Requests

An authorization or IDOR matrix prepares its world **once** (class-level setup, shared fixtures) and sends many requests against it. A data provider must not create a new tenant, user or resource per case.

### TEST-005.6: Shared Data Comes from Fixtures

Data used by more than one test (tenants, users per role, teams, reference data) lives in fixtures and is reused. Before creating a tenant, user or resource in a test, check whether a matching one already exists in fixtures.

A test creates its own data **only** when:
- it tests the creation itself,
- it needs state that cannot be shared (e.g. a counter at its limit),
- shared state would distort the result.

The reason stays in a comment next to the test.

This rule requires **per-test isolation** (e.g. a transaction rolled back after each test, such as `dama/doctrine-test-bundle`, plus reverting external state such as authorization tuples). Without it shared fixtures become interacting tests: one test's writes change the next test's result.

### TEST-005.7: Fixture Data Is Named, Test-Only Fixtures Are Separated

- Tests reference fixture data through **named constants or fixture references** (`OrganizationFixture::ORGANIZATION_LEGIA`), never through magic IDs, list positions or "the first row". The reader must see which object the test uses and why.
- Fixtures needed only by tests live in a separate fixture group loaded in the test warmup, not in the development seed.
- A change to a shared fixture that breaks unrelated tests is a sign the tests depend on incidental data. Fix the tests to use a dedicated, named fixture instead of patching the shared one.

### TEST-005.8: Test Data Is Deterministic

- No random values in fields the test asserts on or in values that drive logic (identifiers, e-mail addresses, dates, amounts). Use explicit values, a sequence, or Faker with a fixed seed.
- No real `sleep()` and no dependency on the current time: use a controllable clock.
- A test that passes or fails depending on random data or timing is a bug in the test, not "flaky infrastructure".

### TEST-005.9: Assertions Must Be Able to Fail

An assertion that accepts every plausible outcome tests nothing. Flag assertions such as "status is 200 or 403", `assertTrue(true)`, or catch-all `assertContains($status, [...])` over all reachable codes. Each case asserts one expected result.

## Correct Usage

### Unit: logic variants

```php
#[Group(TestGroup::FINANCES)]
final class TaxIdentificationNumberTest extends TestCase
{
    #[DataProvider('invalidNumbers')]
    public function testRejectsInvalidNumber(string $number): void
    {
        // When / Then
        $this->expectException(InvalidTaxIdentificationNumber::class);
        TaxIdentificationNumber::fromString($number);
    }

    public static function invalidNumbers(): iterable
    {
        yield 'wrong checksum' => ['5260250275'];
        yield 'too short' => ['526025027'];
        yield 'letters' => ['52602502AB'];
    }
}
```

### Application: contract, one 422, authorization matrix on shared fixtures

```php
#[Group(TestGroup::FINANCES)]
#[Group(TestGroup::AUTHORIZATION)]
final class PayeeDetailsApiTest extends ApplicationTest
{
    public function testOwnerUpdatesPayeeDetails(): void
    {
        $client = $this->clientAs(UserFixture::LEGIA_OWNER);

        $client->request('PUT', '/api/clubs/'.OrganizationFixture::ORGANIZATION_LEGIA.'/payee', [
            'json' => ['taxId' => '5260250274', 'name' => 'Legia Warszawa'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertMatchesJsonSchemaFile('payee-details.json');
    }

    public function testInvalidTaxIdIsRejected(): void
    {
        // one representative case, the variants live in TaxIdentificationNumberTest (Unit)
        $client = $this->clientAs(UserFixture::LEGIA_OWNER);

        $client->request('PUT', '/api/clubs/'.OrganizationFixture::ORGANIZATION_LEGIA.'/payee', [
            'json' => ['taxId' => '5260250275', 'name' => 'Legia Warszawa'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationKey('taxId', 'payee.tax_id.invalid');
    }

    #[DataProvider('accessMatrix')]
    public function testAccess(string $user, string $club, int $expectedStatus): void
    {
        // users and clubs come from fixtures, nothing is created per case
        $this->clientAs($user)->request('GET', '/api/clubs/'.$club.'/payee');

        self::assertResponseStatusCodeSame($expectedStatus);
    }

    public static function accessMatrix(): iterable
    {
        yield 'owner' => [UserFixture::LEGIA_OWNER, OrganizationFixture::ORGANIZATION_LEGIA, 200];
        yield 'trainer without finance permission' => [UserFixture::LEGIA_TRAINER, OrganizationFixture::ORGANIZATION_LEGIA, 403];
        yield 'IDOR: owner of another club' => [UserFixture::AMATEUR_OWNER, OrganizationFixture::ORGANIZATION_LEGIA, 404];
    }
}
```

### Integration: lifecycle with events, through the use case

```php
#[Group(TestGroup::TEAM_MANAGEMENT)]
final class RemovePlayerFromTeamTest extends IntegrationTest
{
    public function testRemovingPlayerCancelsUpcomingTrainingParticipation(): void
    {
        // Given
        $useCase = self::getContainer()->get(RemovePlayerFromTeamUseCase::class);

        // When
        $result = $useCase(new RemovePlayerFromTeamDto(
            teamId: TeamFixture::LEGIA_U12,
            playerId: PlayerFixture::LEGIA_U12_STRIKER,
        ));

        // Then
        self::assertTrue($result->isSuccess());
        self::assertSame([], $this->participationRepository->upcomingFor(PlayerFixture::LEGIA_U12_STRIKER));
    }
}
```

## Violation

### TEST-005.1 / TEST-005.4: validation variants through HTTP, a new club per case

```php
#[DataProvider('invalidTaxIds')]
public function testInvalidTaxId(string $taxId): void
{
    $club = $this->createOrganization();               // ❌ TEST-005.6: new club per case
    $client = $this->createAuthenticatedClient($club->owner());

    $client->request('PUT', '/api/clubs/'.$club->id().'/payee', ['json' => ['taxId' => $taxId]]);

    self::assertResponseStatusCodeSame(422);           // ❌ TEST-005.1: 14 variants of a value object rule over HTTP
}
```

### TEST-005.2: lifecycle flow tested through the controller

```php
public function testRemovingPlayerCancelsParticipation(): void
{
    $client->request('DELETE', '/api/teams/'.$teamId.'/players/'.$playerId);  // ❌ use case + events tested via HTTP
    $client->request('GET', '/api/trainings/'.$trainingId.'/participants');
    self::assertCount(0, $this->json($client)['items']);
}
```

### TEST-005.5: authorization matrix rebuilding the world per case

```php
#[DataProvider('ownerRoutes')]   // 16 cases
public function testForbiddenForTrainer(string $method, string $route): void
{
    $club = $this->createOrganization();               // ❌ new club per case
    $this->settleMonth($club);                         // ❌ full settlement month per case
    // ...
}
```

### TEST-005.7: Mystery Guest

```php
$club = $this->repository->findAll()[0];               // ❌ which club? why this one?
$client->request('GET', '/api/clubs/17/players');      // ❌ magic ID from the seed
```

### TEST-005.8: random data driving logic

```php
$email = bin2hex(random_bytes(8)).'@example.com';      // ❌ random value hit a special-cased substring in ~0.7% of runs
sleep(2);                                              // ❌ real sleep, use a controllable clock
```

### TEST-005.9: assertion that cannot fail

```php
self::assertContains($client->getResponse()->getStatusCode(), [200, 403]);  // ❌ passes whether access is filtered or forbidden
```

## Rules Summary

- **TEST-005.1:** Business logic (entities, value objects, policies, calculations, validation) is tested in Unit tests
- **TEST-005.2:** Flows across services, queries, transactions and events are tested in Integration tests through the use case, not the endpoint
- **TEST-005.3:** Application tests check the HTTP contract only: happy path with schema, 401, 403, IDOR, refusal codes, one request-mapping case, query budget
- **TEST-005.4:** A case covered at a lower level is not repeated higher up; one representative HTTP case stays
- **TEST-005.5:** Authorization/IDOR matrices: one setup, many requests
- **TEST-005.6:** Shared data comes from fixtures, with per-test rollback; a test creates its own data only with a justifying comment
- **TEST-005.7:** Fixture data referenced by named constants; test-only fixtures in a separate group
- **TEST-005.8:** Deterministic data: no random values in asserted or logic-driving fields, no real sleep or current time
- **TEST-005.9:** Every assertion must be able to fail; no "200 or 403"

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| TEST-005.1 | Industry convention | test pyramid (Mike Cohn; Ham Vocke, "The Practical Test Pyramid", martinfowler.com); V. Khorikov, *Unit Testing Principles, Practices, and Patterns* — note: the "Testing Trophy" (Kent C. Dodds) and Spotify's "testing honeycomb" favour more integration tests |
| TEST-005.2 | Industry convention | hexagonal architecture (Alistair Cockburn), use case as the test boundary (Khorikov) |
| TEST-005.3 | TMP decision | follows from TEST-005.1 and .4; the list of what an HTTP test checks is ours |
| TEST-005.4 | Industry convention | avoid test duplication across levels (Vocke, "The Practical Test Pyramid"; Khorikov) |
| TEST-005.5 | TMP decision | measured cost of rebuilding the world per provider case |
| TEST-005.6 | TMP decision | shared fixtures with per-test rollback — note: G. Meszaros (*xUnit Test Patterns*) and Khorikov recommend a Fresh Fixture by default; we accept a Shared Fixture because rollback removes interacting tests |
| TEST-005.7 (named fixture data) | Industry convention | Meszaros, *xUnit Test Patterns* (Mystery Guest smell) |
| TEST-005.7 (separate test-only fixture group) | TMP decision | keeps the development seed fast |
| TEST-005.8 | Industry convention | Meszaros (Erratic Test, Nondeterministic Test); Martin Fowler, "Eradicating Non-Determinism in Tests" |
| TEST-005.9 | Industry convention | a test must be able to fail (the premise of mutation testing) |

## Rationale

1. **Speed**: a Unit test runs in milliseconds, an HTTP test in about a second. Moving variants down makes the suite fast enough to run before every push.

2. **Stability**: fewer layers mean fewer reasons to fail. A logic test should not break because a route, a serializer or a fixture changed.

3. **Clear failures**: a red Unit test points at a class and a rule. A red HTTP test points at "something in the stack".

4. **Security where it lives**: authentication, authorization and IDOR are properties of the HTTP boundary, so that is where they are tested, every endpoint, every time.

5. **Less setup**: shared, named fixtures with per-test rollback remove most of the arrange code that makes tests above Unit expensive to write and maintain.

6. **Trust**: deterministic data and assertions that can fail mean that a green suite actually says something.

## Related Standards

- [TEST-001: Unified PHPUnit Test Structure](./TEST-001-unified-phpunit-structure.md) - test suites and directories
- [TEST-002: Behavior-Focused Tests with Given-When-Then](./TEST-002-behavior-focused-given-when-then.md) - test what, not how
- [TEST-003: Use Case DTO Classes for Testing](./TEST-003-use-case-dto-for-tests.md) - calling use cases from Integration tests
- [TEST-004: No Anonymous Classes](./TEST-004-no-anonymous-classes.md) - named test doubles
