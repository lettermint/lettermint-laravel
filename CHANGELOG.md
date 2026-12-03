# Changelog

All notable changes to `lettermint-laravel` will be documented in this file.

## 3.4.0 - 2026-12-03

### What's Changed

* fix: key automatic idempotency on the queued send, not the content by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/55

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/3.3.0...3.4.0

## 3.3.0 - 2026-12-02

### What's Changed

* ci: turn off Composer's install blocking in CI by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/53
* chore(deps): bump stefanzweifel/changelog-updater-action from 1.13.1 to 1.13.3 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/54

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/3.2.0...3.3.0

## 3.1.0 - 2026-10-11

### What's Changed

* feat(webhooks): expose message headers on outbound message events by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/46

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/3.0.0...3.1.0

## 3.0.0 - 2026-10-04

### What's Changed

* test(webhooks): verify signed dispatch for all current events by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/44
* feat!: Lettermint Laravel 3.0 by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/45

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.3.0...3.0.0

## 2.3.0 - 2026-10-01

### What's Changed

* Read the release bot identity from GitHub by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/41
* Add suppression webhook events by @timvandijck in https://github.com/lettermint/lettermint-laravel/pull/42
* fix(webhooks): decode scheduling and auto-reply events by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/43

### New Contributors

* @timvandijck made their first contribution in https://github.com/lettermint/lettermint-laravel/pull/42

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.2.2...2.3.0

## 2.2.2 - 2026-09-27

### What's Changed

* fix: accept null failed-message recipients by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/34
* chore: add all team as code owners by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/37
* Use the SDK release bot for changelog updates by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/38
* chore(deps): bump actions/create-github-app-token from 2.2.2 to 3.2.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/39
* fix: accept inbound attachments without filenames by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/40

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.2.1...2.2.2

## 2.2.1 - 2026-08-28

### What's Changed

* chore(deps): bump actions/checkout from 6 to 7 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/32
* feat: allow disabling automatic webhook route registration by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/35

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.2.0...2.2.1

## 2.2.0 - 2026-06-21

### What's Changed

* Make API request timeout configurable by @heikokrebs in https://github.com/lettermint/lettermint-laravel/pull/31

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.1.0...2.2.0

## 2.1.0 - 2026-05-29

### What's Changed

* Delete .github/workflows/dependabot-auto-merge.yml by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/26
* feat: add message.policy_rejected webhook event. Fixes #27 by @heikokrebs in https://github.com/lettermint/lettermint-laravel/pull/28
* feat: add message.opened and message.clicked events to WebhookEventType enum by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/30
* Pass attachment content_type to the Lettermint API by @heikokrebs in https://github.com/lettermint/lettermint-laravel/pull/29

### New Contributors

* @heikokrebs made their first contribution in https://github.com/lettermint/lettermint-laravel/pull/28

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/2.0.0...2.1.0

## 2.0.0 - 2026-05-11

### What's Changed

* chore(deps): bump ramsey/composer-install from 3 to 4 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/19
* chore(deps): bump dependabot/fetch-metadata from 2.4.0 to 3.0.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/21
* chore(deps): bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/22
* chore: update LICENSE and gitignore by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/23
* feat: add support for Team API by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/24

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.6.0...2.0.0

## 1.6.0 - 2026-03-18

### What's Changed

* feat: add Laravel 13 support and update Pest dependencies by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/20

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.5.1...1.6.0

## 1.5.1 - 2026-01-07

### What's Changed

* chore(deps): bump actions/checkout from 3 to 6 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/12
* chore(deps): bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/10
* chore(deps): bump aglipanci/laravel-pint-action from 2.5 to 2.6 by @dependabot[bot] in https://github.com/lettermint/lettermint-laravel/pull/6
* chore: add Discord badge to README by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/15
* fix: make SpamSymbol description nullable by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/16

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.5.0...1.5.1

## 1.5.0 - 2025-11-27

### What's Changed

* ci: update Discord release workflow to use new action by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/13
* Add built-in webhook support  by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/14

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.4.0...1.5.0

## 1.4.0 - 2025-11-16

### What's Changed

* feat: format and set Message-ID from Lettermint API by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/11

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.3.0...1.4.0

## 1.3.0 - 2025-10-07

### What's Changed

* feat: add inline attachment support to Lettermint transport by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/9

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.2.0...1.3.0

## v1.2.0 - 2025-08-28

### What's Changed

* feat: add tag and metadata support to Lettermint transport by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/8

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.1.1...1.2.0

## 1.1.1 - 2025-06-28

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.1.0...1.1.1

## 1.1.0 - 2025-06-28

### What's Changed

* chore(deps): bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot in https://github.com/lettermint/lettermint-laravel/pull/4
* feat: add idempotency support to Lettermint transport by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/5

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.0.2...1.1.0

## 1.0.2 - 2025-06-14

### What's Changed

* Feat/routes by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/3

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.0.1...1.0.2

## 1.0.1 - 2025-06-14

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/1.0.0...1.0.1

## 1.0.0 - 2025-06-14

### What's Changed

* chore(deps): bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot in https://github.com/lettermint/lettermint-laravel/pull/1
* feat: add route ID support to Lettermint transport  by @bjarn in https://github.com/lettermint/lettermint-laravel/pull/2

### New Contributors

* @dependabot made their first contribution in https://github.com/lettermint/lettermint-laravel/pull/1
* @bjarn made their first contribution in https://github.com/lettermint/lettermint-laravel/pull/2

**Full Changelog**: https://github.com/lettermint/lettermint-laravel/compare/0.1.1...1.0.0
