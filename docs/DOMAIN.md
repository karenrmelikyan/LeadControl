# LeadControl domain architecture — Tasks 003–004

## Task 006 implemented configuration

The shared `countries` reference contains 249 ISO 3166-1 alpha-2 entries. Each Company owns its Cities, Districts, Categories, City-Category availability, Contractors, normalized coverage and distribution policy versions. City and Category slugs are unique only within a Company. A District belongs to one Company City. Contractor identity is separate from User and CompanyMembership; no Telegram identity is required. Active/available flags, main/reserve pool and weight 0–100 are manually controlled by the owner with an audit row per changed field. Coverage combines the exact Company, Contractor, City and available Category; null District means full-city coverage. Active full-city and district-specific rows cannot coexist for the same Contractor/City/Category. Disabling district mode preserves Districts and coverage; future citywide eligibility must ignore District selection while mode is off. Deactivation preserves configuration/history but must exclude inactive entities from future eligibility. No eligibility engine or Lead intake exists yet.

Policy versions contain source-equivalent defaults: 60-second Personal TTL, 30-minute reopening cutoff, initial weight 100, accepted +1, delivered Personal expiry -3, first completed work +2. Updating settings inserts a new immutable version and changes the Company pointer. No Lead currently references a version.

Task 005 implementation note: global `User` identity, `Company`, and `CompanyMembership` are now persisted. Company creation atomically creates its active owner membership. A user can have multiple active memberships with independent roles. Contractors remain unimplemented and are not administrative users. The later domain modules and diagrams below remain architecture only.

**Status:** Task 005 identity/company foundation is implemented. Detailed schema, value ranges and generic outcome taxonomy for later operational modules remain subject to review. No distribution logic exists yet. The SPECIALIST source is the behavioral reference; see DISTRIBUTION-CONTRACT.md and TESTING.md.

## Modules and ownership

- **Platform identity:** global users, platform administrators, tenant memberships, subscription entitlements. A user may join multiple tenants. Membership belongs to exactly one tenant. Minimal roles: owner (company settings, members, contractors, distribution policy), manager (daily leads/contractors), viewer (read-only). No generic permission engine in the first release. Contractors are distinct tenant records and gain no admin access by default. A future contractor portal would require a separately authorized identity link.
- **Tenant configuration:** tenant profile, cities, districts, categories, category availability per city, contractor coverage, distribution policy. Country is a shared ISO reference; tenant cities are not globally unique. Country, locale, timezone, and currency are separate settings, not inferred from one another.
- **Intake:** clients, leads, widgets, API/integration credentials. Every source enters one validated lead-creation boundary. No client-supplied tenant ID is authoritative.
- **Distribution:** one shared engine reading an immutable algorithm and tenant policy; tenant-scoped eligibility, Personal offers, Broadcast offers, SWRR state, weight history and lead lifecycle events.
- **Delivery:** channel-neutral offer/outcome contract. Telegram is an adapter. A delivered offer, accepted callback and customer-contact disclosure are separate concerns.
- **Work outcomes:** mandatory basic final outcome recording in the MVP, separate from Lead acceptance and optional financial accounting. Repair prices and warranty are not core.
- **Billing:** platform module controlling entitlements at request/intake boundaries, never changing an in-flight distribution decision.

## Relationships

```mermaid
erDiagram
    USER ||--o{ TENANT_MEMBERSHIP : joins
    TENANT ||--o{ TENANT_MEMBERSHIP : owns
    TENANT ||--o{ CITY : operates
    COUNTRY ||--o{ CITY : identifies
    CITY ||--o{ DISTRICT : contains
    TENANT ||--o{ CATEGORY : defines
    CATEGORY ||--o{ CITY_CATEGORY : available
    CITY ||--o{ CITY_CATEGORY : offers
    TENANT ||--o{ CONTRACTOR : engages
    CONTRACTOR ||--o{ CONTRACTOR_COVERAGE : serves
    CITY_CATEGORY ||--o{ CONTRACTOR_COVERAGE : scopes
    DISTRICT o|--o{ CONTRACTOR_COVERAGE : limits
    TENANT ||--o{ CLIENT : owns
    CLIENT o|--o{ LEAD : requests
    CITY_CATEGORY ||--o{ LEAD : classifies
    DISTRICT o|--o{ LEAD : locates
    LEAD ||--o{ LEAD_OFFER : distributes
    CONTRACTOR ||--o{ LEAD_OFFER : receives
    CONTRACTOR ||--o{ DISTRIBUTION_STATE : rotates
    CONTRACTOR ||--o{ WEIGHT_CHANGE : changes
    TENANT ||--o{ WIDGET : publishes
    TENANT ||--o{ TENANT_SUBSCRIPTION : subscribes
```

All tenant-owned edges must use matching tenant IDs. The ERD is conceptual; DATABASE.md specifies proposed keys and ownership.

## Coverage and eligibility

Use one contractor coverage relation keyed by tenant, contractor, city, category, and optional district. A null district row means entire-city coverage for that category; non-null rows mean selected-district coverage. Prohibit mixing null and non-null rows for the same contractor/city/category through the write boundary and a transactional lock; verify district belongs to city and city/category is active. This replaces separate city_master, master_categories and master_category_district for new data, avoiding contradictory global category membership. It is a *proposed adaptation*, not a claim that SPECIALIST already stores full-city rows.

For a lead in a city with district filtering disabled, ignore its district (including historical values) and use City+Category eligibility across the entire city, matching SPECIALIST behavior. For enabled filtering, intake requires an active, tenant-owned district supplied by the customer or an authoritative preset; eligibility requires matching active district coverage. Entire-city coverage qualifies for every active district. Never turn a missing district into a citywide distribution in an enabled city. SPECIALIST's low-level `query(city,category,null)` omits a district filter; that method is not the safe public-intake contract.

Eligibility requires active tenant, city, city-category and contractor, positive contractor weight, available contractor, matching coverage, and no prior accepted-then-declined response for that lead. Ordinary subscription expiration prevents new intake and independent distribution but allows already initiated Lead processing to finish; security suspension is a distinct policy requiring later definition. Temporary availability is a proposed additional gate; default is available to preserve equivalent SPECIALIST input. Changing availability after sequence creation must recheck eligibility before delivery/acceptance without rebuilding past offers or resetting SWRR.

## Separate lifecycles

```mermaid
stateDiagram-v2
    [*] --> new: lead created
    new --> claimed: current offer accepted
    new --> unassigned: no eligible contractor at initial start
    claimed --> new: not agreed before cutoff and another eligible contractor
    claimed --> declined: not agreed at/after cutoff or no eligible alternative
    claimed --> converted_to_work: separate work creation
    new --> closed: other explicit terminal business event
```

```mermaid
stateDiagram-v2
    [*] --> queued: Personal sequence materialized
    queued --> pending: turn activated
    pending --> expired: delivered Personal TTL elapsed
    pending --> accepted: exclusive acceptance
    pending --> cancelled: competing acceptance or ineligibility
    accepted --> declined: not agreed after contact
    [*] --> pending: Broadcast response created
    pending --> accepted: delivered Broadcast accepted
```

```mermaid
stateDiagram-v2
    [*] --> personal
    personal --> personal: next queued offer after expiry
    personal --> broadcast: Personal exhausted
    personal --> claimed: accepted
    broadcast --> claimed: accepted
    claimed --> personal: valid new cycle after not agreed
    personal --> unassigned: no eligible contractor at initial start only
    claimed --> declined: terminal not agreed
```

The diagrams show material transitions, not every administrative status. Processing outcome (contacted/agreed/not-agreed/closed) must not be conflated with offer delivery or work completion. A Lead can remain claimed without work until an explicit work agreement/creation boundary. Once work is closed, a final outcome is mandatory; a first completed outcome may trigger the snapshotted completion bonus. Financial accounting is not required to record the outcome.

## Distribution rule classification

### Immutable algorithm invariants

One engine for all tenants; eligible `main` pool before `reserve`; persistent SWRR within each pool; first-offer balance adds each current weight, subtracts pool total from winner; remaining order uses post-decision balances without another global first-offer mutation. Tie break: higher balance, then older/null last-first-offer, then smaller contractor ID. SWRR identity is tenant+contractor+category+city, **not district**. Materialized Personal sequence is not reordered when weight/pool changes. Weight 0 means ineligible; only active eligible contractors participate. A delivered Personal offer expires at `sent_at + TTL`; undelivered offers do not age from creation. Broadcast is a new offer per eligible contractor in the current cycle; both pools participate; it does not expire by elapsed time. Broadcast delivery is reserved at most once per response before external send; missing/failed/uncertain sends are not automatically retried. Earlier expired Personal message remains audit history. Acceptance is transactional and exclusive, rechecks owner, delivery, eligibility, cycle and Personal expiration, and cancels competing pending/queued offers. Accepted-then-declined contractors are excluded in later cycles. At the cutoff instant, not-agreed is terminal. Rollback subtracts the **actual** previously awarded acceptance delta, not a configured guess. No scheduler-driven timeout of claimed Leads or Broadcast.

### Approved tenant-policy direction; proposed value ranges with SPECIALIST-equivalent defaults

| Policy | SPECIALIST source/default | Proposed allowed values and validation | Effect/dependency |
| --- | --- | --- | --- |
| Personal TTL | `personal_offer_timeout=60` seconds | integer 1–86,400 seconds; validate positive and immutable for an already sent offer | Snapshot effective TTL on offer activation/delivery; affects Personal expiry only. |
| Not-agreed reopening cutoff | `not_agreed_redistribution_cutoff_minutes=30` | integer 0–1,440 minutes; 0 means never reopen (requires explicit approval) | Compare `accepted_at > now-cutoff`; equality terminal. Existing claims use policy snapshot, not a retroactive change. |
| Initial contractor weight | `weight.default=100` | integer 0–100 | Used only at contractor creation; 0 excludes from new eligibility. |
| Acceptance adjustment | `offer_accepted=+1` | integer 0–100 | Clamp to 0–100; exact applied delta recorded for later rollback. |
| Delivered Personal expiry adjustment | `offer_expired=-3` | integer -100–0 | Only after a delivered Personal actually expires; may make contractor ineligible for Broadcast. |
| Work completion adjustment | `job_completed=+2` | integer 0–100; mandatory basic work outcome module | First completed work outcome only; exact keyed delta and annulment reversal, no invented penalty. |
| City district requirement | `cities.district_coverage_enabled`, e.g. Yerevan false, Tbilisi true | per-city boolean; validate district availability when true | Changes intake/eligibility, not SWRR identity. Historic records keep their original district. |

The fixed weight bounds 0–100, positive-eligibility threshold, pool ordering, SWRR math, tie-break, Broadcast no-timeout, at-most-once reservation, and exclusion/reversal rules are not tenant switches. `broadcast_enabled=true` appears in SPECIALIST config but is **not read** by the distribution services; exposing a false option would require a new terminal behavior and is **not proposed as working configuration**. The recovery-from timestamp is an operational safety fence, not a tenant distribution preference. Scheduler cadence (one minute), database retry count (3), and delivery lock durations (Personal 30s, Broadcast 120s, block wait 5s) are infrastructure values, not owner-facing policy.

### Contractor settings controlled by tenant owner

Current SPECIALIST `is_active=true`, `distribution_pool=main`, `distribution_weight=100`; tenant owners may set active/temporarily available status, pool `main|reserve`, and integer weight 0–100 manually, with reason/audit actor for weight edits. They assign City+Category coverage and optional District. These are contractor-specific data, not separate tenant algorithms. Changing pool or weight preserves SWRR state and existing materialized sequence. Automatic adjustments never prevent later authorized manual changes.

## Task 003.1 approved lifecycle refinements

Every new Lead binds one immutable tenant distribution-policy version at creation. The same version supplies delivered-Personal TTL, the not-agreed reopening cutoff, acceptance and expiry deltas, and first work-completion delta through repeat cycles and delayed work closure. An offer stores its effective expiry for efficient processing, but cannot select a newer policy. A not-agreed rollback reverses the actual event delta, even when clamped, rather than recomputing from the policy. Manual owner weight edits remain live, audited contractor changes; current activity, weight, coverage and security eligibility are rechecked at action time. Deactivation prevents new delivery/acceptance, but does not retroactively rewrite completed events, existing sequence order, or SWRR history. Policy edits never reactivate stale offers.

Ordinary subscription expiry rejects new intake and starts of unrelated distribution processes; a Lead whose process already began may finish its current and subsequent contractually required steps, including reopening and work outcome, under its snapshot. Historical read access remains; no automatic deletion. Security suspension is separate and may need immediate revocation. Exact entitlement grace, reactivation, and retention remain deferred.

## Work outcome versus optional extensions

The MVP must record a final outcome for each created work record, including completion or non-completion, without requiring amount, commission, settlement, or payment. Keep stable system lifecycle/events (`work_created`, `work_completed`, `work_closed_without_completion`) independent of tenant labels. SPECIALIST `diagnostic` is a **terminal** ServiceJob outcome, not an intermediate stage; it does not receive the `job_completed` bonus. A proposed lightweight optional category-stage label may annotate work progress (for example, diagnosis) while canonical completion and weight events remain authoritative. No workflow builder or tenant-defined replacement for system states is proposed. The exact mapping of source diagnostic-only outcomes into generic reason codes requires Task 004 contract review.

Approved architectural direction: an optional financial extension may attach a work amount/currency and support percentage commission, fixed completed-work commission, fixed accepted-Lead fee, or contractor subscription fee. These are selectable business models, including no settlements; calculations, ledger, payouts, tax, refund and schema are deferred. Financial records must never be required for distribution or final work outcome.

## Approved flexible-widget direction; proposed schema

Each widget belongs to one tenant; a tenant may publish multiple widgets, including several for one City. Approved fixed or explicitly selectable City and Category modes are restricted by valid City-Category combinations, not independent dropdowns that produce invalid pairs. Fixed hidden values come from persisted widget configuration, never from a trusted browser field. The server resolves tenant, effective City, Category and, when required, District, then revalidates ownership, active configuration and current eligibility at submission. A required district comes from customer selection or an authoritative widget preset; a disabled-district City requires none for eligibility. Optional customer fields affect only presentation/intake validation, not missing distribution keys. Widget configuration changes apply to new submissions, not existing Leads; a disabled City-Category or District causes a new submission to fail closed rather than silently reroute. Exact widget schema and UX remain deferred.

## Source verification and compatibility

Inspected in SPECIALIST: `config/lead_distribution.php`; `LeadDistributionService::{startDistribution,expirePersonalOffer,startBroadcast,rejectAcceptedLead,buildSequence}`; `MasterEligibilityService::{query,forLead}`; `LeadOfferAcceptanceService::accept`; `TelegramLeadMessageService::{sendPersonalOffer,sendBroadcastOffer,updateAcceptedOffer}`; `MasterWeightService`; `ProcessLeadDistributionCommand`; migrations for distribution cycle, SWRR state and weight history; `BroadcastLifecycleTest`. Task 004 recorded analysis fixtures, not an executed default-policy parity baseline. See DISTRIBUTION-CONTRACT.md and TESTING.md for source facts and unverified execution.
