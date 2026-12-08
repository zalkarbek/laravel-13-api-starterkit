---
name: http-api
description: Add Laravel HTTP or API endpoints with module ownership, validation, authorization, and explicit response contracts.
---

# HTTP API

Inspect `bootstrap/app.php`, `routes/web.php`, neighboring endpoints, auth setup, and installed packages. Follow `docs/ARCHITECTURE.md`: explicit named route → Form Request when useful → thin Controller → DTO/Action or Query → API Resource. Keep HTTP validation separate from Domain invariants, and use policies/gates for protected operations.

1. Choose web or API route placement; version an API only when a compatibility policy requires it, register modules explicitly, and test route caching.
2. Define authentication, authorization, validation, exception-to-response mapping, and throttling for sensitive routes.
3. Choose allow-listed filters/sorts, deterministic pagination, and a stable response shape according to actual project conventions.
4. Test happy path, invalid input, unauthenticated/unauthorized access, and relevant tenant boundaries.

Avoid business logic in controllers and provider payloads in Resources. Done when route list/cache, endpoint tests, and quality gates pass.
