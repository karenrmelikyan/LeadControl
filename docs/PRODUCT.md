# Product

LeadControl is a commercial SaaS platform for entrepreneurs who manage their own networks of independent contractors. It reduces manual operational work through automated lead assignment, voluntary offer acceptance, time-limited offers, contractor priorities, and transparent workflow control.

LeadControl does not generate customer demand, require a particular business model, operate a centralized contractor marketplace, or impose SPECIALIST recruitment or quality-control policies. Each company defines its own operational rules. The product serves businesses across different service industries.

## Task 005 implemented foundation

Global user registration/login/logout/password reset, independent company records, active owner membership on creation, accessible company listing, authorized company switching and a minimal workspace are implemented. This is not yet the operational lead-management product.

## Task 006 implemented configuration

Owners can configure Company Cities and Districts, Category availability by City, independent Contractors with manual status/weight/pool controls, normalized geographic/service coverage, and versioned distribution settings. This is configuration only; no customer Lead or automatic assignment flow exists yet.

## Planned functionality — not implemented beyond configuration

- Automated lead distribution and manual lead creation.
- Customizable embeddable lead widgets and public lead forms.
- Public API and external integrations.
- Contractor communication channels.
- A channel-neutral Contractor API for authorized offers, responses and work outcomes; Telegram is optional as a client/notification adapter, not the mandatory interface.
- Mandatory basic final work-outcome recording, independent of optional financial accounting.
- Subscription-based access.
- English-first localization.

Task 002 initialized Laravel; Tasks 003–004 characterized architecture and source behavior; Task 005 added identity/company foundation; Task 006 added business configuration. The operational modules below remain unimplemented.

Approved boundaries for future implementation: district-enabled cities require an authoritative district; disabled cities distribute across the city. New Leads retain the policy version selected at creation. Ordinary subscription expiration stops new intake and independent distribution while allowing already initiated processes to finish and retaining historical access. Broadcast remains in the shared algorithm. Tenant-owned normalized coverage, flexible widgets, optional intermediate work stages and optional financial extensibility are approved *architectural directions*, not implemented functionality or finalized schemas/accounting.
