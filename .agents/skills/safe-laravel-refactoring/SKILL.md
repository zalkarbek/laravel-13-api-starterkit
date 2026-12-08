---
name: safe-laravel-refactoring
description: Simplify or consolidate existing Laravel PHP while preserving behavior. Use for refactors, extraction of genuine duplication, and requests to clean up legacy code in place.
---

# Safe Laravel refactoring

1. Find the normal entry points and their callers. Identify what they rely on, including route behavior, authorization, return types, events or jobs, database writes, and error responses.
2. Inspect tests that exercise the behavior. If an important path has no coverage and the refactor could break it, capture the observable result before changing the implementation.
3. Choose one small improvement. Extract a stable rule into its owning module, split a method along distinct business decisions, or remove indirection that has no current callers or responsibility. Keep similar workflows separate when their requirements evolve independently.
4. Recheck behavior through the usual entry point. Run focused tests first and follow the quality checks in `AGENTS.md`.

## Laravel behavior to preserve

- A bulk Eloquent update and a model-instance update can produce different model events. Check observers and listeners before replacing one with the other.
- Moving a query or transaction can change ordering, pagination, locking, or when events and jobs run. Keep those guarantees when callers rely on them.
- Moving logic out of a controller should preserve route model binding, policy checks, Form Request validation, and the API Resource contract.
- Keep compatibility with existing records. When a behavior change is requested alongside cleanup, keep it identifiable and test the new behavior explicitly.

Use `clean-laravel-code` when deciding whether an extra class, interface, or shared abstraction earns its place.
