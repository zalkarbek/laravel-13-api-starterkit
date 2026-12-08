---
name: code-review
description: Review Laravel changes for concrete architecture, correctness, security, data, and operational risks.
---

# Code review

Read the diff, `docs/ARCHITECTURE.md`, owner module, affected tests, and migration/config changes. Check boundary violations, ownership, fat controllers, god services, unjustified repositories/interfaces, invariants, authorization, validation, N+1 queries, transactions, concurrency, idempotency, external failures, secret leakage, logging, tests, static analysis, backward compatibility, and migration safety.

Report only actionable findings, ordered by impact. Label `blocking`, `important`, or `suggestion`; give file/line, the scenario that fails, and concrete impact. Confirm suspected bugs with evidence when possible. Avoid style-only objections handled by Pint. Done when findings and unverified areas are explicit.
