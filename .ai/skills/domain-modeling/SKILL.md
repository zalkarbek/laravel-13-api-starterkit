---
name: domain-modeling
description: Model business invariants with the lightest suitable Laravel/PHP construct inside a module Domain.
---

# Domain modeling

Inspect current model behavior, rules, callers, and tests. Use an Enum for closed states, a Value Object for meaningful validated values, a model method for behavior tied to an Eloquent entity, a Rule/Policy for a reusable invariant, a domain exception for an explicit rejection, and an event for a meaningful completed fact. Use an aggregate only when consistency truly spans several objects.

1. State the invariant and its failure mode.
2. Select the smallest construct that enforces it at every entry point.
3. Keep provider payloads and HTTP objects out of Domain.
4. Test the invariant, including invalid transitions or values.

Eloquent models may be domain models here. A separate pure entity requires a concrete persistence reason and an ADR if it materially changes the module. Avoid an Enum, Value Object, and mapper for every column. Done when the invariant cannot be bypassed through another caller.
