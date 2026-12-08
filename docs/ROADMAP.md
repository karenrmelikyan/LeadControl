# Roadmap

1. Backend architecture audit — completed as Task 001.
2. Clean project initialization and persistent documentation — completed as Task 002.
3. Domain architecture and database design — Task 003/003.1 directions approved in Task 004; exact schema details deferred. No business functionality implemented.
4. Distribution behavioral contract and regression specifications — Task 004 source analysis documented. Task 004.1 established an isolated MySQL reference environment and executed 79 PHPUnit tests plus four genuine concurrent-process MySQL scenarios. Its source baseline gate is complete; LeadControl parity and tenant isolation remain future implementation gates.
5. SaaS foundation and tenant isolation — Task 005 implemented and tested for authentication, company ownership/membership and protected company workspace. Future modules still need their own isolation tests.
6. Business configuration and contractor management — Task 006 implemented and tested for Cities, Districts, Categories, City-Category availability, Contractors, normalized coverage and versioned policy settings. Lead eligibility and distribution remain future work.
7. Selective shared distribution engine migration with immutable per-Lead policy snapshots, Broadcast parity, channel-neutral Contractor API, and mandatory basic work outcomes — planned.
8. Visual identity and commercial UI — planned.
9. Widgets and integrations — planned.
10. Billing and subscriptions — planned.
11. Commercial launch preparation — planned.

No Task 003–004 LeadControl schema, service, controller, UI or migration has been implemented. Architectural directions are approved and Task 004.1 source characterization is executed; LeadControl parity and tenant isolation remain unverified until their implementation. Do not begin Task 005 as part of Task 004.1.
