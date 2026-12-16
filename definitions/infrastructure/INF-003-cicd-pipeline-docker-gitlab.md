---
title: "INF-003: CI/CD Pipeline with Docker on GitLab"
subtitle: "Infrastructure standard"
author: "TMP Standards"
version: "v2.0"
date: 2026-12-16
template: sh
cover: true
toc: true
toc-depth: 3
---

# INF-003: CI/CD Pipeline with Docker on GitLab

**Documentation:** https://github.com/team-mate-pro/tmp-standards/blob/main/definitions/infrastructure/INF-003-cicd-pipeline-docker-gitlab.md

## Check Method

| Method | Command |
|--------|---------|
| **AI** | `claude -p "$(cat vendor/team-mate-pro/tmp-standards/definitions/infrastructure/INF-003-cicd-pipeline-docker-gitlab.prompt.txt)" --cwd .` |

## Definition

GitLab CI/CD pipelines of TMP projects are built from the shared templates in `sh/tmp-infra` (`templates/common.yml` plus the stack templates: `docker-app-*/static-analysis.yml`, `test.yml`, `build.yml`, `deploy.yml`). Projects include the templates instead of copying jobs, so rules, prefixes and runners stay the same everywhere.

In this model **a push to a protected branch deploys**: `main` / `master` → production, `stage` → stage. Checks run on Merge Requests and on pushes to protected branches. Commit-title prefixes (`HOTFIX:`, `RELEASE:`, `DEV:`, `DOCS:`) change what runs.

Projects that deploy production from a release tag instead (blue/green) follow [INF-008](./INF-008-tag-driven-release-pipeline.md). INF-008 keeps every INF-003 rule for checks and stage and only replaces how production is deployed.

## Pipeline Stages

`templates/common.yml` defines the stages; projects must not redefine or reorder them. A stage with no jobs in a given project is simply empty.

```yaml
stages:
  - debug           # manual diagnostic jobs (templates/debug.yml)
  - security        # scanners (templates/security.yml)
  - security_gate
  - static_analysis
  - test
  - build
  - deploy
  - post_deploy     # e.g. release_switch in INF-008
```

| Stage | Merge Request | Push to `main` / `master` | Push to `stage` |
|-------|---------------|---------------------------|-----------------|
| `security`, `static_analysis`, `test` | Yes (auto) | Yes (auto) | Yes (auto) |
| `build` | No | Production images | Stage images |
| `deploy` | No | Production | Stage |

## Pipeline Rules

### INF-003.1: Use the Shared Templates, Pinned to a Version Tag

`.gitlab-ci.yml` includes the templates from `sh/tmp-infra` and sets only project variables and project-specific jobs. `ref:` is a version tag (`v1` moving major alias, or `v1.16.2` to freeze), not a branch: with `ref: main` one broken commit in the template repository breaks every pipeline at once.

```yaml
include:
  - project: 'sh/tmp-infra'
    ref: v1
    file:
      - '/templates/common.yml'
      - '/templates/security.yml'
      - '/templates/debug.yml'
      - '/templates/docker-app-php-proxy-nginx/static-analysis.yml'
      - '/templates/docker-app-php-proxy-nginx/test.yml'
      - '/templates/docker-app-php-proxy-nginx/build.yml'
      - '/templates/docker-app-php-proxy-nginx/deploy.yml'
```

### INF-003.2: Checks Run on Merge Requests and Protected Branches

Security scanners, static analysis and tests run automatically:
- on Merge Requests (`merge_request_event`),
- on pushes to `main`, `master` and `stage`, except commits whose title starts with `Merge` (the MR already ran them).

Functional tests are automatic in both cases (they used to be manual on MRs). Check jobs are `interruptible: true`.

```yaml
.rules_for_tests:
  rules:
    - if: '$CI_COMMIT_TITLE =~ /^(HOTFIX|RELEASE):/'
      when: never
    - if: '$CI_PIPELINE_SOURCE == "pipeline" && $RELEASE_VERSION'   # INF-008 release pipeline
      when: never
    - if: '$CI_PIPELINE_SOURCE == "merge_request_event"'
    - if: '$CI_COMMIT_BRANCH =~ /^(main|master|stage)$/ && $CI_COMMIT_TITLE !~ /^Merge/'
```

### INF-003.3: Commit-Title Prefixes

| Prefix | Pipeline | Checks | Build + deploy | Library publish / PDF render |
|--------|----------|--------|----------------|------------------------------|
| `HOTFIX:` | yes | **skipped** | immediately | **skipped** |
| `RELEASE:` | yes | **skipped** | immediately | yes |
| `DEV:`, `DOCS:` | **none** on a push to `main` / `master`, only when the project sets `TRIVIAL_COMMIT_SKIP: "true"` | — | — | — |
| anything else | yes | yes | after checks pass | yes |

- `HOTFIX:` and `RELEASE:` carry work verified before the commit (locally or in the MR) and are meant to reach production without waiting for a rerun. They are not a way around failing checks.
- `DEV:` / `DOCS:` (developer tooling, documentation) save runner time. The skip is **opt-in**: in libraries and documentation repositories a push to `main` publishes something, so a skipped pipeline would be a silent regression.
- GitLab reads only the title of the **last** commit of a push. A `DOCS:` commit on top of code changes skips the pipeline for the whole push, so a project with `TRIVIAL_COMMIT_SKIP` must guard the push scope (e.g. a pre-push hook such as `tools/qa/check-ci-skip.sh` in tmp-backend).
- Tags, MRs, schedules, triggers and "Run pipeline" are never skipped.

```yaml
workflow:
  auto_cancel:
    on_new_commit: interruptible
  rules:
    - if: '$TRIVIAL_COMMIT_SKIP == "true" && $CI_PIPELINE_SOURCE == "push" && $CI_COMMIT_BRANCH =~ /^(main|master)$/ && $CI_COMMIT_TITLE =~ /^(DEV|DOCS):/'
      when: never
    - when: always
```

### INF-003.4: Build and Deploy Only on Protected Branches, After Checks

Build and deploy jobs run only on pushes to protected branches, never on MRs: `main` / `master` → production (`.rules_prod`), `stage` → stage (`.rules_stage`). Deploy `needs` its build jobs; with normal commits the checks gate the build, with `HOTFIX:` / `RELEASE:` the build starts immediately.

Build, deploy, publish and release jobs are **not** interruptible: a newer push must not stop a deploy halfway (server left after `down` without `up`).

### INF-003.5: Deploy over SSH with Environment-Scoped Variables

Deploy jobs extend `.ssh_deploy` and use `SSH_TARGET` and `SSH_PRIVATE_KEY` scoped to the GitLab environment (`production`, `stage`). Production variables are **protected**. Jobs that only talk to a remote Docker over SSH run without the local Docker-in-Docker service (`services: []`).

## Correct Usage

```yaml
variables:
  TRIVIAL_COMMIT_SKIP: "true"     # optional, see INF-003.3

include:
  - project: 'sh/tmp-infra'
    ref: v1
    file:
      - '/templates/common.yml'
      - '/templates/security.yml'
      - '/templates/debug.yml'
      - '/templates/docker-app-php-proxy-nginx/static-analysis.yml'
      - '/templates/docker-app-php-proxy-nginx/test.yml'
      - '/templates/docker-app-php-proxy-nginx/build.yml'
      - '/templates/docker-app-php-proxy-nginx/deploy.yml'

# project-specific jobs reuse the template rules
check_translations:
  stage: static_analysis
  interruptible: true
  extends: .rules_for_tests
  script:
    - docker compose run --rm app bin/console lint:translations
```

## Violation

### Copied jobs instead of the templates, `ref: main`

```yaml
include:
  - project: 'sh/tmp-infra'
    ref: main                      # ❌ INF-003.1: pin a version tag
stages:                            # ❌ INF-003.1: stages come from common.yml
  - test
  - deploy
phpstan:                           # ❌ INF-003.1: job copied from the template, rules will drift
  script: [vendor/bin/phpstan]
```

### Bypassing failing checks with a prefix

```text
HOTFIX: make CI green              ❌ INF-003.3: HOTFIX:/RELEASE: carry verified work, they are not a way around red checks
```

### `DOCS:` on top of code changes with `TRIVIAL_COMMIT_SKIP`

```text
git push   # pushes "FEATURE: new invoice export" + "DOCS: readme"
           ❌ INF-003.3: GitLab reads only the last title, so the feature commit gets no pipeline
```

### Deploy on a Merge Request, or an interruptible deploy

```yaml
deploy_production:
  interruptible: true              # ❌ INF-003.4: a newer push can stop the deploy halfway
  rules:
    - if: '$CI_PIPELINE_SOURCE == "merge_request_event"'   # ❌ INF-003.4: deploy only from protected branches
```

## Project Structure

Each PHP project typically has two Docker services that must be built and deployed:

| Service | Dockerfile | Purpose |
|---------|-----------|---------|
| `app` | `docker/app/Dockerfile` | PHP-FPM application (always present) |
| `proxy` | `docker/proxy/Dockerfile` | Nginx reverse proxy (present when project serves HTTP) |

Both services follow the same multi-stage build pattern with `stage` and `prod` targets.

## Required CI/CD Variables

### GitLab built-in variables (automatic, no setup needed)

| Variable | Value | Description |
|----------|-------|-------------|
| `CI_REGISTRY` | `gitlab.team-mate.pl` | GitLab Container Registry URL |
| `CI_REGISTRY_USER` | `gitlab-ci-token` | Registry auth username |
| `CI_REGISTRY_PASSWORD` | `$CI_JOB_TOKEN` | Registry auth token (auto-generated per job) |
| `CI_PROJECT_PATH` | `group/project-name` | Full project path for image tagging |

### Custom variables (must be added manually)

Set in `Settings → CI/CD → Variables`, scoped to the GitLab environment:

| Variable | Environment | Type | Protected | Masked |
|----------|-------------|------|-----------|--------|
| `SSH_TARGET` (`user@host`) | production | Variable | Yes | No |
| `SSH_PRIVATE_KEY` | production | File | Yes | Yes |
| `SSH_TARGET` | stage | Variable | No | No |
| `SSH_PRIVATE_KEY` | stage | File | No | Yes |
| `TRIVIAL_COMMIT_SKIP` | (project `variables:` in `.gitlab-ci.yml`) | — | — | — |

`SSH_PRIVATE_KEY` may be stored raw or base64-encoded (one line); `.ssh_deploy` accepts both.

### Setting variables via GitLab CLI (`glab`)

```bash
# 1. Dedicated deploy key (do NOT reuse personal keys), public part on the target server
ssh-keygen -t ed25519 -C "gitlab-ci-deploy" -f ~/.ssh/gitlab_deploy_key -N ""
ssh-copy-id -i ~/.ssh/gitlab_deploy_key.pub deploy@10.0.0.1

# 2. Environment-scoped variables
glab variable set SSH_PRIVATE_KEY --value "$(cat ~/.ssh/gitlab_deploy_key)" --type file --masked --protected --scope production
glab variable set SSH_TARGET --value "deploy@10.0.0.1" --protected --scope production
glab variable set SSH_PRIVATE_KEY --value "$(cat ~/.ssh/gitlab_deploy_key)" --type file --masked --scope stage
glab variable set SSH_TARGET --value "deploy@10.0.0.2" --scope stage

# 3. Verify
glab variable list
```

> **Note:** Use `--masked` for secrets so they never appear in job logs. Protected variables reach only pipelines on protected refs (branches here; release tags in INF-008).

## Source

| Rule | Origin | Reference |
|------|--------|-----------|
| INF-003.1 (shared templates) | TMP decision | one place for pipeline rules across all TMP projects |
| INF-003.1 (pin `ref:` to a tag) | Industry convention | pinning dependencies to released versions; GitLab `include:project` accepts a tag as `ref` |
| INF-003 (stage names and order) | TMP decision | defined in `sh/tmp-infra/templates/common.yml`; note: GitLab's default stages are build, test, deploy |
| INF-003.2 (checks on MRs and before deploy) | Industry convention | GitLab merge request pipelines; Continuous Delivery (Humble & Farley): only builds that passed checks are promoted |
| INF-003.2 (skip after `Merge` commits) | TMP decision | the MR pipeline already ran the same checks |
| INF-003.3 (`HOTFIX:` / `RELEASE:` skip checks) | TMP decision | verified work reaches production without a rerun — note: Continuous Delivery sends every change, including emergency fixes, through the full pipeline |
| INF-003.3 (`DEV:` / `DOCS:` skip, opt-in) | TMP decision | saves runner time; GitLab's own `[skip ci]` works the same way per push |
| INF-003.4 (deploy on push to protected branch) | TMP decision | merge is release in this model; INF-008 is the tag-driven variant |
| INF-003.4 (no interruptible deploys) | Industry convention | GitLab `interruptible` / `auto_cancel` docs: only jobs safe to cancel should be interruptible |
| INF-003.5 (environment-scoped, protected variables) | Industry convention | GitLab CI/CD variables docs (environment scope, protected, masked) |
| INF-003.5 (`SSH_TARGET` / `SSH_PRIVATE_KEY`, `.ssh_deploy`) | TMP decision | names used by the shared templates |

## Rationale

1. **One pipeline definition**: rules live in `sh/tmp-infra`, projects only include them. A fix in the template reaches every project with the next `ref` bump, without copy-paste drift.

2. **Checks before every deploy**: MRs and protected branches run the same scanners, static analysis and tests, so nothing reaches production without them, except for the explicit, auditable prefixes.

3. **Explicit fast paths**: `HOTFIX:` and `RELEASE:` are visible in the history. Anyone can see which deploys skipped checks and why.

4. **Runner time where it matters**: `DEV:` / `DOCS:` commits and superseded check jobs (`interruptible`) don't occupy runners; deploys are never cut in half.

5. **Least privilege for secrets**: production SSH keys are protected and environment-scoped, so MR pipelines and feature branches never see them.

<!-- bump: 2026-05-04T20:56:07Z -->
