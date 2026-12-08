# Changelog

## Unreleased — Task 006

- Added shared ISO country reference and Company-scoped City, District, Category, City-Category, Contractor, normalized coverage, manual-change audit and immutable policy-version schema.
- Added owner-only Blade management for geography, categories, Contractors, coverage, current weight/pool/availability and distribution settings; no Lead or distribution engine was added.
- Added MySQL composite FKs, generated district key, uniqueness and CHECK constraints; coverage writes serialize on a Contractor row and policy updates append versions.
- Verified on dedicated `leadcontrol_test`: 19 PHPUnit tests/150 assertions and two passing two-process MySQL coverage races. Task 005 regression tests remain passing.

## Unreleased — Task 005

- Added MySQL foundation schema for companies, memberships and platform grants, extending global users without conflating them with contractors.
- Added built-in Laravel session authentication, password reset, atomic company creation, accessible-company selection and protected workspace switching.
- Added fail-closed request-scoped tenant context, membership middleware, owner Gate, English UI translations and minimal responsive browser screens.
- Executed MySQL Feature tests on dedicated `leadcontrol_test`; operational lead/distribution, billing and other future modules remain out of scope.

## Unreleased — Task 004.1

- Established an ignored, isolated SPECIALIST reference copy and three dedicated local MySQL databases/users with database-scoped grants and ignored credentials. Original SPECIALIST checkout and data were not changed.
- Ran reference Broadcast lifecycle (66 tests/501 assertions), ServiceJob annulment (9/75), and distribution-cycle migration (3/28) suites successfully on MySQL. An additional deterministic two-Lead SWRR source characterization passed (1/11).
- Documented MySQL-only reference-test fixture adaptations and the Personal retry eligibility discrepancy; its proposed LeadControl change remains pending owner approval.
- Added a reproducible, bounded two-process MySQL concurrency harness and database preflight. All four required scenarios passed: exclusive Broadcast acceptance, serializable shared SWRR state, one keyed weight event, and one Broadcast reservation transition. No deadlock or retry was observed in this run.
- Total source baseline: 79 passing PHPUnit tests (615 assertions) and four passing concurrent MySQL scenarios. No LeadControl parity, tenant isolation, engine, or SaaS business feature is claimed.

## Unreleased — Task 004

- Recorded owner approval of ADR-011–018 and ADR-026–028 architectural directions without treating detailed schemas, routes, providers or outcome taxonomy as approved.
- Added source-inspected distribution contract, safety/test strategy and synthetic analysis fixtures for SWRR, offer boundaries and future two-tenant policy isolation.
- No SPECIALIST tests or MySQL concurrency tests executed; no LeadControl distribution engine, migration or SaaS business feature implemented.

## Unreleased — Task 003.1

- Recorded owner-approved mandatory work outcomes, district rules, per-Lead policy retention, ordinary subscription expiry semantics, Broadcast retention and channel-neutral Contractor API.
- Refined proposed widget scope, optional financial extension and category-specific intermediate stages; clarified source contact disclosure and MySQL tenant/uniqueness/concurrency constraints.
- Documentation only; no application behavior, schema or migration implemented and no tests run.

## Unreleased — Task 003

- Added proposed domain relationships, lifecycle diagrams, coverage rules and tenant-configurable distribution policy classification.
- Documented proposed relational schema, tenant isolation, delivery, widget, billing and localization boundaries.
- Recorded proposed ADR-011–018 and open owner decisions; preserved approved ADR-001–010.
- Documentation only. No business migrations, models, services, integrations or UI implemented.

## Task 002

- Initialized a standalone Laravel project and independent local configuration.
- Established persistent product, architecture, database, design, decision, roadmap, and audit documentation.
- No tenant, lead, distribution, widget, billing, or commercial UI functionality implemented.
