# Source provenance — intake only
8 ZIP archives inventoried read-only (no upstream code executed/copied). Git archive comment SHAs are snapshot identifiers, not independently verified signatures.
|Archive|Files|SHA-256|Snapshot decision|
|---|---:|---|---|
|ARASH_FITNESS_2_3_2_GITHUB_READY.zip|164|a3652907df03c095ec19a2efac8312a4a0f13d144808cfa315a7534be36b78f9|Legacy compiled Laravel baseline only|
|ARASH_FITNESS_RELEASE_AUDIT_PATCH_2026-11-09.zip|5973|0ed5a9bfe091d9a52252cd8e3903af50e2236daf6590ec92de712332717ee6ac|Legacy review incl vendor; no wholesale import|
|ARASH_FITNESS_SECURE_CHECKOUT_2_3_2_STAGING_2026-11-10.zip|6031|55bcbfdaf18b8b8a86ebb2c352706c021070ddc013e66752cacb3bfa530840be|Legacy checkout reference|
|arash-athletic-luxury-nov-15-2026-6-12-18-pm.zip|157|5fb78c69af11cae6b01bfcb876e68a7baca6d1bb89d393c4e45241ec451bd96e|Editable React/Vite 2.2 source candidate, 21 TSX/9 TS; nested archives not fully audited|
|GymMane-main.zip|2075|92ad2077b7db3a31b3705b6f08ba14b1af02d280006e0ad2b769676280dadd70|363ff5e5a56169bdf5335bb75b16c151aa69258f GPLv3, Flutter 2.7.0+18; independent behavioral design only; 114 Dart test files present, not executed|
|filamentphp__filament.zip|7400|313458eeb241d82940f48c9e260295cd254f06efd107706e2b97e703305777e6|6bcc4cdfbe2e9f025b5a9aea4f20bc1a11151380 MIT; evaluate Composer compatibility, no vendor copy|
|workout-lol__workout-lol.zip|92|a8b0a16aabb8bd39eb645a335415d8cb44ac0a9857e71775be2a32b6a9470b22|c9aef43fbc151f854c6804df5dcdc09bc6158915 MIT, Next/MongoDB; design reference, no Mongo runtime|
|yuhonas__free-exercise-db.zip|2672|31ae8bb4951765e0e0c6dddd902c1511011daf7c7186cf6ed3396b4f59efbacb|1932bd844ae839ec2d9bcdc95be43f49636ee0d4 Unlicense; 880 records/880 unique IDs in dist JSON. Images require separate provenance review (upstream wrkout/exercises.json).|
SOURCES.txt lists Filament, Workout.lol, Free Exercise DB and requires rights review.
Pending independent repository inspection: LaraGym, NafMKD gym-management, wger, Open Food Facts, Eloquent IFRS, Laravel Wallet, Brick Money, InvoicePlane, ERPNext, Spatie Permission/Activitylog/Backup, ZXing Browser, Dexie, LibOSDP, PyZK, Cal.diy, Medusa, Chatwoot, Umami. No versions/licenses assumed for these; no integration approved. Verify upstream maintenance, source/asset rights, dependency advisories, compatibility, resource cost and commit before importing.

## First approved data import — 2026-12-17
Free Exercise DB, commit 1932bd844ae839ec2d9bcdc95be43f49636ee0d4, source dist/exercises.json Git blob 475e86e10d37e824970efe31731f8727c742e776; SHA-256 of local archive member 213242e1b38e1f4519e1b65824c8af1a188e19693477fdfced65e063c4fb1069. Archive blob and connector blob matched. Imported all 880 unique records, factual identifiers/names/classifications/muscle fields only; no instructions, image paths, photos or other code. Source README describes public-domain dataset; upstream wrkout/exercises.json README also describes public-domain dataset and repository metadata reports Unlicense. Retain upstream notice; media and text remain gated. New implementation independently written in Laravel.

## Coach movement illustrations, 2026-12-26
Same pinned Free Exercise DB archive as above. Its README explicitly describes the open public domain dataset and imagery sourced from wrkout/exercises.json. See the retained LICENSE.md. For 873 IDs, the two JPEGs at exercises/{id}/{0,1}.jpg were resized within 360x300, stripped of metadata and embedded as WebP in self-contained SVGs. No third-party requests. No instruction text imported. Individual releases for photographed people are not supplied. Keep media in the coach workflow and review rights before commercial publication.
Seven IDs with no source photos use original schematic diagrams (Burpees, Fan Bike, Jumping Jacks, three kettlebell movements and Shadow Boxing). The body map is original and schematic. No production deployment.
