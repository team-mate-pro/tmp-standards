---
title: "INF-008: Tag-Driven Release Pipeline"
subtitle: "Infrastructure standard"
author: "TMP Standards"
version: "v1.0"
date: 2026-09-07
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

This standard is an **alternative to [INF-003](INF-003-cicd-pipeline-docker-gitlab.md)**, not an addition to it.
A project follows either INF-003 or INF-008 — never both. Both describe the same four stages,
the same Docker-in-Docker execution and the same deploy scripts; they differ in **one rule only**,
and every other difference in this document follows from it.

> **The one rule that differs — INF-003 deploys on master.**
>
> In INF-003 the deployment trigger is a **push to a protected branch**: merging a Merge Request
> into `main` / `master` builds the images and deploys them to production, with no further human
> decision (INF-003.4). Merge *is* release.
>
> In INF-008 the deployment trigger is a **release tag**. A push to the default branch runs
> nothing at all — no analysis, no tests, no build, no deploy. Merge is merge; release is a
> separate, explicit, named act.

Everything below is the consequence of that single change.

| | INF-003 | INF-008 |
|---|---|---|
| Deployment trigger | push to `main` / `master` / `stage` | release tag (`vX.Y.Z`) |
| Push to default branch | full pipeline, ends in production deploy | creates no pipeline |
| Merge Request | static analysis auto, functional tests manual | creates no pipeline |
| Environment selected by | branch name | tag shape |
| Emergency path | `HOTFIX:` prefix skips all checks | none — a fix is an ordinary commit and a new tag |
| Who can deploy to production | anyone who can merge to the default branch | anyone who can create a protected tag |
| What is deployed | "whatever is on `main` right now" | a named, immutable point in history |

### When to choose which

Choose **INF-003** when the team wants every merge live as fast as possible, accepts that the
protected branch is always production, and has the merge discipline to keep it that way.

Choose **INF-008** when release must be a decision rather than a side effect of merging: teams
working trunk-based on a single branch with no feature branches, projects where production
downtime is expensive, or clients who need to be told "version 2.4.0 is live" and have that
mean something exact.

## Pipeline Stages

Stage names and order are identical to INF-003 — only the rules that gate them change:

```yaml
stages:
  - static_analysis
  - test
  - build
  - deploy
```

| Stage | Push to default branch | Merge Request | Tag `vX.Y.Z-rcN` | Tag `vX.Y.Z` |
|-------|------------------------|---------------|------------------|--------------|
| `static_analysis` | No | No | Yes | Yes |
| `test` | No | No | Yes | Yes |
| `build` | No | No | Stage images | Production images |
| `deploy` | No | No | Stage | Production |

> **Note:** Because nothing runs before the tag, the protection against regressions moves to the
> developer's machine — the full local suite must pass before pushing. The tag pipeline is the
> gate before deployment, not the first time the code is ever checked.

## Pipeline Rules

### INF-008.1: No deploy on push to the default branch

This is the rule that separates INF-008 from INF-003. The workflow must be closed by default:
no pipeline is created for a branch push or a Merge Request event. Only a release tag opens it.

```yaml
workflow:
  rules:
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+$/'
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+-rc\d*$/ && $XP_STAGE_ENABLED == "true"'
    - when: never
```

The trailing `- when: never` is mandatory. Without it GitLab falls back to creating pipelines for
every push, and the standard silently degrades into INF-003 with extra steps.

A project must **not** keep any `$CI_COMMIT_BRANCH =~ /^(main|master)$/` rule on a build or deploy
job. Such a rule is exactly the INF-003 behaviour this standard replaces, and leaving one behind
produces two independent deployment paths to the same server.

### INF-008.2: Tag shape selects the environment

The environment is decided by the shape of the tag, never by a branch name. There is no `stage`
branch in this model.

| Tag | Environment |
|-----|-------------|
| `vX.Y.Z` | production |
| `vX.Y.Z-rcN` | stage (only when `XP_STAGE_ENABLED` is `"true"`) |

Tags carry the `v` prefix. The prefix is not part of the Semantic Version — it marks release tags
apart from any other tag in the repository and makes a `v*.*.*` protection pattern possible
(INF-008.5).

```yaml
.rules_production:
  rules:
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+$/'
      when: on_success

.rules_stage:
  rules:
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+-rc\d*$/ && $XP_STAGE_ENABLED == "true"'
      when: on_success
    - when: never
```

### INF-008.3: Every release runs the full set of checks — no bypass

There is no `HOTFIX:` path in this standard. INF-003 needs one because merging is deploying, so an
emergency fix has no way to reach production except by skipping the pipeline. Here the release is
already an explicit act, so the escape hatch has nothing left to solve: an urgent fix is an
ordinary commit followed by a new tag, and it passes the same static analysis and the same
functional tests as any other release.

```yaml
.rules_checks:
  rules:
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+(-rc\d*)?$/'
      when: on_success
```

Release candidates run the identical set — a candidate that skipped checks would tell you nothing
about the release it is a candidate for.

### INF-008.4: The tag must point at a commit on the default branch

GitLab permissions do not enforce this and cannot. Protected branches guard `refs/heads/*`,
protected tags guard `refs/tags/*`; they are disjoint namespaces. A developer who may push
feature branches may tag a commit on their own branch, and the release pipeline will deploy code
that is not on the default branch. After a squash merge or a rebase that commit never becomes an
ancestor of it.

The pipeline must therefore verify the tag itself, in the first stage, before anything is built:

```yaml
tag_on_default_branch:
  stage: static_analysis
  image: alpine/git:latest
  variables:
    GIT_DEPTH: 0          # merge-base needs full history, not a shallow clone
  rules: !reference [.rules_checks, rules]
  script:
    - git fetch --quiet origin "$CI_DEFAULT_BRANCH"
    - |
      if ! git merge-base --is-ancestor "$CI_COMMIT_SHA" "origin/$CI_DEFAULT_BRANCH"; then
        echo "Tag $CI_COMMIT_TAG points at $CI_COMMIT_SHA, which is not on $CI_DEFAULT_BRANCH."
        exit 1
      fi
```

`GIT_DEPTH: 0` is required. GitLab clones shallow by default and `git merge-base` cannot answer
the question without the full history — with the default depth the job fails on valid tags.

### INF-008.5: Release tags must be protected

Protected CI/CD variables are delivered only to pipelines running on a **protected ref**. In this
standard the deploy job runs on a tag, so if release tags are not protected, `SSH_TARGET` and
`SSH_PRIVATE_KEY` arrive empty and the deployment fails — with an error that looks like a broken
SSH key rather than a permissions problem.

| GitLab setting | Value |
|---|---|
| Protected branches → default branch | Allowed to push: **No one**; Allowed to merge: **Developers + Maintainers** |
| Protected tags → `v*.*.*` | Allowed to create: **Maintainers** |

Use the pattern `v*.*.*`, not `v*`. Protection blocks overwriting an existing tag regardless of
role, so a `v*` pattern would also freeze any moving major-version alias the project maintains.
`v*.*.*` makes releases immutable — nobody can quietly repoint `v1.4.0` at different code — while
leaving such an alias movable.

Note the consequence for access control: **whoever may create a release tag may deploy to
production.** In INF-003 that authority belongs to whoever may merge; here it belongs to whoever
may tag, and the two are set in different places in GitLab. Restrict `v*.*.*` to Maintainers if
developers are not meant to release.

### INF-008.6: Stage deployment is opt-in

Single-environment projects are the common case, so stage must be off unless the project asks
for it:

```yaml
variables:
  XP_STAGE_ENABLED: "false"
```

With the default, `-rc` tags create no pipeline at all (INF-008.1) and only `vX.Y.Z` deploys.
Setting it to `"true"` enables the release-candidate path to stage.

### INF-008.7: Consuming projects pin the template to a version tag

A project that includes shared pipeline templates must pin `ref:` to a version tag — never to a
branch. With `ref: main` every commit in the template repository reaches every pipeline
immediately, so one typo in a shared file breaks CI everywhere at once. That is the same class of
problem this standard solves for application code, applied to the pipeline definition itself.

```yaml
include:
  - project: 'sh/tmp-infra'
    ref: v1          # moving major alias; or v1.4.0 to freeze completely
    file:
      - '/templates/xp/common.yml'
      - '/templates/xp/docker-app-php-proxy-nginx.yml'
```

## Correct Usage

The full pipeline lives in the shared template repository; a conforming project includes it:

```yaml
# .gitlab-ci.yml

variables:
  XP_STAGE_ENABLED: "false"

include:
  - project: 'sh/tmp-infra'
    ref: v1
    file:
      - '/templates/xp/common.yml'
      - '/templates/xp/docker-app-php-proxy-nginx.yml'
```

Note that `/templates/xp/common.yml` replaces `/templates/common.yml` — including both gives the
project two `workflow:` blocks, and the INF-003 one wins.

### Release procedure

```bash
# 1. Work on the default branch; the full local suite must pass before pushing.
make test
git push origin main

# 2. Release candidate — deploys to stage when XP_STAGE_ENABLED is "true".
git tag -a v2.4.0-rc1 -m "Release candidate 2.4.0-rc1"
git push origin v2.4.0-rc1

# 3. Release — deploys to production.
git tag -a v2.4.0 -m "Release 2.4.0"
git push origin v2.4.0
```

## Violation

### Deploy still triggered by a push to the default branch

```yaml
# WRONG: this is the INF-003 rule left in place next to the tag rules.
# The project now has two paths to production: every merge deploys, and so does every tag.

deploy_production:
  stage: deploy
  rules:
    - if: '$CI_COMMIT_BRANCH =~ /^(main|master)$/'   # INF-008.1 violation
      when: on_success
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+$/'
      when: on_success
```

### Workflow left open by default

```yaml
# WRONG: without the trailing `when: never`, GitLab creates a pipeline for every push.
# Tag rules add nothing — the branch pipeline runs anyway.

workflow:
  rules:
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+$/'
    - when: always   # must be: when: never
```

### HOTFIX bypass carried over from INF-003

```yaml
# WRONG: an untested tag reaches production.
# The bypass exists in INF-003 because merge deploys; here the release is already
# explicit, so skipping checks buys nothing and removes the only gate.

.rules_checks:
  rules:
    - if: '$CI_COMMIT_TITLE =~ /^HOTFIX:/'
      when: never
    - if: '$CI_COMMIT_TAG =~ /^v\d+\.\d+\.\d+$/'
      when: on_success
```

### Missing tag guard

```yaml
# WRONG: no job verifies where the tag points.
# A tag on a feature branch deploys code that is not on the default branch,
# and no GitLab permission setting prevents it.

stages:
  - static_analysis
  - test
  - build
  - deploy

phpstan:
  stage: static_analysis
  rules: !reference [.rules_checks, rules]
  script:
    - docker compose -f docker-compose.gitlab.yml run --rm phpstan
# Missing: tag_on_default_branch job (INF-008.4)
```

### Environment selected by branch name

```yaml
# WRONG: there is no `stage` branch in this model.
# This job never runs — no pipeline is created for a branch push at all.

deploy_stage:
  stage: deploy
  rules:
    - if: '$CI_COMMIT_BRANCH == "stage"'   # must be: -rc tag shape
      when: on_success
```

### Shallow clone in the tag guard

```yaml
# WRONG: git merge-base cannot answer on a shallow clone.
# The job fails on valid tags, and the usual "fix" is to delete the guard.

tag_on_default_branch:
  stage: static_analysis
  image: alpine/git:latest
  # Missing: GIT_DEPTH: 0
  script:
    - git merge-base --is-ancestor "$CI_COMMIT_SHA" "origin/$CI_DEFAULT_BRANCH"
```

## Required CI/CD Variables

Identical to INF-003, with one change in how they must be scoped:

| Variable | Environment | Protected | Masked |
|----------|-------------|-----------|--------|
| `SSH_TARGET` | production | **Yes** | No |
| `SSH_PRIVATE_KEY` | production | **Yes** | Yes |
| `SSH_TARGET` | stage | No | No |
| `SSH_PRIVATE_KEY` | stage | No | Yes |

Because the production deploy runs on a tag rather than a branch, the `Protected` flag on the
production variables only works together with INF-008.5. Setting the flag without protecting
`v*.*.*` produces a deployment that fails on every release.

| Variable | Default | Description |
|----------|---------|-------------|
| `XP_STAGE_ENABLED` | `"false"` | Enables the release-candidate path to stage (INF-008.6) |

## Rationale

1. **Release becomes a decision, not a side effect.** Under INF-003 the question "what is on
   production?" is answered by "whatever was merged last". Under INF-008 it is answered by a tag
   name that someone deliberately created. Merging stays cheap and frequent; deploying stops
   being an unintended consequence of it.

2. **The deployed artifact has a name.** A tag is an immutable point in history, so the version
   running in production can be stated, compared and rolled back to. `main` moves; `v2.4.0`
   does not.

3. **Dropping the HOTFIX bypass costs nothing here.** The bypass exists in INF-003 to shorten the
   path to production when merge is the only trigger. Once release is explicit, the same urgency
   is served by tagging — and the fix still passes the tests, which is precisely when passing
   tests matters most.

4. **Nothing runs on merge, so CI cost drops.** The pipeline runs once per release instead of
   once per merge. The trade is that the developer's local suite becomes the first line of
   defence, which is why this model suits trunk-based teams with a strong local test habit and
   suits large teams with long-lived branches poorly.

5. **Verifying the tag is not optional.** Tag creation is a separate permission from branch push,
   and neither implies the other. Without INF-008.4 the model has a hole large enough to deploy
   an unreviewed feature branch to production — the one outcome branch protection was supposed
   to prevent.

6. **Protected tags are load-bearing, not hygiene.** They are simultaneously the delivery
   mechanism for production credentials (INF-008.5) and the guarantee that a released version
   cannot be repointed later. In INF-003 the same job is done by protected branches; moving the
   trigger to tags moves that responsibility with it, and it is easy to forget.
