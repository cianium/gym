# GYM club studio

Run Laravel migrations before deploying the new views. Back up the database first. Rolling back the club migration drops the three new tables, including the journal. Keep the tables when reverting application code.

## Coach
Open /coach/studio from /coach/athletes. The existing admin session requires TOTP and password rotation clearance. Each admin manages their own clubs. The athlete selector uses the existing admin athlete registry. A performance report includes only plans assigned to this coach and counts sets only after completion. Training plans have no club foreign key. Metrics therefore span the coach's roster independently of the selected club.

## Membership
Enter the initial term with an inclusive start date, day count and fee in whole toman. A renewal creates a separate term. The suggested start is the later of today and the day after expiry. Opening and closing admissions does not cancel existing terms. Date status and receivables are independent. Athletes see only their own terms at /athlete/memberships.

## Manual finance
Payments and refunds record transfers already made outside this module. There is no automatic card debit, refund, tax assessment or revenue recognition. An issue debits receivables and credits membership billed. A receipt debits cash and credits receivables. Refunds reverse the latter. Cancel a term only after returning all net payments. Expenses debit expenses and credit cash. A correction reverses an expense once. One row contains both accounts and a single positive IRR amount. Do not mix the club ledger with shop orders. A club row lock serializes submissions. Each form contains a one-use event UUID. Check history before manually submitting another receipt.

The dashboard shows lifetime totals. Journal filters use server dates including both bounds. CSV exports use integer IRR, omit free-text memos and are restricted to the club owner.
