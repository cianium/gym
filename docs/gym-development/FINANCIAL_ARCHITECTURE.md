# Financial architecture — preliminary design, not implemented
Current GYM has Toman integer product/order prices and payment transactions/events; preserve historical values and API compatibility. New ledger would store canonical integer IRR with explicit currency; convert Toman ×10 exactly once at boundary with overflow/precision validation. Never use floats for money. No schema migration yet.
## Candidate evaluation (2026-12-17)
Eloquent IFRS upstream composer.json declares MIT, PHP ^8.2 and Illuminate 11/12/13; candidate for single double-entry ledger, verify tagged version, migrations, concurrent posting and reversals. https://github.com/ekmungai/eloquent-ifrs/blob/master/composer.json
Laravel Wallet upstream compatibility table lists Laravel 13 support in 12.x, MIT; do not install independent balance engine without atomic ledger integration. https://github.com/bavix/laravel-wallet
Brick Money PHP 8.2+ exact arithmetic candidate; verify minor unit handling and pinned license/version. https://github.com/brick/money
InvoicePlane and ERPNext remain behavioral references pending license and architecture review; do not deploy separate ERP services. No engine selected or imported yet; final selection requires sandbox proof and qualified accounting review.
## Proposed financial event mapping (illustrative, not statutory advice)
|Event|Debit|Credit|Idempotency / condition|
|---|---|---|---|
|Wallet top-up confirmed|Bank/clearing|Member wallet liability|Verified gateway reference, unique event|
|Membership billed|Receivable or wallet liability|Deferred membership income or revenue per approved policy|Invoice and contract version|
|Membership revenue earned|Deferred membership income|Membership revenue|Recognition period and policy|
|POS sale paid from wallet|Member wallet liability|Sales revenue / applicable tax payable|Order ID, posting key|
|Inventory sold|Cost of goods sold|Inventory|Inventory movement ID|
|Coach booking paid|Bank/clearing or wallet liability|Deferred service income or revenue per policy|Booking/payment ID|
|Coach commission earned|Commission expense or settlement account|Coach payable|Contract version + service event|
|Coach settlement|Coach payable|Bank/cash|Approved payout reference|
|Operating expense paid|Expense or asset|Cash/bank|Expense document|
|Refund|Reverse original liability/revenue/tax as applicable|Bank or wallet liability|Original posting reference, refund event|
|Adjustment|Appropriate account|Appropriate offset|Approved corrective journal, no mutation|
All postings balanced, atomic, immutable after finalization. Unique event key, verified callback, reconciliation, authorization, integer bounds, no negative wallet by default, no user transfers by default. Wallet displayed balance derived from ledger or atomically reconciled projection. Existing orders and payment state unchanged; map actual service code and backfill/reconcile before activation. Financial tests include repeated callbacks, concurrent debits, cancellation, refund, currency conversion, rounding and branch reports. No assertion of tax or IFRS compliance.
