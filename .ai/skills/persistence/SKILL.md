---
name: persistence
description: Design Eloquent reads and writes, query objects, transactions, and justified persistence abstractions in a business module.
---

# Persistence

Inspect the schema, migrations, current query patterns, and tests. Prefer direct Eloquent for simple CRUD. Before creating a repository, write down the concrete persistence boundary/problem it solves; architecture symmetry is insufficient.

1. Determine filters, sort order, pagination, and expected volume.
2. Eager load used relations; inspect N+1 risks and add indexes matching queries.
3. Use a focused Query object for a complex read, with allow-listed sort fields and deterministic tie breakers.
4. Put a transaction around a multi-write use case; use locking only for a demonstrated race.
5. Test observable results and query-sensitive behavior where practical.

Avoid repository-per-table, unbounded `get()`, and hidden cross-module table access. Done when query behavior is correct and the repository reason, if any, is stated in the change summary.
