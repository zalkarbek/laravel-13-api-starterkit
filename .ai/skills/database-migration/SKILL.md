---
name: database-migration
description: Plan and implement safe Laravel database migrations for a real module schema change.
---

# Database migration

Inspect existing schema via Boost `database-schema`, sibling migrations, data volume, queries, and deployment constraints. Generate migrations with `php artisan make:migration --no-interaction`.

Review data type, nullability, default, foreign key, unique constraint, index/query usage, existing rows, rollback implications, zero-downtime compatibility, and large-table lock risk. For destructive changes, plan a staged rollout and data migration before dropping columns or tables. Add behavior tests for schema-dependent behavior; run migrations on a test database and the relevant suite. Avoid speculative tables and indexes. Done when forward and rollback implications are explicit.
