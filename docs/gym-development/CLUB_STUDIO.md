# GYM club studio

Run Laravel migrations before deploying the new views. Back up the database first. Rolling back the club migration drops the three new tables, including the journal. Keep the tables when reverting application code.

## Coach
Open /coach/studio from /coach/athletes. The existing admin session requires TOTP and password rotation clearance. Each admin manages their own clubs. The athlete selector uses the existing admin athlete registry. A performance report includes only plans assigned to this coach and counts sets only after completion. Training plans have no club foreign key. Metrics therefore span the coach's roster independently of the selected club.

## Membership
Enter the initial term with an inclusive start date, day count and fee in whole toman. A renewal creates a separate term. The suggested start is the later of today and the day after expiry. Opening and closing admissions does not cancel existing terms. Date status and receivables are independent. Athletes see only their own terms at /athlete/memberships.

## Manual finance
Payments and refunds record transfers already made outside this module. There is no automatic card debit, refund, tax assessment or revenue recognition. An issue debits receivables and credits membership billed. A receipt debits cash and credits receivables. Refunds reverse the latter. Cancel a term only after returning all net payments. Expenses debit expenses and credit cash. A correction reverses an expense once. One row contains both accounts and a single positive IRR amount. Do not mix the club ledger with shop orders. A club row lock serializes submissions. Each form contains a one-use event UUID. Check history before manually submitting another receipt.

The dashboard shows lifetime totals. Journal filters use server dates including both bounds. CSV exports use integer IRR, omit free-text memos and are restricted to the club owner.

## Operations and permissions
Run the club operations migration before enabling the new routes. Keep all financial, pass and visit tables during any code rollback. Use /coach/team as a club owner with TOTP. Delegates sign in with verified athlete accounts. Grant or remove attendance and nutrition separately. Removing both revokes team access without deleting the account. A delegate receives no management or money permissions. A club's nutrition editors share that club's meal plans. Publishing another plan for the same term and date replaces the visible plan.

Members use /athlete/memberships for visits, published meals, wallet history and tuition. A pass expires after 90 seconds and works once for the current term. Admission checks membership dates, not payment status. Camera scanning uses a secure context and native BarcodeDetector when available. Numeric entry is always available. Close an open visit from the attendance list.

## Online settlement
The existing Zarinpal driver uses the platform merchant. All clubs share this merchant. No external payout to club owners is implemented. Set the canonical HTTPS APP_URL and ZARINPAL_MERCHANT_ID for a real deployment. PAYMENT_SANDBOX disables live membership requests. CI uses mocked upstream HTTP only. Keep the callback path /athlete/membership-payment/{id} reachable by GET and preserve Authority and Status. An initiated or pending transaction can be checked again by its owner. A positive return string alone never proves payment.

Amounts are converted from whole toman to IRR. Each successful verification credits cash against a member wallet liability in the same club. Tuition additionally debits the wallet against the outstanding receivable. Excess stays in that wallet. Manual refunds represent external cash outflow. There is no automatic card refund, transfer between members or withdrawal. Keep payment references unique and investigate duplicates before any manual adjustment. Never replace a pending verification with a second manual receipt.
