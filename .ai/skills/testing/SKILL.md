---
name: testing
description: Select and write meaningful Pest tests for business rules, use cases, HTTP flows, integrations, and architecture boundaries.
---

# Testing

Read `tests/Pest.php`, nearby tests, and the project's `testing-best-practices` skill. Put pure rules under `tests/Unit/Modules`, Laravel/HTTP behavior under `tests/Feature/Modules`, real adapter contracts under `tests/Integration/Modules` when needed, and boundaries under `tests/Architecture`.

1. List decisions and failure modes before adding tests; start with the highest-value feature test.
2. Use factories and fakes only for external boundaries; let real Laravel wiring run.
3. Assert observable response/state/side effects, including no side effect on failure.
4. Add a regression test for a reproducible bug when reasonable.
5. Run the narrowest test after edits, then the full suite.

Avoid mocking every collaborator, framework-behavior tests, and duplicate assertions. Done when each test detects a distinct defect and `composer test` passes.
