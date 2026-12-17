# Security baseline — 2026-12-17
Existing backend admin auth requires role admin and verified TOTP session, with forced password rotation gate. Athlete OTP and order ownership routes exist; do not weaken. Granular club/branch/coach permissions not yet implemented. Future authorization must be deny-by-default with record scoping; UI hiding is not security.
## Dependency audit incident (P0)
Run 49925459894 (2026-12-16 UTC) reported 33 advisories across guzzlehttp/guzzle 7.17.2, laravel/framework v13.45.0, laravel/pint v1.32.1, symfony/error-handler v7.4.22, http-foundation v7.4.25, http-kernel v7.4.25, mailer v7.4.24, mime v7.4.24, routing v7.4.24. Evidence: GitHub job 153874989886. No exploitability claim. Resolve via real Composer under PHP 8.3, targeted packages with transitive dependencies; audit and validate candidate, review lock diff, commit Developer only, rerun suite. No audit suppression or hand-edited package metadata.
## White-label migration safety
Existing migration previously overwrote all rows. New guard only allows a single row matching exact legacy seed identity (including branding fields and palette); otherwise preserve all data. Footer changes only on complete stock-copy match. Fresh seed already uses GYM. Historical migration changed narrowly to prevent unsafe future application, not to replay applied migrations. Existing overwritten data cannot be inferred; owner-approved backup recovery only after validation. No production changes.

## Audited dependency candidate
CI job 153934172026 resolved 25 updates, no installations/removals, no root manifest change, PHP platform 8.3 unchanged. Candidate audit found zero advisories. Verified SHA-256 `70593a62d66b91bbeec0c1138bfd5cc6d7e71947a309664c5f514069314b5179` against CI digest; lock contents recovered exactly from machine-readable log. Full locked install and runtime tests pending.
| Package | Before | After |
|---|---|---|
| guzzlehttp/guzzle | 7.17.2 | 7.19.0 |
| guzzlehttp/psr7 | 2.13.6 | 2.13.8 |
| laravel/framework | v13.45.0 | v13.48.0 |
| laravel/prompts | v0.3.28 | v0.3.29 |
| league/commonmark | 2.10.11 | 2.10.13 |
| monolog/monolog | 3.13.0 | 3.14.0 |
| symfony/console | v7.4.24 | v7.4.27 |
| symfony/css-selector | v7.4.22 | v7.4.26 |
| symfony/error-handler | v7.4.22 | v7.4.27 |
| symfony/finder | v7.4.25 | v7.4.27 |
| symfony/http-foundation | v7.4.25 | v7.4.27 |
| symfony/http-kernel | v7.4.25 | v7.4.27 |
| symfony/mailer | v7.4.24 | v7.4.27 |
| symfony/mime | v7.4.24 | v7.4.27 |
| symfony/polyfill-intl-grapheme | v1.43.3 | v1.44.1 |
| symfony/polyfill-mbstring | v1.43.3 | v1.44.1 |
| symfony/polyfill-php83 | v1.43.0 | v1.44.1 |
| symfony/polyfill-php86 | v1.43.0 | v1.44.1 |
| symfony/process | v7.4.24 | v7.4.27 |
| symfony/routing | v7.4.24 | v7.4.27 |
| symfony/string | v7.4.25 | v7.4.27 |
| symfony/translation | v7.4.24 | v7.4.27 |
| symfony/uid | v7.4.21 | v7.4.26 |
| symfony/var-dumper | v7.4.24 | v7.4.26 |
| laravel/pint | v1.32.1 | v1.33.0 |

## Reset and scoped authorization findings
Existing reset route protected by admin TOTP/CSRF middleware and production denial. Previous non-production check insufficient for staging copies. New guard requires explicit configuration AND local/testing/demo environment; production denial remains absolute. Product seed uses firstOrCreate so existing archived purchased program is not overwritten. Test only on disposable DB.
TrainingPlanAdminController and CoachMessageController expose all athlete records to the current global admin role by design; coach-specific scope must precede expansion of roles. Athlete portal filters plans/progress by authenticated athlete, plan publication and locking. Booking slot locking and active-slot checks present. No claim of full RBAC or complete controller audit.
