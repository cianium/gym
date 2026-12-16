# Feature matrix — initial domain-level baseline (not exhaustive)
Status Existing means code presence only, Partial means limited evidence/scope, Planned means requested; all acceptance pending unless explicit evidence. Source commit D = 80297c67a1bc0f538c48462ff22614fd38672625. External commits in SOURCE_PROVENANCE. Complexity H/M/L provisional; dependencies and acceptance are gates. Competitor references are research leads unless MARKET_RESEARCH verifies them.
|Feature ID|Domain|Feature|Current Status|Competitor Reference|Source Repository|Source Commit|License|Business Value|Complexity|Dependencies|Priority|Implementation Method|Acceptance Criteria|Test Evidence|Final Status|
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
|CORE-01|Core|OTP/TOTP and license entry|Existing|—|GYM|D|Proprietary|High|M|users|P0|Preserve|Existing and new athlete; admin TOTP; no auth bypass|CI baseline success|Partial|
|CORE-02|Core|Editable frontend|Partial|—|GYM FTA|da8ebbd9d8de4b113d1184593d3148bba86884a7|Proprietary pending ownership check|High|H|API parity|P0|Recover incrementally|Reproducible build and visual parity|Tree inspection only|Blocked|
|CORE-03|Core|White label & RBAC|Partial|Gymova|GYM|D|Proprietary|High|H|identity|P0|Extend|Custom brands preserved; branch and record scope|Code review only|Blocked|
|BIZ-01|Club|Member registration/profile|Partial|Gymona|GYM|D|Proprietary|High|M|identity|P1|Extend|Registration, branch, export/import validation|Routes present|Partial|
|BIZ-02|Club|Membership, renewal and attendance|Planned|Pakoob|LaraGym|Pending|Pending|High|H|BIZ-01, finance|P1|Independent|No duplicated sessions; valid renewal|None|Planned|
|BIZ-03|Coach|Public profile, assignments|Partial|Gymova|GYM|D|Proprietary|High|H|CORE-03|P1|Extend|Multiple coaches, scoped assignments|Singleton observed|Partial|
|BIZ-04|Club|Branches, staff, payroll, equipment|Planned|Gymona|Gym Management|Pending|Pending|High|H|CORE-03, finance|P3|Independent|Scoped branch and historical contracts|None|Planned|
|FIN-01|Finance|Payment, order, checkout|Existing|Gymdesk|GYM|D|Proprietary|High|H|gateway|P0|Preserve|Verified callbacks and ownership|CI checkout/MySQL success|Partial|
|FIN-02|Finance|Double entry, reconciliation, wallet|Planned|Pakoob|Eloquent IFRS/Brick Money|Pending|Pending|High|H|event mapping|P1|Evaluate|Balanced, atomic, replay/concurrency safe|None|Planned|
|FIN-03|Finance|POS, inventory, commissions|Planned|Pakoob|ERPNext/InvoicePlane|Pending|Pending|High|H|FIN-02|P2|Independent|Shift reconciliation and immutable history|None|Planned|
|COACH-01|Coaching|Training plans/progress|Existing|Trainerize|GYM|D|Proprietary|High|H|identity|P1|Extend|Scoped coach and athlete; version plans|Routes/migration, CI success|Partial|
|COACH-02|Coaching|Exercise library/body map|Planned|MuscleWiki|Free Exercise DB|1932bd844ae839ec2d9bcdc95be43f49636ee0d4|Unlicense claim; asset review pending|High|H|provenance|P2|Validated import + independent UI|Unique IDs, licensed assets|880 unique IDs offline|Planned|
|COACH-03|Coaching|Live workout/records/offline|Planned|Hevy|GymMane|363ff5e5a56169bdf5335bb75b16c151aa69258f|GPL-3.0|High|H|COACH-01/02|P2|Independent|Resume offline and idempotent sync|None|Planned|
|ATH-01|Athlete|Nutrition/recovery/progress photos|Planned|MyFitnessPal|wger/Open Food Facts|Pending|Pending|High|H|consent, nutrition data|P2|Independent|Private access, reliable values|None|Planned|
|ATH-02|Athlete|Gamification|Planned|Hevy|GymMane|363ff5e5a56169bdf5335bb75b16c151aa69258f|GPL-3.0|Medium|M|verified events|P3|Independent|No excess exercise incentive|None|Planned|
|COM-01|Commerce|Products, digital files, Explore/Reels|Existing|Pakoob|GYM|D|Proprietary|High|H|auth, orders|P0|Preserve|Content and entitlements retained|Routes/CI success|Partial|
|CRM-01|CRM|Consultation, booking, messages|Existing|Trainerize|GYM|D|Proprietary|High|H|identity|P2|Extend|Capacity/ownership/consent|Routes/CI success|Partial|
|CRM-02|CRM|Campaign, lead conversion, loyalty|Partial|Pakoob|GYM|D|Proprietary|Medium|M|members/consent|P3|Extend|Opt-out, attribution|Lead routes only|Partial|
|SMART-01|Access|Smart ID, QR, entry and lockers|Planned|Pakoob|ZXing/LibOSDP/PyZK|Pending|Pending|High|H|membership, simulator|P2|Independent adapters|Replay/offline/safe egress|None|Planned|
|AI-01|Intelligence|Manager/coach/athlete AI|Planned|Trainerize|Independent|N/A|N/A|Medium|H|provider, privacy, analytics|P4|Independent|Scoped data, human approval|None|Planned|
|OPS-01|Ops|Backup, restore, monitoring|Partial|—|GYM|D|Proprietary|High|H|deployment|P0|Extend|Restore drill, resource measurement|Routes/CI only|Partial|
|OPS-02|Ops|SHAYRAN licensing integration|Planned|—|Independent|N/A|N/A|High|H|entitlements|P4|Independent|Secure API, no changes to SHAYRAN|None|Planned|
Expand into atomic acceptance criteria covering every master requirement before weighted completion calculation.
