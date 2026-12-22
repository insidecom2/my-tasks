# Day 4 — Task CRUD

**Depends on:** Day 3 board lists and access rules.

## Tasks

- [ ] Add task service, controller, form requests, policies, and authenticated routes.
- [ ] Support task creation, detail, title/description editing, and archive; set `created_by` from the authenticated user.
- [ ] Build the task detail modal with title, description, creator, list, and placeholders for later features.
- [ ] Support same-board list changes through a selector. Set completion on entering a completed list, clear it on reopening, and preserve it between completed lists.
- [ ] Assign append positions for creation and moves rather than relying on the shared column default.
- [ ] Test CRUD, creator assignment, nested ancestry, cross-board denial, permissions, and completion timestamps.

## Acceptance

- [ ] Authorized users can create and edit tasks and see persisted results after refresh.
- [ ] Unauthorized, cross-board, and archived-parent mutations are rejected.
