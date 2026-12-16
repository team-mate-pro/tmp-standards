---
title: "INF-008: Tag-Driven Release Pipeline"
subtitle: "Infrastructure standard"
author: "TMP Standards"
version: "v2.0"
date: 2026-12-16
template: sh
cover: true
toc: true
toc-depth: 3
---

# INF-008: Tag-Driven Release Pipeline

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/infrastructure/INF-008-tag-driven-release-pipeline.md

## Check Method

| Method | Command |
|--------|---------|
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/infrastructure/INF-008-tag-driven-release-pipeline.prompt.txt)" --cwd .` |

## Definition

INF-008 is a variant of [INF-003](./INF-003-cicd-pipeline-docker-gitlab.md) for projects where release must be a decision, not a side effect of merging. It is implemented by the shared template `sh/tmp-infra` → `templates/release/release.yml` (used by tmp-backend and tmp-frontend), included **after** the INF-003 templates.

Everything in INF-003 still applies (templates pinned to a tag, checks on MRs and pushes, commit prefixes, SSH variables, stage deploy from the `stage` branch). **One thing changes: production.**

| | INF-003 | INF-008 |
|---|---|---|
| Push to `main` / `master` | checks + production deploy | checks only |
| Production deploy trigger | push to `main` / `master` | release tag `vX.Y.Z` (or a release trigger with `RELEASE_VERSION`) |
| Deploy method | `down` + `up` (short downtime) | blue/green: new color starts beside the old one, traffic switched with `nginx -s reload` |
| Checks in the release pipeline | — | not rerun: the tag must point at a commit whose `main` pipeline is green |
| Rollback | redeploy an older commit | manual `release_rollback` job (switch back to the previous color) |
| Stage | push to `stage` | push to `stage` (unchanged) |
| Who can release to production | whoever may merge | whoever may create a protected `v*.*.*` tag |

### When to choose which

Choose **INF-003** when every merge should be live as fast as possible and short downtime during deploy is acceptable.

Choose **INF-008** when production downtime is expensive, when several projects must switch together (backend + frontend), or when clients need "version 2.4.0 is live" to mean something exact.

## Pipeline

```text
push to main ─► checks (INF-003.2)                       no build, no deploy

tag vX.Y.Z  ─► release_check ─► build (:prod) ─► release_tag_images (:vX.Y.Z)
               release_supersede                 ─► release_prepare ─► release_switch ─► (release_rollback, manual)
                                                    new color up        edge switched
```

| Job | Stage | What it does |
|-----|-------|--------------|
| `release_check` | `static_analysis` | tag on the default branch, version file and CHANGELOG match the tag, `main` pipeline of that commit is green |
| `release_supersede` | `static_analysis` | cancels older release pipelines still waiting (never one that is switching traffic) |
| `build_*_production` | `build` | production images, only in the release pipeline |
| `release_tag_images` | `deploy` | tags the images with the version |
| `release_prepare` | `deploy` | starts the new color beside the active one, without traffic |
| `release_switch` | `post_deploy` | defined in the project, extends `.release_switch_base`: switches the edge proxy to the new color (`resource_group: production`), runs post-switch commands, retires the old color |
| `release_rollback` | `post_deploy` | manual: switches back to the previous color |
| `deploy_production` | — | never runs (`when: never`) |

## Rules

### INF-008.1: Production Deploys Only from a Release

Include `templates/release/release.yml` after the INF-003 templates (and `templates/release/proxy.yml` for stacks with a proxy image). It replaces `.rules_prod`, so a push to `main` / `master` runs checks only. No job of the project may deploy or build production on a branch rule.

```yaml
include:
  - project: 'sh/tmp-infra'
    ref: v1
    file:
      - '/templates/common.yml'
      - '/templates/docker-app-php-proxy-nginx/static-analysis.yml'
      - '/templates/docker-app-php-proxy-nginx/test.yml'
      - '/templates/docker-app-php-proxy-nginx/build.yml'
      - '/templates/docker-app-php-proxy-nginx/deploy.yml'   # stage deploy
      - '/templates/release/release.yml'                     # after the stack templates
      - '/templates/release/proxy.yml'
```

### INF-008.2: Tag, Version and Changelog Agree

A release tag has the form `vX.Y.Z` (SemVer with a `v` prefix). The version file (`RELEASE_VERSION_FILE`, e.g. `composer.json`) holds `X.Y.Z` and the changelog (`RELEASE_CHANGELOG`) has a `## [X.Y.Z]` section ([INF-005](./INF-005-changelog-keepachangelog.md)). `release_check` fails the release otherwise.

Typical release commit: `RELEASE: X.Y.Z — <summary>` with the version bump and the changelog section, then `git tag vX.Y.Z` on that commit.

### INF-008.3: Release Only Verified Commits

The release pipeline does **not** rerun static analysis and tests: it builds code already checked on `main`. Instead `release_check` requires:

- the tagged commit is on the default branch (`git merge-base --is-ancestor`, full clone `GIT_DEPTH: 0`),
- the `main` pipeline of that commit is green; `release_check` waits for a running one (`RELEASE_PIPELINE_WAIT`), and for `DEV:` / `DOCS:` commits without a pipeline it looks at the parent.

The fast path is the INF-003 prefix: a `HOTFIX:` or `RELEASE:` commit gets a green `main` pipeline without checks, so it can be tagged right away.

### INF-008.4: Zero-Downtime Blue/Green Switch

Production runs two colors (`<RELEASE_SERVICE>-blue` / `-green`) behind an edge nginx. `release_prepare` starts the new color without traffic, `release_switch` rewrites the upstream and reloads nginx. Required in the project:

- compose services `<RELEASE_SERVICE>-blue` / `-green` using `${BLUE_TAG:-prod}` / `${GREEN_TAG:-prod}`, and an edge service mounting `./.release/<project>`,
- edge nginx with `resolver 127.0.0.11 valid=10s;` and `include /etc/nginx/release/upstream.conf;`, routing to `release_active`,
- `RELEASE_PROJECT` set; server-side release state in `~/.release/<project>/` is written only by CI.

Database migrations must be backward compatible with the previous color, because both run at the same time during the switch.

### INF-008.5: Release Tags and Release Secrets Are Protected

Protected CI/CD variables reach only pipelines on protected refs. The deploy runs on a tag, so:

| GitLab setting | Value |
|---|---|
| Protected tags → `v*.*.*` | Allowed to create: **Maintainers** |
| Default branch | as in [INF-004](./INF-004-gitlab-merge-request-policy.md) (push and merge: Maintainers) |
| `RELEASE_API_TOKEN` | protected, masked; scope `api` (`read_api` is enough for `release_check`, not for `release_supersede`) |

Use `v*.*.*`, not `v*`: protection freezes existing tags, so `v*` would also freeze a moving major alias such as `v1`. Whoever may create a `v*.*.*` tag may deploy to production.

### INF-008.6: Multi-Project Releases Use a Trigger with `RELEASE_VERSION`

When one release switches several projects (backend + frontend), the leading project triggers the others with `RELEASE_VERSION` and `inherit: variables: false` (otherwise the caller's `RELEASE_*` variables override the target project's settings). The triggered project bumps its own version (`release_bump`), skips the release when it has no changes, and its switch is done by the leading project's `release_switch` (`RELEASE_TARGETS`).

## Correct Usage

```yaml
variables:
  TRIVIAL_COMMIT_SKIP: "true"
  RELEASE_PROJECT: backend-prod
  RELEASE_SERVICE: app
  RELEASE_PORT: "9000"
  RELEASE_EDGE_SERVICE: proxy
  RELEASE_EDGE_CONFIG: docker/proxy/nginx.prod.conf
  RELEASE_IMAGES: "app proxy"
  RELEASE_VERSION_FILE: composer.json
  RELEASE_CHANGELOG: CHANGELOG.md

include:
  - project: 'sh/tmp-infra'
    ref: v1
    file:
      - '/templates/common.yml'
      - '/templates/security.yml'
      - '/templates/docker-app-php-proxy-nginx/static-analysis.yml'
      - '/templates/docker-app-php-proxy-nginx/test.yml'
      - '/templates/docker-app-php-proxy-nginx/build.yml'
      - '/templates/docker-app-php-proxy-nginx/deploy.yml'
      - '/templates/release/release.yml'
      - '/templates/release/proxy.yml'
```

```bash
git commit -m "RELEASE: 6.101.0 — składki drużynowe"   # composer.json 6.101.0 + "## [6.101.0]" in CHANGELOG.md
git push origin main
git tag v6.101.0 && git push origin v6.101.0
```

## Violation

### Release template included before the stack templates

```yaml
include:
  - project: 'sh/tmp-infra'
    file:
      - '/templates/release/release.yml'                     # ❌ INF-008.1: included first, build.yml/deploy.yml override it again
      - '/templates/docker-app-php-proxy-nginx/deploy.yml'   #    and a push to main deploys production
```

### Tag without version bump or changelog section

```bash
git tag v2.4.0 && git push origin v2.4.0   # ❌ INF-008.2: composer.json says 2.3.1, no "## [2.4.0]" — release_check fails
```

### Tagging an unverified commit

```bash
git checkout feature/x && git tag v2.4.1   # ❌ INF-008.3: commit not on main, no green main pipeline
```

### Migration that breaks the running color

```sql
ALTER TABLE player DROP COLUMN legacy_status;   -- ❌ INF-008.4: the previous color still reads it during the switch
```

### Release tags not protected

```text
Protected tags: (none)   ❌ INF-008.5: SSH_TARGET / SSH_PRIVATE_KEY arrive empty in the tag pipeline,
                            and anyone who can push a tag can deploy production
```

### Trigger inheriting the caller's variables

```yaml
release_frontend:
  trigger:
    project: tmp/tmp-frontend
  variables:
    RELEASE_VERSION: $RELEASE_VERSION   # ❌ INF-008.6: missing `inherit: variables: false`
```

## Legacy: `templates/xp`

`templates/xp` describes a stricter variant (no pipeline at all on push or MR, checks rerun in the tag pipeline, `-rc` tags to stage). No project uses it; new projects use `templates/release/release.yml` as described above.

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| INF-008.1 (deploy from a tag, push = checks) | Industry convention | release by tag is common practice (GitLab `$CI_COMMIT_TAG` pipelines, GitHub releases) |
| INF-008.1 (`release.yml` included after stack templates) | TMP decision | GitLab merges jobs with the same name, so the later include wins |
| INF-008.2 (`v` prefix) | Industry convention | SemVer FAQ: "v1.2.3" is a tag name, not a semantic version |
| INF-008.2 (version file and changelog must match) | TMP decision | the tag, the code and the changelog say the same thing (INF-005) |
| INF-008.3 (no rerun, green `main` pipeline required) | TMP decision | the release builds code already verified; reruns cost runner memory (tmp-frontend 6.12.1) — note: Continuous Delivery (Humble & Farley) prefers building once and promoting the same artifact |
| INF-008.4 (blue/green) | Industry convention | Blue-green deployment (Martin Fowler, "BlueGreenDeployment"; Humble & Farley) |
| INF-008.4 (backward-compatible migrations) | Industry convention | expand/contract ("parallel change", Danilo Sato on martinfowler.com) |
| INF-008.5 (protected tags and variables) | Industry convention | GitLab docs: protected tags, protected CI/CD variables reach only protected refs |
| INF-008.5 (`v*.*.*` pattern, Maintainers) | TMP decision | immutable release tags while keeping a movable major alias |
| INF-008.6 | TMP decision | one release switches backend and frontend together; `inherit: variables: false` follows GitLab trigger variable precedence |

## Rationale

1. **Release is a decision**: merging to `main` gets the code checked; tagging `vX.Y.Z` puts it on production. "What is live" is always a named version.

2. **No downtime**: the new color starts and warms up beside the old one; users see the switch only as an nginx reload.

3. **Checks run once**: the release builds a commit whose `main` pipeline is already green, so the release pipeline stays short and does not compete with the build for runner memory.

4. **Safe rollback**: the previous color is still there, so rollback is a switch, not a rebuild.

5. **Consistent multi-project releases**: backend and frontend switch in one step, so the API and the UI never disagree on production.

## Related Standards

- [INF-003: CI/CD Pipeline with Docker on GitLab](./INF-003-cicd-pipeline-docker-gitlab.md) - checks, prefixes, stage deploy, SSH variables
- [INF-004: GitLab Merge Request Policy](./INF-004-gitlab-merge-request-policy.md) - protected branches
- [INF-005: Changelog Following Keep a Changelog](./INF-005-changelog-keepachangelog.md) - version sections and tags
