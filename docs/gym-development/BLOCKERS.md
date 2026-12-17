# Open blockers
B01 Full Git checkout unavailable in sandbox (DNS); API inspection available. Need isolated checkout and dependency install to rerun application tests, inspect history and visual parity.
B02 Editable frontend recovered as candidates only; current build not reproducible from editable source on Developer.
B03 White-label branding migration overwrites custom brand rows; deployment/migration history and fixture regression required before fix/release.
B04 Role model single admin and single coach configuration; establish scoped authorization without auth regressions.
B05 External source license/asset/security review incomplete; no import.
B06 Production health/version, actual resource measurements, restore drill, licensed payment/hardware providers not verified. Do not touch production.
B07 Comprehensive competitor research and atomic feature matrix pending.

## Update: 2026-12-17
B03 mitigation coded for future execution of the unapplied brand migration; only exact legacy default, single row. Applied installations cannot be repaired automatically; review backup and migration history. MySQL fixture gate pending.
B08 P0 dependency security: run 49925459894 failed audit with 33 advisories across nine packages. Candidate-resolution job added, locked audit remains mandatory. Lock is not updated until reviewed, audited and committed.

B08 remediation candidate applied to Developer lock: 25 updates; candidate audit passed. Remains open until full locked CI including MySQL and browser is green.

B08 verified resolved for lock commit 0b4a91afee35f6b4e3459647e4e8514e97e07496; all three CI jobs passed. Recheck at current HEAD.
B09 Demo reset previously relied only on non-production environment, and seeder could overwrite purchased seed-ID product. Mitigation coded: explicit opt-in, allowlisted environments, firstOrCreate; runtime regression pending CI.
B02 archive and FTA candidate contain legacy/demo API contracts; no source swap until parity and reproducible build verified.
