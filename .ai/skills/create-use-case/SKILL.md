---
name: create-use-case
description: Implement a focused business workflow as a typed Laravel Application Action.
---

# Create use case

Inspect the owning module, nearby Actions, HTTP conventions, and tests. For an HTTP workflow, trace `Request → DTO → Action → Domain/Port → Resource`; omit a DTO or Resource only when the boundary gains no clarity. One Action represents one intent and exposes `execute()` by default, with typed input/output. Never pass a Request into Application.

1. Identify authorization, HTTP validation, and separate business invariants.
2. Define typed input/output and explicit business exceptions.
3. Keep any multi-write transaction at the Application boundary; decide concurrency and idempotency.
4. Inject an external adapter by contract, not provider type.
5. Add behavior tests for success and meaningful failure paths.

Avoid fat controllers, blanket transactions, and Actions for trivial CRUD. Done when focused tests and quality gates pass.
