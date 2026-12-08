---
name: architecture
description: Apply this project's module boundaries and decide ownership for non-trivial Laravel features or architecture changes.
---

# Architecture

Read `docs/ARCHITECTURE.md`, the owning module, and `docs/adr/` before designing. Map each change to Presentation → Application → Domain; Infrastructure implements inward-facing contracts. Domain must not import Presentation or concrete integration adapters. Eloquent may be a Domain model; avoid duplicate entities and mappers without a documented need. Keep shared code stable and small.

1. Name the business capability and its current owner.
2. Identify the public Action/Query/event and any external boundary.
3. Keep dependencies inward; use direct Eloquent for simple CRUD and a port only for a real external/volatile capability.
4. Add tests for changed behavior and review dependency direction.

Stop and reconsider if two modules import each other: move ownership, define a public API, or extract a stable shared capability. Do not hide the cycle with interfaces. Add an ADR for a material boundary deviation. Done when ownership and imports are clear and `composer quality` passes.
