# Test evidence
Existing Developer SHA 80297c67a1bc0f538c48462ff22614fd38672625: GitHub Actions push run 48497172650 reported success in laravel and browser-preview. All returned steps successful including Composer install/audit, PHP/JS syntax, admin responsive/workflow, brand integrity, static and route security checks, checkout, MySQL feature/concurrency, Playwright static preview at mobile/desktop. This is historical CI evidence, not a new local execution or production E2E. See https://github.com/cianium/gym/actions/runs/48497172650 .
New read-only inventory script: local synthetic temporary Git repo unittest executed 2026-12-17: 1 test passed; checked committed-only behavior, excluded .d.ts and untracked .env, classification, invalid ref. No actual application test rerun in sandbox (GitHub DNS failure, no Composer executable). New commit CI pending; inspect run before declaring pass.

## Run 49925459894
Browser-preview success; Laravel job failed at Composer audit (33 advisories / 9 packages); subsequent PHP/MySQL steps skipped. https://github.com/cianium/gym/actions/runs/49925459894 . Local PHP 8.4 classification test: 17 cases passed (same matcher and fixture logic; standalone require path adapted for sandbox). New database integration tests not executed locally. New CI pending.

## Run 49942595128 candidate evidence
Standalone white-label guard and inventory tests passed in CI. Original Laravel job still failed old locked audit. Dependency candidate job passed Composer resolution, audit (zero advisories), validation and export. Candidate digest verified. Full tests of refreshed lock pending.

## Verified lock commit 0b4a91afee35f6b4e3459647e4e8514e97e07496
CI run https://github.com/cianium/gym/actions/runs/49942925835: all 3 jobs success. Laravel job 153935299427 reported OK (56 tests, 365 assertions), with Composer audit, JS/PHP syntax, route security, checkout, static regression and white-label classification tests successful. Browser-preview job success. This is CI evidence, not production E2E. Subsequent demo reset patch has new regression assertions and awaits CI.

CI 50062378346 candidate job 154336248977 reported one advisory on Guzzle, resolved to 7.19.1, audit zero. Candidate SHA256 matched 545ac7fb09ed3467eed7cc469d7b828004d964636c4fc7bf6ba916ff5d1ab873. New catalogue and plan editor tests added; verify new HEAD CI.
