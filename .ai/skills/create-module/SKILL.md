---
name: create-module
description: Create a new business capability module in this Laravel monolith when a real feature has no existing owner.
---

# Create module

Inspect `docs/ARCHITECTURE.md`, existing `app/Modules`, routes, models, and tests. Name the capability, then verify another module does not own it. Create only used directories under `app/Modules/<Capability>/Application`, `Domain`, `Infrastructure`, and `Presentation` (see `docs/conventions/modules.md`).

1. Define the public Application Action/Query for the first behavior.
2. Put invariants in Domain; an Eloquent model may be the domain model.
3. Add a port and adapter only for a real external or volatile boundary, then register its binding.
4. Add explicit route includes if HTTP is needed and tests in `tests/*/Modules/<Capability>`.
5. Document the public surface in module code/PHPDoc or `docs/conventions/modules.md` when it changes the convention.

Avoid empty folder trees, generic Services, BaseRepository, and interface-per-class. Done when route/cache checks and `composer quality` pass.
