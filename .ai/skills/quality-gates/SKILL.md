---
name: quality-gates
description: Discover and run this project's formatter, static analysis, tests, architecture checks, and Composer security audit.
---

# Quality gates

Inspect `composer.json` scripts and installed packages before invoking commands. This project uses `composer lint` (Pint check), `composer format` (Pint fix), `composer analyse` (Larastan), `composer test` (Pest/Laravel), and `composer quality` (all preceding checks plus Composer audit). Run `composer validate` after Composer edits. For modified PHP files also run `vendor/bin/pint --dirty --format agent` as required by root `AGENTS.md`; then run lint. Route changes need `php artisan route:cache --no-interaction`, followed by `php artisan route:clear --no-interaction` locally.

Run focused tests before full suite, investigate failures, rerun after fixes, and report any remaining failure exactly. Do not silently skip a gate. The architecture tests live in `tests/Architecture` and run as part of `composer test`.
