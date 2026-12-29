# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.13.0] - 2026-12-16

### Added
- Pochodzenie reguł we wszystkich standardach (sekcja `Source`)
  - standard branżowy, konwencja branżowa albo decyzja TMP
  - źródło przy każdej regule, rozbieżności między źródłami opisane
  - wymagane dla nowych definicji (`CLAUDE.md`, readme)
  - review podaje pochodzenie przy każdej uwadze

### Changed
- INF-003 zgodny z szablonami `sh/tmp-infra`
  - include szablonów przypięty do taga, etapy z `common.yml`
  - testy na MR automatycznie, nie ręcznie
  - commity HOTFIX i RELEASE pomijają checki, ale pipeline powstaje
  - commity DEV i DOCS bez pipeline'u przy `TRIVIAL_COMMIT_SKIP`
  - adres serwera i klucz SSH w osobnych zmiennych per środowisko
- INF-008 opisuje wydania z `templates/release/release.yml`
  - push na master tylko testuje, produkcja z taga `vX.Y.Z`
  - blue/green bez przestoju, ręczny rollback
  - wydanie nie powtarza testów, wymaga zielonego pipeline'u mastera
  - ochrona gałęzi jak w INF-004
- Standard `docker system prune -f` ma teraz numer INF-010 (dotąd zdublowany INF-003)
- Zestawy `tmp:standard:suite` z nowszymi standardami
- Readme: wszystkie standardy w tabeli

### Fixed
- INF-002: `composer dump-env` pochodzi z Symfony Flex, alternatywa: komenda dotenv:dump
- CC-002: autorem „Fail Fast” jest Jim Shore

## [1.12.0] - 2026-12-16

### Added
- Standard TEST-005: odpowiedzialność poziomów testów
  - logika w Unit, przepływy ze zdarzeniami w Integration przez use case
  - Application tylko kontrakt HTTP: 401, 403, IDOR, schema, kody odmów
  - wspólne dane z nazwanych fixtures, z rollbackiem po teście
  - deterministyczne dane i asercje, które mogą paść
- Standard ARCH-003: semantyka HTTP w REST API
  - metody, kody odpowiedzi, 406/415, jeden format błędów
  - ścieżki w kebab-case, bez końcowego `/`, rozszerzeń i z maks. 2 parametrami
  - filtrowanie, sortowanie i stronicowanie w query
- Reguła PHPStan `RestApiRoutePathRule` dla tras `#[Route]`
  - egzekwuje ARCH-003.6 i ARCH-002.1
  - prefiks API konfigurowalny, domyślnie `/api`
- ARCH-001 i ARCH-002 w tabeli standardów w readme

## [1.11.0] - 2026-12-16

### Added
- Standard INF-009: zwięzłe wpisy w dokumentacji
  - na start `CHANGELOG.md`
  - jedna funkcja lub epik = jeden punkt z krótką etykietą
  - szczegóły jako hasła w podpunktach, maks. 5
  - dłuższe opisy w `docs/changelog-details/{slug}.md`

### Changed
- INF-005.8: nowe miejsce rozszerzonych opisów
  - `docs/changelog-details/{slug}.md` zamiast `docs/changelog/`
  - bez daty i wersji w nazwie pliku
  - bez zmiany nazwy pliku przy wydaniu

## [1.10.0] - 2026-10-09

### Changed
- Pakiet instaluje się także w projektach na Symfony 8 (`symfony/*` dopuszcza `^8.0`)

## [1.9.0] - 2026-10-09

### Added
- Standard UCB-008: use case zawsze zwraca `Result` z `team-mate-pro/contracts`, nigdy własny kształt, `void` ani `null`
- Reguła PHPStan `useCase.mustReturnResult` egzekwująca UCB-008
- Standard INF-008: pipeline wydań wyzwalany tagiem — alternatywa dla INF-003, w której deploy uruchamia tag wydania, a nie push na gałąź

### Fixed
- Błąd PHPStan w kodzie reguły `logger.exceptionContextKey` przy nowszym `nikic/php-parser`

## [1.8.0] - 2026-08-27

### Added
- Reguła PHPStan `class.anonymous` / `class.anonymousImplementsInterface` egzekwująca TEST-004

## [1.7.0] - 2026-08-21

### Added
- Standard UCB-007: use case nie może zależeć od innego use case'a — orkiestracja należy do wywołującego, wspólna logika do serwisu
- Reguła PHPStan `useCase.nestedUseCase` egzekwująca UCB-007

## [1.6.0] - 2026-08-21

### Added
- Standard CC-004: zakaz superglobali i `getenv()` — konfiguracja wstrzykiwana przez konstruktor
- Reguła PHPStan `superglobal.directAccess` / `superglobal.envFunctionCall` egzekwująca CC-004
- Standard DP-001: wzorzec Repository — typy Doctrine nie wychodzą poza implementacje repozytoriów
- Standard TEST-004: zakaz klas anonimowych z konstruktorem, stanem lub implementujących interfejs
- Nowy prefix kategorii `DP` (Design Patterns)

## [1.5.0] - 2026-05-04

### Added
- Paczka jest teraz bundlem Symfony (`TmpStandardsBundle`)
- Komendy `tmp:standard` i `tmp:standard:suite` uruchamiające pojedynczy standard lub cały zestaw
- Testy przez `tmp:tests` z wymaganym pokryciem 100%
- Konfiguracja PHPCS i skrypty `composer phpcs` / `composer phpcs:fix`
- Automatyczne renderowanie dokumentacji MD do PDF w GitLab CI
- Repozytorium przeniesione na GitLab; GitHub pozostaje mirrorem

### Changed
- Obraz Dev/CI z rozszerzeniem `pcov` do pomiaru pokrycia
- `make check` działa po świeżym checkoucie, bez zainstalowanej paczki `team-mate-pro/make`

### Fixed
- Reguły PHPStan nie były stosowane do kodu samej paczki
- Zdublowane linie `See:` w oczekiwaniach testów reguł

## [1.4.0] - 2026-04-23

### Added
- Standard INF-007: format dokumentu odpowiedzi / statusu / change requestu dla klienta
- Standard INF-006: struktura zadań Jira (User Story / Task / Bug / Spike)
- INF-005.11: rozszerzone opisy zmian mają być biznesowe i wdrożeniowe, bez szczegółów implementacji
- INF-005.12: „Released" oznacza wdrożenie na produkcję
- INF-005.13: każda wersja w changelogu ma tag `vX.Y.Z` w git

### Changed
- INF-005.8: rozszerzone opisy zmian w `docs/changelog/{YYYY-MM-DD}-{wersja}-{slug}.md`, linkowane z changelogu tylko dla zmian złożonych

## [1.3.0] - 2026-04-20

### Added
- Standard CC-003: wyjątki logowane przez PSR-3 pod kluczem `exception`
- Reguła PHPStan `logger.exceptionContextKey` egzekwująca CC-003.1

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

[Unreleased]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.13.0...HEAD
[1.13.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.12.0...v1.13.0
[1.12.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.11.0...v1.12.0
[1.11.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.10.0...v1.11.0
[1.10.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.9.0...v1.10.0
[1.9.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.8.0...v1.9.0
[1.8.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.7.0...v1.8.0
[1.7.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.6.0...v1.7.0
[1.6.0]: https://gitlab.team-mate.pl/sh/tmp-standards/-/compare/v1.5.0...v1.6.0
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
