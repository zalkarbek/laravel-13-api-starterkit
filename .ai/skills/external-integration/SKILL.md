---
name: external-integration
description: Integrate a supplier, gateway, mail/SMS service, storage provider, or other volatile external system through a port and adapter.
---

# External integration

Inspect the owning use case, installed client packages, `config/`, and existing adapters. Define an inward-facing port and normalized DTOs. Implement a concrete Infrastructure adapter and bind it in a focused provider.

1. Put credentials and endpoints in environment-backed config; read with `config()` in code.
2. Set finite timeout, deliberate retry policy, and idempotency behavior for retried writes.
3. Translate provider failures into explicit application/domain failures.
4. Log structured identifiers and safe metadata, redacting credentials and personal data.
5. Test with a fake/HTTP fake, plus a contract or integration test where provider behavior matters.

Never leak provider payloads across Domain or log secrets. Done when failure and retry behavior are tested and quality gates pass.
