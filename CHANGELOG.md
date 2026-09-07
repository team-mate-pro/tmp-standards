# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Standard **INF-008: Tag-Driven Release Pipeline** (`definitions/infrastructure/INF-008-tag-driven-release-pipeline.md` + `.prompt.txt`) — wariant **alternatywny** wobec INF-003, nie uzupełnienie: projekt stosuje jeden albo drugi. Oba opisują te same cztery stage'e, to samo wykonanie w Docker-in-Docker i te same skrypty deployu, a różnią się **jedną regułą** — w INF-003 wyzwalaczem deployu jest push na gałąź chronioną (merge *jest* wydaniem, INF-003.4), w INF-008 jest nim tag wydania, a push na gałąź domyślną nie tworzy pipeline'u w ogóle. Wszystkie pozostałe różnice są konsekwencją tej jednej zmiany. 7 podreguł (INF-008.1–INF-008.7): zamknięty `workflow` kończący się `when: never` i brak reguł `$CI_COMMIT_BRANCH` na buildzie/deployu; środowisko wybierane postacią taga (`vX.Y.Z` → production, `vX.Y.Z-rcN` → stage) zamiast nazwą gałęzi; brak ścieżki `HOTFIX:` — po uczynieniu wydania aktem jawnym obejście testów nie rozwiązuje już niczego; job `tag_on_default_branch` z `git merge-base --is-ancestor` i `GIT_DEPTH: 0`, bo uprawnienia GitLaba tego nie pilnują (protected branches chronią `refs/heads/*`, protected tags `refs/tags/*` — to rozłączne przestrzenie); protected tags na wzorcu `v*.*.*` jako warunek *działania* deployu, nie higiena (zmienne Protected trafiają wyłącznie do pipeline'ów na protected ref, więc bez ochrony `SSH_TARGET` jest puste); `XP_STAGE_ENABLED` domyślnie `"false"`; oraz pinowanie `ref:` szablonów do taga wersji zamiast do gałęzi. Sekcja *Violation* pokrywa m.in. zostawioną obok reguł tagowych regułę deploy-on-master (dwie niezależne ścieżki na produkcję) i równoczesne dołączenie `common.yml` oraz `xp/common.yml`, gdzie drugi `workflow:` przegrywa i po cichu przywraca deploy z mastera. Sprawdzane przez AI prompt + weryfikacja manualna ustawień GitLaba.

## [1.8.0] - 2026-08-27

### Added
- Reguła PHPStan `NoAnonymousClassRule` (identyfikatory `class.anonymousImplementsInterface`, `class.anonymous`) egzekwująca TEST-004.1 i TEST-004.2 wraz z testem i fixture'ami; zarejestrowana w `phpstan-extension.neon`. Anonimowa klasa z klauzulą `implements` jest błędem zawsze; anonimowa klasa bez interfejsu — gdy ma konstruktor, właściwość, więcej niż jedną metodę albo metodę o ciele dłuższym niż jedna instrukcja (wyjątek TEST-004.5 wbudowany w regułę). Detekcja przez atrybut węzła `anonymousClass`, nie `Class_::isAnonymous()`, który w PHPStan zawsze zwraca `false` (phpstan#6214).
- Sekcja *Tooling* w `definitions/tests/TEST-004-no-anonymous-classes.md` zaktualizowana: standard ma twardy gate w tym bundlu, nie tylko enforcement AI-promptem.

## [1.7.0] - 2026-08-21

### Added
- Standard **UCB-007: UseCase Must Not Depend on Another UseCase** (`definitions/use-case-bundle/UCB-007-no-nested-use-case.md`) — use case jest liściem warstwy aplikacyjnej: nie wstrzykuje, nie trzyma w polu ani nie tworzy przez `new` innego use case'a. 4 podreguły (UCB-007.1–UCB-007.4): zakaz wstrzyknięcia w konstruktorze, zakaz w polu/sygnaturze metody, zakaz `new SomeUseCase()`, orkiestracja po stronie wywołującego. Uzasadnienie: jeden use case = jedna intencja biznesowa, a wywołanie drugiego zamienia klasę w orkiestrator; „reuse” przez use case jest pozorny (współdzielone są zwykle 2–3 linie, a ciągnie się za nimi cały DTO, walidacja, granica transakcji i obiekt wyniku); zagnieżdżenie daje dwie granice transakcji w jednym wywołaniu, więc błąd wewnętrznego zostawia zewnętrzny w połowie zaaplikowany; test use case'a A zaczyna się wywalać przy zmianie B; krawędzie UseCase → UseCase szybko zamykają się w cykl, który Symfony zgłasza jako circular reference przy kompilacji kontenera, daleko od przyczyny; oraz zagnieżdżenie zaszywa kolejność na sztywno, więc CLI nie odpali samej pierwszej połowy. Rozwiązania: orkiestracja w Controllerze/Command, wspólna logika wyciągnięta do serwisu, albo druga intencja jako listener na event domenowy.
- Reguła PHPStan `NoNestedUseCaseRule` (identyfikator `useCase.nestedUseCase`) egzekwująca UCB-007 wraz z testem i fixture'ami; zarejestrowana w `phpstan-extension.neon`. Klasa jest traktowana jako use case, gdy jej nazwa kończy się na `UseCase` **albo** namespace zawiera segment `UseCase`; zależność jest traktowana jako use case wyłącznie po sufiksie nazwy (`*UseCase`, `*UseCaseInterface`) — namespace `UseCase\` zawiera zwykle również interfejsy DTO i obiekty wyniku, które są dozwolonymi zależnościami.

## [1.6.0] - 2026-08-21

### Added
- Standard **CC-004: No Superglobals — Inject Configuration** (`definitions/clean-code/CC-004-no-superglobals-inject-configuration.md` + `.prompt.txt`) — kod aplikacyjny nie czyta stanu globalnego: `$_ENV`, `$_SERVER`, `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_SESSION`, `$_FILES`, `$GLOBALS`, `getenv()`, `putenv()` są zabronione poza bootstrapem frameworka (`public/index.php`, `bin/console`, `src/Kernel.php`, `tests/bootstrap.php`). 4 podreguły (CC-004.1–CC-004.4): brak superglobali, brak `getenv()`/`putenv()`, konfiguracja jako typowana zależność konstruktora (`#[Autowire('%env(int:VAR)%')]` / `bind`), dane requestu wyłącznie z obiektu `Request`. Uzasadnienie: ukryte zależności, nietestowalność, zawodność `$_ENV` przy `variables_order` bez `E`, brak typowania (env processors `int:`/`bool:`/`json:` zamiast `filter_var()` w miejscu użycia) oraz wyciek stanu między requestami w workerach.
- Reguła PHPStan `NoSuperglobalAccessRule` (identyfikatory `superglobal.directAccess`, `superglobal.envFunctionCall`) egzekwująca CC-004.1 i CC-004.2 wraz z testem i fixture'ami; zarejestrowana w `phpstan-extension.neon`.
- Standard **DP-001: Repository Pattern** (`definitions/design-patterns/DP-001-repository-pattern.md` + `.prompt.txt`) — formalizuje granicę między warstwą aplikacji (UseCase/Service/Domain) a warstwą persystencji: typy z Doctrine ORM/DBAL (`EntityManagerInterface`, `QueryBuilder`, `Connection`, `Doctrine\Common\Collection`, helpery typowane przez `QueryBuilder`) muszą zostać zamknięte w konkretnych implementacjach repozytoriów; interfejsy repozytoriów posługują się słownikiem domenowym i nie ujawniają technologii. 8 podreguł (DP-001.1–DP-001.8) z naciskiem na zakaz „pseudo-repozytoriów” w klasach `*Service` oraz na decoratory zachowujące kontrakt interfejsu. Sprawdzane przez AI prompt.
- Standard **TEST-004: No Anonymous Classes** (`definitions/tests/TEST-004-no-anonymous-classes.md` + `.prompt.txt`) — obiekt z konstruktorem, stanem albo nietrywialnym ciałem metody ma być nazwaną klasą we własnym pliku. `new class (…) implements Foo {}` to pełnoprawny obiekt bez nazwy: nie sięgnie po niego drugi test, w stack trace widnieje jako `class@anonymous`, a każdy kolejny scenariusz kopiuje go od nowa. 5 podreguł (TEST-004.1–TEST-004.5): zakaz anonimowej implementacji interfejsu projektu, zakaz konstruktora/stanu w klasie anonimowej, atrapy testowe w dedykowanym katalogu, jedna klasa na plik testu oraz wąski wyjątek na jednolinijkowe klasy pod abstrakcję frameworka. Sprawdzane przez AI prompt — sekcja *Tooling* dokumentuje, że żaden gotowy pakiet (PHPStan core, strict-rules, ergebnis, shipmonk, symplify, phpat, slevomat, PHP-CS-Fixer, PHPMD, Rector) takiej reguły nie ma, i podaje szkic własnej reguły PHPStan wraz z pułapką `isAnonymous()` (zawsze `false` — [phpstan#6214](https://github.com/phpstan/phpstan/issues/6214)). Uzupełnia TEST-003, które rozwiązuje ten sam problem wyłącznie dla DTO use case'ów.
- Nowy prefix kategorii `DP` (Design Patterns — wzorce GoF / persystencja / domena) dodany do tabeli prefixów w `CLAUDE.md` i `readme.md`.

## [1.5.0] - 2026-05-04

### Added
- Konwersja paczki na Symfony bundle (`TmpStandardsBundle`) — DI, autoload, integracja przez `bundles.php`/`config/bundles.php` Symfony 6.4/7.x; gotowe pod plug-in do dowolnej apki Symfony bez ręcznego rejestrowania komend
- Komendy konsolowe `tmp:standard` i `tmp:standard:suite` — uruchamiają pojedynczy standard lub kompletny zestaw (suite) zdefiniowanych standardów z poziomu projektu konsumenta
- Integracja z `team-mate-pro/tests-bundle` (`^1.22`) i komendą `tmp:tests` jako wrapperem na PHPUnit z progiem coverage (`--coverage 100`) — `composer tests` / `composer tests:unit` egzekwują 100% pokrycia
- Konfiguracja PHPCS (`phpcs.xml`) i skrypty `composer phpcs` / `composer phpcs:fix`; integracja z PHPStan przez `phpstan-extension.neon`
- Auto-render dokumentacji MD→PDF w GitLab CI (`render-md-pdf.yml` z `sh/tmp-infra`) — przy push na `main` każdy zmieniony `.md` jest renderowany do PDF szablonem `sh` (cover + TOC z front matter) i automatycznie commitowany z powrotem do brancha; wymaga zmiennej CI `GIT_PUSH_TOKEN` (Project Access Token, `write_repository`, masked); `CLAUDE.md` i `**/.claude/**` są wyłączone z renderowania
- Migracja remote z GitHub (`team-mate-pro/tmp-standards`) na GitLab (`sh/tmp-standards`) — repozytorium pierwotne to teraz GitLab; GitHub pozostaje jako mirror publikujący przez `publish_public.yml`
- Fixtures pokrywające pełną logikę reguły `PsrLoggerExceptionContextKeyRule` — dynamiczne nazwy metod, wywołania na nie-loggerach, kontekst spread/named, klucz dynamiczny — gwarantujące 100% line/method coverage

### Changed
- Wymóg `composer update --optimize-autoloader` w obrazie Dev/CI Dockerfile (zamiast `install`) z włączoną rozszerzeniem `pcov` i `memory_limit=512M` — niezbędne do pomiaru coverage w pipeline `tests:unit`
- Makefile: dodane fallbackowe targety `phpcs` / `phpstan` / `tests_unit` używane gdy paczka `team-mate-pro/make` nie jest jeszcze zainstalowana — `make check` działa po świeżym checkoucie bez dodatkowej konfiguracji

### Fixed
- PHPStan reguły TMP nie były self-stosowane do kodu samej paczki; poprawiono ścieżkę include w `phpstan-extension.neon` i `phpstan-test.neon` tak, aby reguły lintowały też własny `src/`
- Testy `ControllerActionMethodSuffixRuleTest`, `UseCaseMustHaveInvokeMethodRuleTest`, `UseCaseParameterMustBeInterfaceRuleTest` miały zdublowane oczekiwane linie `💡 See:` (raz w treści wiadomości, raz jako trzeci argument tipu) — ujednolicono format do jednej formy zgodnej z `RuleTestCase`

## [1.4.0] - 2026-04-23

### Added
- Standard INF-007: wymagany, spójny format dokumentu „odpowiedzi / status / change request” dla klienta — YAML frontmatter z cover/toc, stabilna numeracja `[N.0]` / `[N.K]`, blockquote `> **Odpowiedź developera:**`, zamknięta taksonomia statusów (V1 – naprawa / V1 – zmiana wizualna / V1 – zmiana funkcjonalności / poza-spec / Doprecyzowanie / Informacja) rozdzielająca naprawy, zmiany i nowe funkcjonalności, tabela podsumowująca klikalnymi ID, oznaczenie ✅ tylko przy powiązanym wpisie w `CHANGELOG.md` (INF-005) i opisie w `docs/changelog/{date}-{version}-{slug}.md`; dokument biznesowy — bez żargonu technicznego
- Standard INF-006: wymagana struktura zadań Jira (User Story / Task / Bug / Spike) — Kontekst, opening line per typ, Acceptance Criteria, DoR, DoD; zadania opisują obserwowalne zachowanie, implementacja zostaje po stronie programisty; gotowe szablony MD do wklejania do Jiry
- INF-005.11: rozszerzone opisy w `docs/changelog/` muszą być biznesowe i deploymentowe (Problem → Rozwiązanie → Wdrożenie); zakaz ścieżek plików, nazw klas, liczników testów i walk-throughów implementacji — te treści trafiają do opisu MR lub ADR pod `docs/architecture/`
- INF-005.12: „Released” = na produkcji. Wdrożenia na stage/test/dev/QA/preview nie promują wpisów z `[Unreleased]`; data w `## [X.Y.Z] - YYYY-MM-DD` to data wdrożenia na prod
- INF-005.13: każda sekcja `## [X.Y.Z]` musi mieć powiązany tag `vX.Y.Z` w git na commicie bumpującym wersję; tagu `vX.Y.Z` nie wolno utworzyć dopóki wpisy są w `[Unreleased]`
- Sekcja „Release Definition” i „Release Workflow” w INF-005 — krok po kroku jak promować `[Unreleased]` do wersji wraz z tagiem git przy wdrożeniu na produkcję

### Changed
- INF-005.8: nowy schemat nazewnictwa `docs/changelog/{YYYY-MM-DD}-{wersja}-{slug}.md` (np. `2025-03-15-1.2.0-sms-notifications.md`; dla `[Unreleased]` wersja = literal `unreleased`) — ułatwia chronologiczne i wersjonowe grupowanie; zaktualizowano definicję i prompt AI
- INF-005: rozszerzone opisy zmian przeniesione do `docs/changelog/{YYYY-MM-DD}-{wersja}-{slug}.md` — główny `CHANGELOG.md` linkuje do nich tylko gdy zmiana jest złożona/krytyczna

## [1.3.0] - 2026-04-20

### Added
- Standard CC-003: logowanie wyjątków przez PSR-3 z kluczem `exception` w kontekście (Sentry/Monolog wyciąga stack trace automatycznie); doprecyzowuje relację do CC-002 Fail Fast — catch-log-swallow dozwolony wyłącznie na jawnych granicach (handlery kolejek, crony, listenery kernela, best-effort side effects)
- Reguła PHPStan `logger.exceptionContextKey` (`PsrLoggerExceptionContextKeyRule`) egzekwująca CC-003.1 — `\Throwable` w kontekście loggera PSR-3 musi być pod kluczem `'exception'`; inne klucze (`error`, `throwable`, `e`, `ex`, numeryczne) są flagowane
- Zależność `psr/log` (`^3.0`) w `require-dev` — potrzebna do fixturów i testów reguły

## [1.2.0] - 2026-04-17

### Added
- Standard INF-005: wymóg prowadzenia changelogu zgodnego z Keep a Changelog
- Standard CC-002: wzorzec Fail Fast z guard clauses i walidacją na granicy
- Identyfikatory sub-reguł (PREFIX-NNN.N) we wszystkich definicjach z wieloma regułami
- Instrukcje tworzenia definicji i prowadzenia changelogu w readme.md i CLAUDE.md

## [1.1.0] - 2025-03-01

### Added
- Standard INF-003: pipeline CI/CD z Docker na GitLab
- Standard INF-004: polityka merge requestów w GitLab
- Standard TEST-003: DTO w testach use case
- Makefile, konfiguracja Docker i narzędzia deweloperskie

### Fixed
- Poprawiono konfigurację Docker i PHPStan dla testów

## [1.0.3] - 2025-01-20

### Added
- Standard UCB-006: brak logiki bezpieczeństwa w kontrolerach w scope use case

## [1.0.2] - 2025-01-15

### Added
- Standard TEST-001: struktura katalogów testowych
- Standard TEST-002: testy behawioralne z wzorcem Given-When-Then
- Standard UCB-005: metody akcji kontrolera muszą mieć sufiks "Action"
- Standard FE-001, FE-002, FE-003: standardy komponentów frontendowych
- Standardy SOLID-001 do SOLID-005: zasady SOLID
- Standard ARCH-001: nazewnictwo tras REST API
- Standard ARCH-002: standardy architektury REST API

### Changed
- Dodano linki do dokumentacji w błędach reguł PHPStan

## [1.0.1] - 2025-01-10

### Added
- Standard CC-001: brak persystencji w wzorcach kreacyjnych
- Standard UCB-003: brak autoryzacji w warstwie use case
- Standard UCB-004: kontroler musi używać metody $this->response()

## [1.0.0] - 2025-01-01

### Added
- Pierwsza wersja pakietu z regułami PHPStan
- Standard UCB-001: parametry use case muszą być interfejsami
- Standard UCB-002: use case musi mieć metodę __invoke()
- Standard INF-001: Makefile do lokalnego developmentu

[Unreleased]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.5.0...HEAD
[1.5.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/team-mate-pro/tmp-standards/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/team-mate-pro/tmp-standards/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/team-mate-pro/tmp-standards/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/team-mate-pro/tmp-standards/compare/v1.0.3...v1.1.0
[1.0.3]: https://github.com/team-mate-pro/tmp-standards/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/team-mate-pro/tmp-standards/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/team-mate-pro/tmp-standards/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/team-mate-pro/tmp-standards/releases/tag/v1.0.0

<!-- bump: 2026-05-04T20:56:07Z -->
