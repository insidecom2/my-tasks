# Day 7 — Checklists

**Depends on:** Day 4 task CRUD and Day 1 checklist schema.

## Tasks

- [ ] Implement authorized checklist and checklist-item CRUD, ordering, and completion toggles.
- [ ] Validate task/checklist/item ancestry for reads and mutations.
- [ ] Add task-modal checklist controls and completed/total counts on task cards.
- [ ] Handle empty checklists without division by zero; checklist completion must not complete the parent task automatically.
- [ ] Test multiple checklists, ordering, toggles, progress counts, and nested access denial.

## Acceptance

- [ ] Multiple checklists and their item completion states persist correctly.
- [ ] Progress displays correctly, including for empty checklists.
