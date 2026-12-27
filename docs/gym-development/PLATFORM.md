# GYM platform operations

## Deployment
Back up the database including gym_clubs and run the Laravel migrations before routing traffic to the new version. The migration adds columns and tables and marks existing clubs legacy. Do not drop the new tables when reverting application code.

Set GYM_SUPER_ADMIN_IDS to a comma-separated list of verified administrator database IDs selected by the operator. Keep it empty until identities have been checked. Refresh Laravel's configuration cache after changing any variable. The admin role, valid TOTP proof, password gate and explicit ID are all required at /admin/platform. No first-user fallback. Existing admin invitation keys are independent.

## Licensing
With the allowlist configured, new clubs start pending. Otherwise they retain the legacy behavior. Existing legacy clubs can be activated individually. The last day of validity is inclusive in application time. Extension adds to remaining days or starts today if expired. Re-issuance sets a new end date. A revision prevents overwriting another operator's change. Only the platform administrator can restore suspended or revoked licenses. The audit trail retains the actor, previous values, new values, reason and timestamp.

Restricted clubs keep read access, checkout from an existing visit, refunds, corrections, team revocation, withdrawal of meal plans and reconciliation of existing online payments. New admissions, QR passes, grants, charges, expenses, payments, brand updates and meal publishing require an active or legacy license. Unrelated storefront and standalone coach functions are unaffected.

## Brand and messaging
Use /coach/studio to set the club name, accent stripe and public raster logo. The brand is shown on the studio, team and membership views. A logo must be a non-sensitive JPEG, WebP or PNG up to 512 KiB and 1600 pixels per side. The configured display name does not rename the legal record.

Run Laravel schedule:run every minute. Reminders are generated at 09:00 Asia/Tehran for memberships and licenses ending within seven days. The inbox at /notifications is recipient-scoped. The platform operator can send an in-app notice to a club owner. To enable transactional SMS configure GYM_CLUB_SMS_TOKEN, GYM_CLUB_SMS_BODY_ID and GYM_CLUB_SMS_ENABLED=true after approving the provider template. The two template arguments are the notice reference (GYM-number) and event topic. Only verified recipients opting in on the same number can receive SMS. Earlier notices are not sent retroactively. Dispatch checks every five minutes and sends at most twenty per run. A receipt means provider acceptance, not delivery. Never automatically resend unknown outcomes. Check provider records first. Rejected notices can be retried by a platform admin. No tokens or recipient numbers appear in dashboard reports.

The financial overview uses the club journal only. Wallet allocation does not increase cash receipts a second time. Shop sales are excluded.
