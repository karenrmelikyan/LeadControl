# Distribution contract testing — Task 004

## Task 006 LeadControl configuration tests

Before tests, run `php tests/contracts/reference-db-preflight.php .env.testing leadcontrol_test leadcontrol_test`. Then run `php vendor/bin/phpunit --configuration phpunit.xml --no-progress --do-not-cache-result`. Observed result: **19 tests, 150 assertions, passed**, including Task 005 regressions and Task 006 geography, category availability, Contractor control/audit, atomic coverage editing and rollback, policy versioning, tenant authorization, database integrity and management-screen rendering. The migration ran on `leadcontrol_test`; the same migration ran on separately verified `leadcontrol` development database. `php artisan view:cache` passed.

For a genuine MySQL coverage race, run `php tests/contracts/coverage-concurrency.php run` only after test-database preflight. The harness creates committed synthetic fixtures and two separate PHP/Laravel/MySQL worker processes. Both wait at a file barrier; the parent holds the shared Contractor row lock for 350 ms after releasing them. Bounded worker/barrier timeouts terminate stragglers. In both observed races, one worker created coverage and one was rejected; exactly one active coverage row and one audit row remained. One race used duplicate full-city writes, the other full-city versus district-specific writes. No deadlock or retry was observed. This proves these local MySQL interleavings, not future Lead eligibility or SWRR behavior.

## Task 005 LeadControl foundation tests

The new LeadControl implementation is tested separately from SPECIALIST source characterization. `tests/mysql-bootstrap.php` rejects any test target other than `leadcontrol_test` with dedicated user `leadcontrol_test` before Laravel loads. The Feature TestCase confirms the effective MySQL database. Run `php tests/contracts/reference-db-preflight.php .env.testing leadcontrol_test leadcontrol_test`, then `php vendor/bin/phpunit --configuration phpunit.xml --no-progress --do-not-cache-result`. The suite covers registration validation/hashing, login failure/success, logout, protected routes, password reset without real mail, atomic company and owner creation, multiple memberships, company switching, manipulated IDs, revoked membership, role separation and context cleanup. Actual full-suite result: **10 tests, 63 assertions, passed**, MySQL `leadcontrol_test`, 0 failed/skipped. `php artisan view:cache` also passed. No future tenant-owned data module is claimed isolated by these tests.

## Task 004.1 execution update

The previous blocker was environmental: Task 004 had no verified isolated MySQL database or disposable SPECIALIST copy. The owner authorized three dedicated local databases. MySQL 9.2.0, PHP 8.5.0 with PDO MySQL, Composer, and PHPUnit 12.5.23 are available. Dedicated users are restricted to `leadcontrol`, `leadcontrol_test`, and `leadcontrol_specialist_reference_test` respectively; credentials live only in ignored local environment files. The source checkout and its data were not modified.

`reference/specialist/` is an ignored disposable copy of the required source application, dependencies, and tests at inspected revision `6c574eaaa9389d7263c13edd1593848299a99d02` plus the four pre-existing working-tree differences documented below. Production env, records, logs, sessions, cache, and Git metadata were not copied. Bootstrap rejects any database/user other than the dedicated reference test pair before PHPUnit; TestCase checks the effective Laravel connection. HTTP stray requests are prohibited; cache/session are array, queue sync, mail array, and filesystem local. Before destructive runs, verify the target with `php probe-task0041.php '.env.testing' leadcontrol_specialist_reference_test leadcontrol_reference_test` using the separate local preflight script.

Executed from `reference/specialist/` after preflight:

| Command | Actual result |
| --- | --- |
| `php vendor/bin/phpunit --configuration phpunit.xml tests/Feature/BroadcastLifecycleTest.php --no-progress --do-not-cache-result` | 66 tests, 501 assertions, passed |
| `php vendor/bin/phpunit --configuration phpunit.xml tests/Feature/ServiceJobAnnulmentTest.php --no-progress --do-not-cache-result` | 9 tests, 75 assertions, passed |
| `php vendor/bin/phpunit --configuration phpunit.xml tests/Feature/DistributionCycleMigrationTest.php --no-progress --do-not-cache-result` | 3 tests, 28 assertions, passed |

The copied tests received MySQL-only harness adaptations, not production implementation changes: reset the dedicated test schema between cases, tolerate columns already present under MySQL DDL, use the current CategorySeeder label, replace one SQLite-only trigger assertion with an Eloquent exception hook to exercise transaction rollback without granting MySQL SUPER, and add a missing `categories.is_active` fixture column. The stale label assertion was an outdated test expectation relative to the inspected working tree. The first MySQL annulment run failed because that fixture column was missing; the corrected copied fixture passes.

An additional reference test, `test_reference_fixture_two_leads_preserves_swrr_sequence_and_state`, executed source `LeadDistributionService::buildSequence()` against synthetic `swrr-two-leads.json` on MySQL: first Lead order 101,102 with balances -1,1 and counts 1,0; second order 102,101 with balances 1,-1 and counts 1,1 (logical IDs mapped to inserted IDs). It passed with 11 assertions. This is a source observation, not LeadControl parity.

## Task 004.1 genuine MySQL concurrency results

The four required scenarios passed using `tests/contracts/reference-concurrency.php`, copied to the ignored `reference/specialist/concurrency.php` for execution. `tests/contracts/reference-db-preflight.php` verifies the dedicated database and scoped grant. Reproduction after restoring the isolated reference copy and local ignored credentials:

```text
cd reference/specialist
php ../../tests/contracts/reference-db-preflight.php .env.testing leadcontrol_specialist_reference_test leadcontrol_reference_test
php concurrency.php run
```

The harness checks the effective MySQL database and user again, recreates only the dedicated reference test schema, commits synthetic fixtures, then starts two independent PHP processes per case. Each worker has its own Laravel bootstrap, PDO connection and service transaction. Both wait at a file barrier; the parent locks the shared Lead or Master row with `FOR UPDATE`, releases both workers, confirms both reached the operation, holds the lock for 350 ms, then commits. Each worker is bounded by a 10-second barrier and 12-second execution timeout; the parent terminates stragglers. No Telegram HTTP request is allowed; the reservation case uses Masters without Telegram IDs. An Eloquent update observer in each worker counts the `broadcast_delivery_attempted_at: NULL -> value` transition. No source service was modified.

| Scenario | Worker outcomes | Persisted state / invariant |
| --- | --- | --- |
| Same Broadcast Lead acceptance | `accepted` / `taken_by_another`; both waited about 430–440 ms | One Lead owner, one accepted response, one acceptance weight event; no double assignment |
| Shared City/Category SWRR, two Leads | orders `[3,4]` and `[4,3]`; about 405–427 ms | Two state rows; balances `[1,-1]`, first-offer counts `[1,1]`; matches the allowed serial order for weights 2 and 1 |
| Same automatic weight key | both returned the same event ID; about 390–393 ms | Exactly one event row and Master weight 51 from 50 (+1 once) |
| Same Broadcast delivery reservation | both returned a response with reservation present; about 427–457 ms | Exactly one observed `NULL -> value` reservation write, persisted reservation present, `sent_at = NULL` (no Telegram ID, no external send) |

Observed lock contention was expected; no deadlock, timeout or retry was observed in this run. The process output alone is not used as proof: every scenario checks final persisted database state. No source defect was found in these four scenarios. The harness contains four passing concurrency checks (not PHPUnit assertions). Combined executed result: **79 passing PHPUnit tests, 615 assertions, plus 4 passing concurrent MySQL scenarios; 0 failed, 0 skipped.** This verifies the specified source invariants on this local MySQL run. It does not prove absence of all interleavings, network delivery exactly-once, LeadControl parity, or tenant isolation. Task 004.1's required local baseline is complete; Task 005 remains a separate task.

## Historical Task 004 safety gate (superseded for source execution by Task 004.1 above)

SPECIALIST is read-only. Its revision is `6c574eaaa9389d7263c13edd1593848299a99d02`; four pre-existing modified files are listed in DISTRIBUTION-CONTRACT.md. No source PHPUnit test was run: the source `phpunit.xml` uses in-memory SQLite, which cannot prove MySQL locking/constraint behavior, and no independent copy of the source application plus synthetic fixture database and external-service fakes was established inside LeadControl. Running PHPUnit in SPECIALIST could write its cache/logs or use local configuration, violating the task's strict source-preservation rule. A dedicated isolated MySQL instance was not available/verified. Thus **source characterization is code-inspected, not execution-verified**; concurrency is entirely unverified. This is a Task 005 readiness blocker, not a claimed pass.

LeadControl's `phpunit.xml` was inspected: testing sets SQLite `:memory:`, array cache/session/mail, sync queue, null broadcasting and an empty `DB_URL`; `.env.testing` and config cache are absent. These are safe defaults for later pure LeadControl tests, not sufficient to execute SPECIALIST code or prove MySQL concurrency. No external network request, message, migration, source write, or database write was performed. The JSON fixtures were syntax-checked locally; that only verifies fixture format, not behavioral correctness.

## Fixture and test organization

`tests/contracts/fixtures/swrr-two-leads.json` records deterministic IDs, weights, initial balances and two Lead sequences/state transitions manually traced from source. `personal-broadcast-boundaries.json` records timestamps and boundary expectations. `tenant-policy-target.json` is an approved future two-tenant contract, not a source-parity fixture. All use synthetic data and explicit provenance/status. No passing placeholder assertion or copy of the algorithm is included.

Future separation:

1. **Executed source characterization:** run selected existing SPECIALIST Feature tests in a disposable reference copy under LeadControl, synthetic database/config and fake Telegram; record source revision, exact test names, DB driver and outputs. Never execute from or write to the SPECIALIST checkout.
2. **Reference fixtures:** promote an analysis fixture to `observed` only after the corresponding source test writes/compares its actual state; retain differing observed results and investigate, never overwrite them with a newly invented algorithm.
3. **LeadControl parity:** feed equivalent fixtures into the future shared engine under default policy; compare ordered offers, cycles, weight events and rotation rows exactly.
4. **LeadControl extension contracts:** test isolation, policy versions, district intake and channel-neutral API separately from source parity. No LeadControl engine or tenants exist yet, so these are pending.

## Source tests inspected; execution status

`tests/Feature/BroadcastLifecycleTest.php` names cases for clamping/idempotency, delivered Personal TTL, non-expiring Broadcast, failed/uncertain at-most-once delivery, acceptance, not-agreed cycles and 29:59/30:00 boundary, actual-delta rollback, main/reserve rotation, City/District eligibility and Telegram message behavior. `tests/Feature/ServiceJobAnnulmentTest.php` names completed/diagnostic annulment and actual completion-delta compensation cases. `tests/Feature/DistributionCycleMigrationTest.php` names cycle-aware schema and pool-default cases. Their method inventory was inspected; individual assertions were **not exhaustively reviewed** and **0 tests were executed**. `BroadcastLifecycleTest.php` is modified in the checkout, so a future source baseline must record its diff/hash and choose an immutable snapshot before execution.

## Characterization matrix (all pending source execution)

| Group | Deterministic cases/expected observation | Source anchor |
| --- | --- | --- |
| Eligibility | active vs inactive; 1/0/100 weight; City/Category mismatch; enabled City matching/wrong/inactive District; disabled City null/historical District; enabled City null at low-level query; prior accepted-declined exclusion; empty set | `MasterEligibilityService::{query,forLead}`, `BroadcastLifecycleTest` district tests |
| SWRR | equal/unequal weights; null/older last-first timestamp and ID tie; two Leads' ordered sequence and persisted balances; main then reserve; City/Category independence; no District state dimension; add/deactivate/reactivate; manual weight/pool change; rollback on failed transaction; concurrent builds | `LeadDistributionService::buildSequence`, fixture `swrr-two-leads.json` |
| Personal | queued/active/unsent; successful/failed/uncertain send; `sent_at + 60s`; before/at/after expiry; one -3 event; next eligible offer; retry and repeated scheduler; recovery timestamp fence | `TelegramLeadMessageService::sendPersonalOffer`, `LeadDistributionService::expirePersonalOffer`, command |
| Broadcast | Personal exhaustion; both pools; separate response/new message/current cycle; reservation before send; confirmed/failed/uncertain delivery; no retry/no timeout; stale Personal callback; empty recipients; concurrent accept | `LeadDistributionService::startBroadcast`, `TelegramLeadMessageService::prepareBroadcastOffer`, acceptance service |
| Claim/contact | correct/wrong Master; current/stale cycle; sent/unsent; eligibility; exclusive simultaneous claim; repeated callback; canceled competitors; initial text without phone; post-commit owner-only contact; failed Telegram edit | `LeadOfferAcceptanceService::accept`, `TelegramWebhookController::handleDistributedLeadAcceptance`, `TelegramLeadMessageService::updateAcceptedOffer` |
| Refusal | 29:59, exactly 30:00, after; eligible alternative/no alternative; repeat cycles; duplicate; actual-delta rollback after manual edit and at weight 100 | `LeadDistributionService::rejectAcceptedLead`, `MasterWeightService::revertOfferAcceptance` |
| Work/weight | first/repeated completed; diagnostic terminal no bonus; declined terminal; 99/100 clamp, near-zero expiry; completion annulment/re-completion; duplicate key and transaction rollback | `ServiceJobController::closeServiceJob`, `ServiceJobAnnulmentTest`, `MasterWeightService` |

Some requirements above may expose source gaps. In particular Personal delivery retry does not revalidate eligibility at the send boundary, and legacy Telegram callbacks need a separate characterization. Mark failures/discrepancies explicitly rather than changing the reference contract to make a test pass.

## Two-tenant and policy target matrix (pending LeadControl implementation)

Create synthetic tenants A/B with the same local City/Category/District/Contractor/Lead IDs and distinct policy versions. Assert isolation of contractor/client/geography/category/coverage, Lead/Offer/cycle/SWRR/weight/Work, scheduler queries, cache and lock namespaces, channel identities and API authorization. Adversarial requests must reject cross-tenant offer acceptance/contact retrieval/assignment/foreign geography/event context and missing tenant context. Duplicate external identifiers may coexist across tenants but not violate scoped idempotency.

For configurable policy, compare default settings to executed source fixtures. Vary Personal TTL, cutoff and deltas per tenant; change tenant policy after Lead creation; verify only new Leads use the new version, while old Lead retries/reopen and delayed Work completion use the old version. Manual weight, activity and coverage stay live; materialized sequence stays ordered. Verify actual-delta rollback. Ordinary subscription expiration rejects new intake and independent distribution but allows already initiated Lead progression and authorized history. These are approved *target* scenarios, never SPECIALIST observations.

## Isolated MySQL execution plan (not performed)

Before any future run: provision a disposable MySQL database/container under an explicitly named test resource; copy only needed source files/migrations/tests into a temporary LeadControl-owned reference harness (not production `.env`, data, credentials or Git metadata); force a dedicated DB URL, array cache/session, sync queue, fake mail/Telegram/http, disabled real webhooks; print only nonsecret effective driver/database identity and abort unless it matches the disposable resource. Use two independent DB connections/processes and barriers for simultaneous claims, sequence creation, Broadcast reservations, coverage updates and event-key races. Assert exactly one claim/attempt/event and no lost rotation. Tear down only the explicitly verified disposable resource. SQLite can validate pure ordering but never establish MySQL row-lock parity. Do not run this plan until the safe harness and resource are independently verified.

## Counts and limitations

Executed behavioral tests: 0 passed, 0 failed. Skipped by safety gate: all inspected source Feature tests (not invoked). Pending: every fixture-to-source/LeadControl parity case, two-tenant and policy cases, and all MySQL concurrency cases. JSON syntax checks are not behavioral tests. No parity or tenant isolation is claimed. Task 005 should not migrate the engine until a source-executed baseline and isolated MySQL concurrency suite are available.
