# Handoff — PHASE 00
Baseline Developer 80297c67a1bc0f538c48462ff22614fd38672625, tree ac10d5e75137393be194ddd9abe36c2ae52bfc34; main f6f1af3ac614e0bee9ec0acef6771b3611dfdf10. This handoff is committed together with audit docs and a read-only inventory helper. Resolve current HEAD from Git, do not invent SHA. No existing product source modified, no release, no data change.
Next: get isolated checkout of current Developer, run python3 docs/gym-development/tools/baseline_inventory.py --ref HEAD and python3 -m unittest discover -s docs/gym-development/tools -p 'test_*.py'; rerun existing CI suite with disposable MySQL, retrieve logs. Compare FTA integration web-original and archived Vite source against current API/visual behavior; inspect PR #9 and #2 before choosing changes. Finish controller/policy/migration audit, source due diligence, competitor matrix, weighted acceptance. Resolve white-label migration risk without altering applied customer data. Phase 01 only after essential Phase 00 gates. NO-GO release. Do not merge main.

## Follow-up checkpoint
Prior HEAD 8bf81adb70a5fb2da8c3ec9e7cb8a4d4d28de998. Resolve new HEAD from Git. Read CI dependency-candidate output/artifact; if successful, verify digest, review lock diff and commit only the audited lock to Developer, rerun full CI. Never disable audit. Verify new white-label fixture tests on disposable MySQL. Applied brand migration history remains unknown; do not re-run or repair production. Continue frontend recovery, role scoping and full audit after P0 gates. NO-GO.

## Dependency lock checkpoint
Candidate source run 49942595128 job 153934172026; audited lock digest 70593a62d66b91bbeec0c1138bfd5cc6d7e71947a309664c5f514069314b5179; 25 updates only. New HEAD resolves via Git. Check full CI on lock commit; review failures before further feature development. Preserve main/VPS/production.

## Security baseline checkpoint
Full CI 49942925835 for 0b4a91afee35f6b4e3459647e4e8514e97e07496 completed successfully: 56 PHPUnit tests/365 assertions, all 3 jobs green; locked Composer audit clean. New patch adds explicit demo reset opt-in, preserves purchased products with seed IDs, and records frontend recovery findings. Check CI for the new HEAD before treating it as verified. PHASE 00 still open: no production changes; finish source parity, full authorization/schema review, market and dependency provenance, and weighted criteria. See FRONTEND_RECOVERY.md and FINANCIAL_ARCHITECTURE.md.

## Exercise catalogue increment
First external data import is metadata-only (880 records). New route /coach/exercises and /api/v1/admin/exercises; protected with existing admin TOTP policy. Verify full CI on new HEAD. Next integrate stable exercise IDs into the existing training plan editor without breaking legacy free-text plans; review images and instruction rights, localize names, then organization/RBAC, plans and financial foundation. No deploy or main merge.

## Linked plan checkpoint
Catalogue IDs are optional, validated server-side and saved in existing JSON sessions; no schema or legacy free-text plan change. Guzzle candidate lock applied from verified CI. Next validate new CI, then exercise localization/media, recover original frontend source incrementally and organization/role foundation. No production operations.
