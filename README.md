# LeadControl

Task 006 now provides owner-managed Cities, Districts, Categories, City-Category availability, Contractors, normalized coverage and versioned distribution settings. After `php artisan serve --port=8100`, register, create a Company and open its workspace Settings links. The Lead/Offer distribution engine, widgets, billing and final design remain future tasks.

LeadControl is a standalone Laravel foundation for a planned multi-tenant SaaS that helps companies manage independent contractors and automate lead distribution.

Current state: Tasks 005–006 implement authentication, company membership, tenant context and owner-managed business configuration. Distribution, widgets, billing and the final commercial UI are not implemented.

Start with docs/PRODUCT.md, docs/ARCHITECTURE.md, docs/DATABASE.md, docs/DECISIONS.md, docs/ROADMAP.md, and AGENTS.md. Task 001's read-only SPECIALIST audit is archived under docs/audits/.

Local configuration must be independent of SPECIALIST. Use an independent application key and the dedicated `leadcontrol` development database. Verify the database before migrating:

```text
php tests/contracts/reference-db-preflight.php .env leadcontrol leadcontrol_dev
php artisan migrate
php artisan serve --port=8100
```

Open `http://127.0.0.1:8100/register` to create an account, then create a company and enter its workspace. Local `MAIL_MAILER=log` records password-reset links without delivering real email; configure an approved mail transport separately before testing delivery. For automated tests, configure ignored `.env.testing` with dedicated `leadcontrol_test`, verify it, then run:

```text
php tests/contracts/reference-db-preflight.php .env.testing leadcontrol_test leadcontrol_test
php vendor/bin/phpunit --configuration phpunit.xml
```

Never point migrations or tests at SPECIALIST or a production database. Credentials are local and ignored.
