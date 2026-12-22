# Day 3 — Board lists

**Depends on:** Day 2 board access, services, and UI.

## Tasks

- [x] Add list controller, service, form requests, routes, and manager-level authorization.
- [x] Create, rename, reorder with simple controls, archive, and restore lists; preserve their tasks and provide no hard-delete endpoint.
- [x] Render horizontally scrollable Kanban columns, an add-list action, and empty task placeholders.
- [x] Update affected task completion timestamps transactionally when `is_completed` changes, according to the agreed semantics.
- [x] Test ordering persistence, viewer restrictions, archived-parent restrictions, restore, and completion behavior.

## Decision

- Specify which active, archived, and deleted tasks are affected by a list completion change and whether existing completion timestamps are preserved or cleared.

**Decision:** Only active tasks (not archived or soft-deleted) are affected. Completing a list timestamps active tasks that have no completion timestamp and preserves existing timestamps. Reopening a list clears completion timestamps on active tasks. List and task changes run in one transaction.

## Acceptance

- [x] Custom columns persist and their order survives refresh.
- [x] Viewers cannot mutate lists, and archive/restore does not lose tasks.
