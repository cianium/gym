# Phase 00 — baseline audit (2026-12-17)
Status: PARTIAL / NO-GO for release. Evidence pinned to Developer 80297c67a1bc0f538c48462ff22614fd38672625; main f6f1af3ac614e0bee9ec0acef6771b3611dfdf10. Developer +56/-0. Public repository, write permission confirmed. Full recursive Developer tree: 251 blobs, 11 migrations, 21 API controllers; no TS/TSX/JSX or frontend package manifest. Laravel ^13, PHP ^8.3, Sanctum, Google2FA; compiled SPA and Blade/JS portals. CI MySQL 8.0. No claim of live production parity.
## Branch inventory (all 16 current heads, recursive tree inspected)
|Branch|SHA|TS/TSX/JSX candidates|
|---|---|---:|
|Developer|80297c67a1bc0f538c48462ff22614fd38672625|0|
|main|f6f1af3ac614e0bee9ec0acef6771b3611dfdf10|0|
|audit/admin-hardening-20261202|1ba6010409a2c91ad2afa188b56325b56591ffd7|0|
|audit/fta-legacy-training-integrity|3a9d4b165bc607a4cdeee6b3950386a792433a3e|0|
|demo/fta-original-rc2|ff754f26e6589b1a0e5457f3f09da4f483edb3fd|0|
|demo/fta-pages|4ecefe7a2222c900a11133af21b4171df3ee386b|0|
|demo/fta-rc5-candidate|4ecefe7a2222c900a11133af21b4171df3ee386b|0|
|demo/original-ui-static|fe767defd7519c783cc26cd3245731a24300411a|0|
|demo/static-client-admin|0d97059768d8c23ded3a75f4b79a77b1c5b8b98c|0|
|feat/barber-auth-ui|24c9b05e9e53ce2e6ea381c09f7011e39656f91c|0|
|feat/coach-customer-auth|a91f4eb3db71d91f8e5818520fe4bcc404c3675a|0|
|fix/customer-portal|5e02b56c4848f9f6a4ff8510f42b4250e26c434b|0|
|migration/fta-v3-foundation|68441e18d14b9821817fb0150055c7f867852487|7|
|migration/fta-v3-training|91a34fa12e6e138e032be6d9293bf66c6b0a1788|14|
|migration/fta-v3-original-web|5294c434e483e6f0d560c5cdcabe01c4b5741837|45|
|migration/fta-v3-integration|da8ebbd9d8de4b113d1184593d3148bba86884a7|50|
Counts include backend TS; not a frontend completeness metric. Full history and per-branch semantic diffs pending.
## PR/release
Only tag found: v2.4.0-rc.1 (9fa9c5e3441a76fe6959967c37231c56492da8dc), prerelease published 2026-12-03. No stable release established. PRs #6/#7/#8 merged; #1/#2/#3/#4/#5/#9 open. #9 changes access view, auth CSS/JS/backdrop and test; review for regression, do not auto-merge. #3–5 migration stack is reference only, no second backend.
## Source evidence and risks
- API routes cover admin TOTP, athlete OTP, checkout, callbacks, private downloads, orders, CMS, backup, training, progress, consultation slots, messages. Presence does not prove correct behavior.
- AdminAccess::verified requires role exactly admin, TOTP proof. AdminPolicy delegates to this gate. No granular club/branch/coach RBAC evidenced; extend without weakening existing checks.
- AdminStateController::sync updates CoachProfile id=1; model is single-coach oriented.
- Training migration has athlete/coach foreign keys, athlete/status index and JSON sessions. Athlete deletion cascades plans; assess retention and non-destructive migration before changing.
- 2026_12_10_000001_apply_gym_brand_identity.php iterates every brand_settings row, overwrites brand name, logo, SEO and tokens even for custom domains. Release blocker for white label. Do not edit historical migrations blindly; determine deployed migration status, establish explicit default-vs-custom policy and fixture tests. No production action.
- /v1/admin/reset exists; review protection and destructive semantics before expanding roles. No exploitation or production request performed.
- Git clone in sandbox failed DNS; API reads worked. No local full checkout or independent current runtime test. Full controller/migration/index review and complete visual baseline remain pending.
