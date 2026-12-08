# LeadControl agent instructions

Before implementation, read relevant files in docs/, especially PRODUCT.md, ARCHITECTURE.md, DATABASE.md, DECISIONS.md, ROADMAP.md, and DESIGN.md.

1. Treat SPECIALIST as a read-only technical reference. Never modify files outside LeadControl without explicit authorization.
2. Never reuse production credentials or customer/contractor data. Never commit secrets or .env.
3. Preserve the verified SPECIALIST distribution behavior unless an explicit approved task changes it. Capture tests before migration.
4. Maintain tenant isolation across queries, relationships, authorization, queues, cache, scheduled tasks, storage, and integrations.
5. Do not introduce dependencies without approval or implement functionality outside the current task.
6. Do not hardcode user-facing strings. Use English Laravel localization resources as the baseline.
7. Follow the approved minimalistic design philosophy; do not invent undecided visual details.
8. Update relevant documentation when an approved product or architectural change is implemented. Record decisions in DECISIONS.md and keep ROADMAP.md and CHANGELOG.md accurate.
9. Add appropriate automated tests for implemented functionality. Report actual test results, unresolved issues, and deviations; never claim untested behavior was verified.
10. Do not run destructive database operations or silently change approved product requirements.
11. Clearly distinguish approved requirements, current implementation, and future proposals in code reviews and documentation.
12. Record final work outcomes in the MVP, separate from optional financial accounting. Preserve the SPECIALIST first-completion weight event.
13. Require an authoritative district for new Leads in district-enabled cities; disabled cities distribute citywide. Snapshot the applicable distribution policy at Lead creation for every cycle and delayed work event.
14. Ordinary subscription expiry blocks new intake and independent distribution, not already initiated Lead processes. Keep Broadcast and a channel-neutral Contractor API; never make Telegram the required interface.
15. ADR-011–018 and ADR-026–028 have approved architectural direction, not finalized schema, API routes, financial accounting or outcome taxonomy. Read docs/DISTRIBUTION-CONTRACT.md and docs/TESTING.md before migration. Source-analysis fixtures are not executed parity evidence; require an isolated MySQL characterization/concurrency baseline before claiming parity.

Current status: Tasks 005–006 implement authentication, membership, tenant context, Company-owned geography/categories/Contractors/coverage, manual audit, and versioned distribution policy settings. Leads, Offers, distribution engine and other future modules are not implemented. Use the dedicated MySQL databases and preflight before migrations/tests; never use the SPECIALIST reference test database for LeadControl tests.
