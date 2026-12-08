# ADR-0001: Modular monolith with DDD-lite and hexagonal boundaries

## Status
Accepted

## Context
The project is a new Laravel application with no business modules. Future features need clear ownership without a parallel framework or abstractions created solely for architectural symmetry.

## Decision
Organize real business capabilities under `app/Modules/<Capability>`. Presentation delegates to Application, which owns use cases and transactions; Domain owns invariants. Infrastructure implements contracts for volatile external systems. Use Eloquent models as domain models where practical, direct Eloquent for simple CRUD, focused Actions for workflows, Queries for complex reads, and Laravel events/jobs when asynchronous work is needed. Keep route includes and interface bindings explicit.

## Consequences
### Positive
Features have an owner, dependency direction is reviewable, and Laravel conventions remain usable.

### Negative / Trade-offs
Cross-module collaboration needs a deliberate public surface, and complex modules may later require stronger boundaries with a new ADR.

## Alternatives considered
Full Clean Architecture and repository-per-table add ceremony without a current problem. A flat application structure lacks durable module ownership. Microservices add operational costs before boundaries are known.
