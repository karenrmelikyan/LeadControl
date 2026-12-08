# Architecture decision record

## Task 006 implementation choices

No new product ADR is introduced. We implemented approved normalized coverage and policy-version directions using Company-scoped composite MySQL keys. Country reference data is a bundled ISO snapshot from Carbon, so no runtime geographic dependency or SPECIALIST-specific country default was added. A City district-mode toggle preserves Districts and coverage; while disabled, future eligibility must treat the City as citywide. Coverage writes serialize on the Contractor row, and inactive coverage is retained. Policy versions are append-only through the application with a separate current pointer; database triggers were not introduced. Only owner memberships may mutate these settings in Task 006. A broader role/permission matrix remains undecided.

## Task 005 implementation decision

No new product-wide ADR was needed. For the foundation, we chose Laravel's built-in session authentication and password broker, public-ID workspace URLs plus per-request active membership verification, and container-scoped context cleared after each request. Company creation/initial owner membership is atomic. Owner/manager/viewer values are stored, but only workspace access and the owner Gate are presently operative; a detailed future permission matrix is not silently assumed. Platform grants have a separate table and confer no implicit tenant access in this task.

ADR-001–028 have owner-approved architectural direction (ADR-011–018 and ADR-026–028 approved in Task 004). Task 005 implements only identity/company foundation. Approval does not finalize proposed columns, value ranges, API routes, client framework, provider, accounting or outcome taxonomy for later modules. Remaining decisions are in ARCHITECTURE.md.

## ADR-001 — Independent product
Status: Approved. Context: SPECIALIST operates a particular repair business. Decision/rationale: LeadControl is a standalone commercial SaaS for many industries. Consequences: Separate repository, configuration, credentials, roadmap and product rules.

## ADR-002 — Read-only reference
Status: Approved. Context: SPECIALIST has a working engine and live business data. Decision/rationale: Use it only as a technical reference. Consequences: Do not copy its working tree, secrets or customer data.

## ADR-003 — Clean initialization
Status: Approved. Context: Wholesale copying imports business coupling. Decision/rationale: Start with clean Laravel and selectively migrate proven components. Consequences: Explicit scope and regression verification for each migration.

## ADR-004 — Modular monolith
Status: Approved. Context: The initial product needs coherent transactions and manageable operations. Decision/rationale: Use one modular Laravel application, not microservices. Consequences: Define module boundaries in code.

## ADR-005 — Shared database, explicit isolation
Status: Approved. Context: Multiple companies use the platform. Decision/rationale: Shared database with explicit tenant boundaries. Consequences: Scope authorization, queries, relationships, unique keys, cache, queues and integrations.

## ADR-006 — Preserve distribution behavior
Status: Approved. Context: SPECIALIST has a tested workflow. Decision/rationale: Its observed behavior is a contract. Consequences: Capture contract tests before selective migration.

## ADR-007 — English-first localization
Status: Approved. Context: Broader commercial market. Decision/rationale: English default/fallback and localized user-facing text. Consequences: No hardcoded interface strings.

## ADR-008 — Billing separation
Status: Approved. Context: Subscription access differs from assignment. Decision/rationale: Billing independent of distribution. Consequences: Entitlements gate boundaries, not SWRR decisions.

## ADR-009 — No mandatory SPECIALIST policies
Status: Approved. Context: Recruitment, repair, warranty and markets are company-specific. Decision/rationale: Keep them outside mandatory core. Consequences: Optional modules or tenant configuration later.

## ADR-010 — Minimal visual identity
Status: Approved. Context: Commercial UI must be clear and distinctive. Decision/rationale: Follow DESIGN.md, not a generic dashboard template. Consequences: Exact palette/layout remain undecided.

## ADR-011 — Tenant-owned contractors and composite relational isolation
Status: Approved architectural direction; schema details pending. Context: One user may join many companies; contractor weight and coverage must not leak. Direction: Tenant-owned contractor records, global users with tenant memberships, tenant-qualified composite FKs and application policies. Consequences: Explicit tenant context; no global-scopes-only security.

## ADR-012 — Shared country reference and tenant-owned geography/category
Status: Approved architectural direction; schema details pending. Context: Companies may serve multiple countries with duplicate city slugs. Direction: Shared ISO country reference; tenant-owned cities, districts and categories. Consequences: No worldwide city-name uniqueness or inferred locale/currency.

## ADR-013 — Normalized contractor coverage
Status: Approved architectural direction; exact constraints pending. Context: SPECIALIST uses overlapping city_master, master_categories and district rows. Direction: Normalized tenant/city/category contractor coverage with full-city or district-specific scope. Consequences: Prevent contradictory coverage transactionally and test parity.

## ADR-014 — Separate Lead, Offer and Work lifecycles
Status: Approved architectural direction; taxonomy pending. Context: Acceptance is neither agreement nor completion. Direction: Separate Lead, Offer, processing outcome and Work lifecycles. Mandatory final work outcome was approved in ADR-019. Consequences: Explicit conversion boundary and no mandatory repair-specific finance.

## ADR-015 — Single engine with isolated tenant policy
Status: Approved architectural direction; ranges/storage pending. Context: Owner needs configuration without algorithm divergence. Direction: One engine with tenant-scoped TTL/cutoff/initial-weight/automatic-delta policy and owner-managed pool/weight; immutable SWRR and offer rules. Consequences: Bind policy to Lead and compare defaults against SPECIALIST. Unused broadcast_enabled flag is not an active option.

## ADR-016 — Channel-neutral delivery with Telegram adapter
Status: Approved architectural direction; adapter deployment pending. Context: SPECIALIST Telegram code mixes delivery and workflow. Direction: Core offer state and Contractor API are independent of channel; adapters authenticate callbacks and preserve at-most-once Broadcast attempts. Consequences: Bot ownership remains open; no generic retry may alter behavior.

## ADR-017 — Public widget identifier is not a credential
Status: Approved architectural direction; widget schema pending. Context: Widgets are embeddable and visible in browser code. Direction: Public IDs select validated tenant widget configuration; secret API credentials are separate, hashed and scoped. Consequences: Tenant-aware abuse limits, origin policy and server-side validation required.

## ADR-018 — Provider-neutral, separate billing
Status: Approved provider-neutral direction; provider and schema pending. Context: Commercial plan and payment choices are open. Direction: Separate plans, subscriptions and minimal billing events without provider lock-in. Consequences: Ordinary expiry is approved in ADR-022; provider, pricing, grace, suspension and retention remain open.

## ADR-019 — Mandatory basic final work outcome
Status: Approved. Decision: The MVP records final work outcomes separately from financial accounting; first completion must support SPECIALIST's keyed +2 default weight event. Exact generic outcome taxonomy remains a schema proposal.

## ADR-020 — District mode
Status: Approved. Decision: A City with district distribution enabled requires an authoritative active district for new intake and district-constrained eligibility. When disabled, eligibility is citywide even for historical Leads with a district. Never infer district from an untrusted hidden field.

## ADR-021 — Lead-bound distribution policy
Status: Approved. Decision: New Leads bind the applicable policy at creation; existing Leads retain it through all offers, reopening cycles and delayed work completion. Current contractor eligibility and manual weight edits remain live; actual acceptance delta rollback is not recomputed.

## ADR-022 — Ordinary subscription expiration
Status: Approved. Decision: Block new intake and independent distribution processes, let already initiated Lead processes finish safely, preserve historical access and never auto-delete data. Security suspension, grace and retention remain separate decisions.

## ADR-023 — Broadcast retained
Status: Approved. Decision: Broadcast remains part of the shared SPECIALIST-compatible algorithm, including non-expiring offers and at-most-once delivery reservation. An unused source config flag is not a tenant-level off switch.

## ADR-024 — Channel-neutral contractor interaction
Status: Approved. Decision: Provide a Contractor API independent of Telegram; all client channels call the same authenticated tenant-scoped offer/processing/work services. Notification delivery is distinct from business commands. Native app/PWA/bot and bot ownership choices are deferred.

## ADR-025 — Controlled post-claim contact disclosure
Status: Approved as a preservation of the verified SPECIALIST boundary. Decision: Initial offers omit customer phone. Only the validated current owner may retrieve it after a persisted claim; SPECIALIST edits the accepted Telegram message after commit, and edit failure does not reverse acceptance. LeadControl's channel-neutral retrieval must preserve the authorization boundary.

## ADR-026 — Optional financial extensibility
Status: Approved architectural direction; accounting implementation deferred. Direction: Keep outcome recording independent of optional amounts/currency, percentage or fixed completed-work commission, fixed accepted-Lead fee and contractor subscription fee; support tenants with no settlements. Do not infer approval of a ledger/schema.

## ADR-027 — Optional category-specific progress labels
Status: Approved architectural direction; exact stage model deferred. Direction: Optional lightweight category-specific intermediate labels over stable canonical work states/events, not a workflow engine. SPECIALIST diagnostic is terminal and needs explicit mapping review.

## ADR-028 — Flexible widget scope
Status: Approved architectural direction; exact schema/UX deferred. Direction: Tenant-owned multiple widgets may use fixed/selectable City and Category through an explicit valid-pair allowlist, with authoritative server resolution and optional customer-facing fields. Changes affect new submissions; disabled scope fails closed.
