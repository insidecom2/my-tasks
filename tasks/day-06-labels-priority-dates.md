# Day 6 — Labels, priority, and dates

**Depends on:** Day 4 task CRUD and Day 1 label schema.

## Tasks

- [ ] Implement board-scoped label CRUD and task-label attach/detach, enforcing uniqueness and matching board ancestry.
- [ ] Add task priority validation and start/due date editing; reject a due date before the start date when both are provided.
- [ ] Display labels, priority, due and overdue indicators on cards; completed tasks are not overdue.
- [ ] Add label-management and task-modal controls.
- [ ] Test invalid input, duplicate labels, cross-board denial, viewer access, and timezone-sensitive display.

## Decision

- Define the timezone source and fallback, and whether dates represent exact instants or whole days. Store times in UTC as specified by the source plan.

## Acceptance

- [ ] Labels, priority, and dates persist and display correctly.
- [ ] Cross-board label access and invalid date or priority values are rejected.
