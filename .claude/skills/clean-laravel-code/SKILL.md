---
name: clean-laravel-code
description: Apply SOLID, DRY, and KISS when writing or extending Laravel PHP features. Use to choose clear responsibilities, name business operations, and decide whether to extract shared code, add an interface, or keep native Laravel code.
---

# Clean Laravel code

Read the owning module and nearby tests before editing. Use `docs/ARCHITECTURE.md` for dependency direction and `docs/conventions/modules.md` for file placement. Start with the behavior the caller needs and trace how data moves from the request to the result.

## Design for the behavior

- **Single responsibility.** Give each class or method a clear reason to change. Keep request validation and resource serialization at the HTTP boundary. Use a focused Action for a business workflow and keep invariants with the model or Domain rule that owns them.
- **Open/closed.** Add an extension point when callers already need interchangeable behavior or when integrating a real external system. Keep a straightforward branch for a small set of rules that the same module owns.
- **Liskov substitution.** Keep promises consistent across implementations, including return values, failure types, and side effects. When adding a second adapter, exercise the same contract tests against both where practical.
- **Interface segregation.** Define contracts around operations callers actually use. Split unrelated capabilities when clients need different subsets.
- **Dependency inversion.** Inject concrete Laravel or application classes for ordinary dependencies. Let Application or Domain own a small port when a workflow depends on an external or volatile integration.
- **DRY.** Give each business rule one owner. Extract shared behavior when callers share the rule and should change together. Similar-looking code in modules with different business rules can evolve independently.
- **KISS.** Start with the smallest useful design. Prefer direct Eloquent for simple CRUD. Add a DTO when it clarifies a boundary and a repository when a real persistence boundary calls for one.

## Review the result

Use names that describe intent, such as `UpdateProfileName`. Give new methods explicit parameter and return types. Keep normal flow easy to follow and use guard clauses when they reduce nesting. Prefer a local function or method for a clear operation that can be read as one unit. Use comments for business constraints or surprising side effects.

Check that the proposed abstraction removes more complexity than it introduces. In this repository, the Identity module's profile update shows a small path from Form Request through Action to Resource. For a straightforward read, the same module returns the Resource directly.

If the task is a behavior-preserving rewrite of existing code, apply `safe-laravel-refactoring`.
