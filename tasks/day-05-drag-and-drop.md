# Day 5 — Drag and drop

**Depends on:** Day 4 task movement and Day 3 list ordering.

## Tasks

- [ ] Check installed packages and request approval before adding any major drag-and-drop dependency; use compatible dnd-kit packages when approved.
- [ ] Implement accessible list and task sorting and same-board cross-list movement, including keyboard operation.
- [ ] Add authenticated move/reorder endpoints with destination and neighbor validation, including adjacency after excluding the moved item.
- [ ] Compute fractional positions server-side with decimal-safe arithmetic; use consistent transactional locks, stable `position, id` ordering, and rebalancing when precision is exhausted.
- [ ] Update completion status atomically with moves. Use optimistic UI with rollback or reload on failures.
- [ ] Test first, last, empty-list, repeated, concurrent, invalid-neighbor, unauthorized, and precision-exhaustion cases.

## Decision

- Define stale-move detection and the conflict response, including how the client recovers and informs the user.

## Acceptance

- [ ] Drag and keyboard sorting work, persist after reload, and cannot move across boards or bypass permissions.
- [ ] Concurrent or stale moves do not silently corrupt ordering.
