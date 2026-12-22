# MyTask daily task plan

This folder breaks the [MVP 1 development plan](../specs/my-task-development-plan.md) into reviewable daily tasks. The source plan remains the authority for product scope, schema, authorization, and implementation conventions. Days describe a sequence, not a time estimate.

Implement only the day explicitly requested. Inspect existing work first and verify it before marking a task complete. Update the source plan's progress checklist after each day. Preserve user changes; do not reset databases, deploy, or commit without explicit approval. Ask before adding major dependencies. At handoff, report changed files, commands, test results, remaining issues, and acceptance criteria.

## Schedule

- [Day 1 — Foundation](day-01-foundation.md)
- [Day 2 — Workspace and board CRUD](day-02-workspace-board.md)
- [Day 3 — Board lists](day-03-board-lists.md)
- [Day 4 — Task CRUD](day-04-task-crud.md)
- [Day 5 — Drag and drop](day-05-drag-and-drop.md)
- [Day 6 — Labels, priority, and dates](day-06-labels-priority-dates.md)
- [Day 7 — Checklists](day-07-checklists.md)
- [Day 8 — Search, filters, and archive](day-08-search-filters-archive.md)
- [Day 9 — Testing, security, and responsive UI](day-09-testing-security-responsive.md)
- [Day 10 — Deployment preparation and release](day-10-deployment-release.md)

## Decisions to resolve

- Support the current MySQL 5.7.39 environment and target MySQL 8 compatibility; verify hosting compatibility and test MySQL 8 before deployment.
- Ordinary accounts are created through the interactive `php artisan app:create-local-user` command and require email verification. Configure mail delivery before provisioning accounts in production.
- Distinguish workspace deletion from removing a member; decide how board memberships behave on removal, deletion, and restoration.
- Define how changing a list's completion status affects existing timestamps and archived or deleted tasks.
- Specify stale reorder conflict detection, response, and client recovery.
- Choose the timezone source and fallback, and define whether due dates represent an instant or an entire day.

Resolve each decision before implementing the affected behavior; do not treat these questions as new product requirements.
