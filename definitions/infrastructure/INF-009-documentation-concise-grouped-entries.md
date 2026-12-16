# INF-009: Documentation — Concise, Grouped Entries

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/infrastructure/INF-009-documentation-concise-grouped-entries.md

## Check Method

| Method | Command |
|--------|---------|
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/infrastructure/INF-009-documentation-concise-grouped-entries.prompt.txt)" --cwd .` |

## Definition

Project documentation is read by skimming. Every entry should be short, to the point, and grouped by the thing it describes. The reader should get the gist from the headline and drill down only when they need to.

**Scope:** for now the standard covers `CHANGELOG.md`. Other documentation files may get their own sub-rules later.

INF-009 does not replace [INF-005](./INF-005-changelog-keepachangelog.md). INF-005 defines the file format (header, `[Unreleased]`, category order, versions, tags) following [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/). INF-009 defines what a single entry looks like: its length, grouping and level of detail.

## Rules

### INF-009.1: One Feature or Epic = One Top-Level Bullet

All changes that belong to one feature, epic or larger task go under **one** top-level bullet. The individual points become nested sub-bullets (`ul > li > ul > li`). Splitting one feature into several sibling top-level bullets is a violation.

If a feature has entries in more than one category (e.g. `Added` and `Fixed`), each category gets its own top-level bullet with the same feature label.

### INF-009.2: Top-Level Bullet Is a Short Label

The top-level bullet names the feature in a few words (a noun phrase, one line, ideally under ~60 characters). It is a headline, not a sentence explaining how the feature works.

Optional at the end of the line: a Jira link and a link to the extended description (see INF-009.5).

### INF-009.3: Sub-Bullets Are Keywords, Not Sentences

Sub-bullets are short phrases, one fact each, one line each (under ~80 characters). Leave out:

- examples and asides ("np. Google Authenticator", "e.g. after losing a phone")
- justifications and comparisons ("tak jak po błędnym haśle", "na wypadek braku telefonu")
- trailing periods and connecting words that only make the line longer

Numbers, limits and names visible in the UI stay. They are the facts the reader is looking for.

### INF-009.4: No Essays — Five Sub-Bullets Maximum

A single entry has at most **5 sub-bullets** and at most one nesting level. Multi-sentence paragraphs, line-wrapped descriptions and lists of edge cases don't belong in `CHANGELOG.md`. When a feature needs more, the extra detail goes to the extended description (INF-009.5).

### INF-009.5: Details Go to `docs/changelog-details/{slug}.md`

When the reader needs more than the label and the keywords (flows, edge cases, deployment notes), the details go to `docs/changelog-details/{slug}.md`:

- `{slug}` — kebab-case name of the feature/epic (e.g. `two-factor-login`)
- one file per feature/epic, no date or version in the filename
- linked from the top-level bullet: `[szczegóły](docs/changelog-details/{slug}.md)`
- content follows INF-005.11 (Problem → Rozwiązanie → Wdrożenie, no implementation details)

## Correct Usage

```markdown
## [Unreleased]

### Added
- Logowanie dwuskładnikowe (2FA) [CZZ-42](https://jira.team-mate.pl/browse/CZZ-42) — [szczegóły](docs/changelog-details/two-factor-login.md)
  - kod 6-cyfrowy z aplikacji po haśle
  - konfiguracja przez kod QR przy pierwszym logowaniu
  - 10 jednorazowych kodów zapasowych
  - reset 2FA przez super admina
  - blokada 15 min po 3 błędnych kodach
- Eksport zamówień do CSV

## [0.2.0] - 2026-12-09

### Added
- Reset zapomnianego hasła
  - link „Nie pamiętasz hasła?” na ekranie logowania
  - jednorazowy link mailem, ważny 1 h
  - blokada 15 min po 3 żądaniach z jednego adresu

### Fixed
- Logowanie
  - komunikat o blokadzie konta po 3 błędnych hasłach
```

A small, self-explanatory change stays a single bullet with no sub-bullets (`Eksport zamówień do CSV`).

## Violation

### One feature split into several top-level bullets, written as sentences

```markdown
### Added

- Logowanie do panelu wymaga po haśle 6-cyfrowego kodu z aplikacji uwierzytelniającej (np. Google Authenticator).
- Przy pierwszym logowaniu panel prowadzi przez skanowanie kodu QR i pokazuje 10 jednorazowych kodów zapasowych na wypadek braku telefonu.
- Super admin może zresetować logowanie dwuskładnikowe innemu użytkownikowi, np. po zgubieniu telefonu.
- Po 3 błędnych kodach w ciągu 15 minut logowanie na konto jest zablokowane na 15 minut, tak jak po błędnym haśle.
```

**Problems:**
- INF-009.1 — four sibling bullets for one feature (2FA); the reader doesn't see that they belong together
- INF-009.2 — no label, every line opens with a sentence about how it works
- INF-009.3 — examples ("np. Google Authenticator", "np. po zgubieniu telefonu"), justifications ("na wypadek braku telefonu") and comparisons ("tak jak po błędnym haśle")

**Correct:** see Correct Usage above.

### Essay in a single entry

```markdown
### Changed
- Przebudowaliśmy proces wdrożeń: nowa wersja panelu startuje obok starej, ruch jest przełączany
  dopiero po pozytywnym health-checku, a jeśli w ciągu 5 minut wzrośnie liczba błędów, system sam
  wraca do poprzedniej wersji. Dzięki temu użytkownicy nie widzą przerwy w działaniu panelu.  ❌
```

**Correct:**
```markdown
### Changed
- Wdrożenia bez przerwy w działaniu panelu — [szczegóły](docs/changelog-details/zero-downtime-deploy.md)
  - automatyczny powrót do poprzedniej wersji przy błędach
```

### Too many sub-bullets

```markdown
### Added
- Moduł rozliczeń
  - faktury
  - korekty
  - noty
  - eksport do JPK
  - integracja z bankiem
  - przypomnienia o płatnościach
  - raport miesięczny  ❌ 7 sub-bullets
```

**Correct:** keep up to 5 key points and move the rest to `docs/changelog-details/billing.md`.

### Details in the wrong place

```markdown
- Logowanie dwuskładnikowe — [szczegóły](docs/2fa.md)  ❌ Not under docs/changelog-details/
- Logowanie dwuskładnikowe — [szczegóły](docs/changelog-details/2026-12-16-0.3.0-2fa.md)  ❌ Date and version in the filename
```

## Rules Summary

- **INF-009.1:** One feature/epic = one top-level bullet per category; related points as nested sub-bullets
- **INF-009.2:** Top-level bullet is a short label (noun phrase, one line), not an explanatory sentence
- **INF-009.3:** Sub-bullets are keywords: one fact, one line, no examples, justifications or comparisons
- **INF-009.4:** At most 5 sub-bullets and one nesting level per entry; no multi-sentence paragraphs
- **INF-009.5:** Extra detail goes to `docs/changelog-details/{slug}.md` (kebab-case, no date/version), linked from the top-level bullet

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| INF-009.1 | TMP decision | grouping per feature/epic is ours; Keep a Changelog 1.1.0 groups only by type of change |
| INF-009.2 | Industry convention | Keep a Changelog 1.1.0 ("changelogs are for humans", curated, not a commit dump); the short-label form is a TMP decision |
| INF-009.3 | TMP decision | keyword-style sub-bullets |
| INF-009.4 | TMP decision | the limit of 5 sub-bullets and the ~60/80 character guidance are ours |
| INF-009.5 | TMP decision | `docs/changelog-details/{slug}.md` location and naming |

## Rationale

1. **Skimmability**: The changelog is read top-down in a few seconds. Labels and keywords make that possible; sentences don't.

2. **Context through grouping**: A nested list shows at a glance which changes make up one feature. Separate bullets for the same epic look like unrelated changes.

3. **One place for details**: The changelog answers "what changed". The "how and why" lives in `docs/changelog-details/`, so the main file doesn't grow into a set of essays.

4. **Stable links**: An undated `{slug}.md` filename doesn't change at release, so the links in the changelog and in Jira keep working.

## Related Standards

- [INF-005: Changelog Following Keep a Changelog](./INF-005-changelog-keepachangelog.md) - changelog format, categories, versions and tags
- [INF-007: Client Feedback & Change Request Document](./INF-007-client-feedback-document.md) - documents for clients
