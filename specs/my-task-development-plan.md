# MyTask — MVP 1 Development Plan (Day 1–10)

## Instructions for Codex

Implement only the day explicitly requested. First inspect the repository, existing migrations, models, routes, package versions and tests. Preserve working code and user changes; do not recreate existing files unnecessarily. Use the installed Laravel React starter kit conventions. Never run `migrate:fresh`, reset a database, deploy, or commit without explicit approval. Do not expose secrets. At the end of each day, report changed files, commands executed, test results, remaining issues and acceptance criteria; update the progress checklist in this document if it is in the repository. Stop before starting the next day.

Example prompt: `Read my-task-development-plan.md. Inspect the existing project and implement Day 1 only. Skip completed work after verifying it. Run relevant tests and report results.`

## 1. Product scope

A personal Trello-like Kanban application, designed for multiple users later. Workspace groups multiple boards; boards contain custom lists; lists contain task cards. Admin-created accounts and workspace/board memberships must be supported by the data model and authorization from the start. Admin management UI, invitations, assignment, notifications, calendar, recurring tasks, attachments, real-time updates and AI are deferred beyond MVP 1.

Stack: Laravel, Inertia.js, React, TypeScript, MySQL 5.7 and 8, existing Tailwind/shadcn starter components, dnd-kit for drag/drop, database session/cache/queue. Modular monolith, English UI, white/light gray/blue, responsive desktop/mobile. Target deployment: shared hosting / DirectAdmin. No separate REST API required; use authenticated Laravel web routes and Inertia.

## 2. Current progress (user-reported, verify in repository)

- [x] Laravel React/Inertia project initialized
- [x] MySQL configured
- [x] Users migration completed; UUID selected
- [x] Verify sessions.user_id UUID, User HasUuids and all user references
- [x] Verify users.role, workspaces, workspace_members and relationships already discussed
- [x] Verify boards, board_members, board_lists, tasks migrations (present and applied in the connected database)
- [ ] WorkspaceService not yet created; scheduled for Day 2

Completed 2026-12-20: the local MySQL 5.7.39 database was refreshed after migration consolidation; UUID database sessions were tested on SQLite. Registration is restricted to local/testing, and an interactive command provisions ordinary users. See [Day 1 task status](../tasks/day-01-foundation.md) for checks and verification limits. MySQL 8 and a manual browser login remain unverified.

## 3. Data model

```mermaid
erDiagram
    USERS ||--o{ WORKSPACES : owns
    USERS ||--o{ WORKSPACE_MEMBERS : joins
    WORKSPACES ||--o{ WORKSPACE_MEMBERS : contains
    WORKSPACES ||--o{ BOARDS : contains
    USERS ||--o{ BOARD_MEMBERS : joins
    BOARDS ||--o{ BOARD_MEMBERS : contains
    BOARDS ||--o{ BOARD_LISTS : contains
    BOARD_LISTS ||--o{ TASKS : contains
    USERS ||--o{ TASKS : creates
    BOARDS ||--o{ LABELS : defines
    TASKS ||--o{ TASK_LABELS : has
    LABELS ||--o{ TASK_LABELS : assigned
    TASKS ||--o{ CHECKLISTS : contains
    CHECKLISTS ||--o{ CHECKLIST_ITEMS : contains
```

### Schema contract

All entity IDs are UUID primary keys, generated with HasUuids. All foreign keys use foreignUuid. All tables have timestamps except where existing framework conventions differ. `?` means nullable. Position fields are DECIMAL(20,10), default 1000. Use UTC for stored dates; display in user/application timezone. Use PHP backed enums with string columns, validation and casts.

| Table             | Columns beyond id and timestamps                                                                                                                                                                                                                        |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| users             | existing auth fields, role varchar(20) default user                                                                                                                                                                                                     |
| workspaces        | owner_id → users, name varchar(150), description text?, color varchar(7) default #3B82F6, deleted_at                                                                                                                                                    |
| workspace_members | workspace_id, user_id, role varchar(20) default member; unique(workspace_id,user_id), index(user_id)                                                                                                                                                    |
| boards            | workspace_id, name varchar(150), description text?, color varchar(7) default #3B82F6, visibility varchar(20) default private, position, archived_at?, deleted_at; index(workspace_id,position)                                                          |
| board_members     | board_id, user_id, role varchar(20) default member; unique(board_id,user_id), index(user_id)                                                                                                                                                            |
| board_lists       | board_id, name varchar(100), color varchar(7)?, position, is_completed boolean default false, archived_at?, deleted_at; index(board_id,position)                                                                                                        |
| tasks             | board_list_id, created_by → users, title varchar(255), description text?, priority varchar(20) default medium, position, start_at?, due_at?, completed_at?, archived_at?, deleted_at; index(board_list_id,position), index(due_at), index(completed_at) |
| labels            | board_id, name varchar(100), color varchar(7)                                                                                                                                                                                                           |
| task_labels       | task_id, label_id; composite primary key(task_id,label_id), timestamps                                                                                                                                                                                  |
| checklists        | task_id, title varchar(150), position                                                                                                                                                                                                                   |
| checklist_items   | checklist_id, title varchar(255), is_completed boolean default false, position                                                                                                                                                                          |

Migration order follows table order above. Framework sessions.user_id must be nullable UUID and indexed. Use cascade on dependent records for hard deletion, restrict deletion of task creators; prefer restricting owner deletion to avoid accidental workspace loss (if existing schema uses cascade, report discrepancy and use a forward migration only with approval). Soft deletion does not cascade automatically: exclude descendants of deleted/archived parents from active queries and authorization. No public hard-delete endpoint in MVP. Existing applied migrations must not be edited; add forward migrations when needed. Verify migration filename ordering.

Enums: SystemRole(admin,user), WorkspaceRole(owner,manager,member,viewer), BoardRole(manager,member,viewer), BoardVisibility(private,workspace), TaskPriority(low,medium,high,urgent).

Relationships: User.ownedWorkspaces(), User.workspaces(), User.boards(); Workspace.owner(), members(), boards(); Board.workspace(), members(), lists(), labels(); BoardList.board(), tasks(); Task.boardList(), creator(), labels(), checklists(); Label.board(), tasks(); Checklist.task(), items(); ChecklistItem.checklist(). Membership many-to-many relationships include pivot role and timestamps. UUID membership pivot IDs must be supplied on attach or generated by a configured custom Pivot model. Do not duplicate board_id or workspace_id on tasks.

## 4. Authorization contract

System admin can manage all workspaces/boards and create accounts. Only system admin creates workspaces in the agreed permission model. Workspace owner/manager can manage workspace members and all its boards; only owner or system admin can delete workspace. Regular workspace members/viewers can access workspace-visible boards; private boards require explicit board membership. Workspace membership is required for non-admin board access. Workspace viewer is always read-only, even if assigned a higher board role. For ordinary workspace members, explicit board role overrides the default member role on workspace-visible boards; board manager may manage lists and board members, but not workspace members. Board member can create/edit/move/archive tasks; viewer can only read. Workspace owner/manager and system admin bypass private-board membership checks. Apply policies to every read/write and scope index queries; never rely on UI visibility alone. Validate nested resource ancestry, including label/task board equality and move destination. Archived/deleted resources are not writable through normal endpoints. Admin role and ownership must never be accepted from public registration or ordinary profile forms.

Workspace creation must atomically insert workspace and owner membership. Owner role must match owner_id; no ordinary member operation may assign owner or remove/demote the owner. Workspace removal must revoke all related board memberships in a transaction. Board membership creation requires workspace membership. Use unique constraints and handle duplicate requests. No public membership management endpoints are required in MVP 1; test these invariants at service level. Bootstrap admin via an explicit local Artisan command or controlled seeder; no hardcoded credentials. Disable public registration for personal/admin-provisioned deployment (keep login/reset); if existing registration is retained in development, it must create ordinary users only.

## 5. Implementation conventions

Controllers handle requests/responses; Form Requests validate; Policies authorize; Services handle multi-step business logic and transactions; Eloquent handles persistence. Use existing starter layout and naming conventions. Add factories and focused feature tests. Use named routes and existing Inertia form helpers. Avoid unnecessary repository abstraction, new dependencies or framework upgrades. Do not mark untested features as complete.

## Day 1 — Foundation

- [x] Audit existing project and migrations; reconcile schema contract without data loss.
- [x] Complete all 11 domain tables and models, relationships, casts, enums and factories.
- [x] Verify UUID auth and database sessions; configure admin bootstrap and registration behavior.
- [x] Implement base workspace/board/list/task policies and scoped access helpers; add policy tests including cross-workspace denial and viewer restrictions.
- [x] Build shared authenticated layout: sidebar (Dashboard, Workspaces, My Tasks, Today, Upcoming, Calendar, Settings), top bar, profile menu, dashboard empty state. Unimplemented routes must be disabled or clearly marked coming soon.
- [x] Verify login/logout/reset flow, migrations, frontend build and tests.

Acceptance: schema migrates on a disposable test database; UUID user login works; relationships and policy tests pass; dashboard renders. Do not implement WorkspaceService or CRUD yet.

## Day 2 — Workspace & Board CRUD

- [ ] Create WorkspaceService, BoardService, controllers, Form Requests and named authenticated routes.
- [ ] Implement workspace list/show/create/update/delete (soft delete), board list/show/create/update/archive. Enforce admin-only workspace creation and ownership rules.
- [ ] Create owner membership atomically with workspace; add internal membership service methods with role validation, duplicate handling and revocation rules.
- [ ] Board creation defaults to private; optionally create default lists in one transaction: To Do, In Progress, Done (only Done completed).
- [ ] Build workspace overview and board cards, create/edit dialogs, board shell, visibility control and empty states.
- [ ] Test CRUD, rollback, visibility, owner invariants and unauthorized access.

Acceptance: admin can create workspace and board, owner membership exists, ordinary users only see permitted boards. No admin/member management UI yet.

## Day 3 — Board Lists

- [ ] Implement BoardList controller/service/requests and policy checks for manager-level list operations.
- [ ] Create, rename, reorder (simple controls initially), archive and restore lists; prevent accidental loss of tasks. No hard delete.
- [ ] Render horizontally scrollable Kanban columns with add-list action and empty task placeholders.
- [ ] Handle is_completed changes consistently: update completion timestamps for affected tasks transactionally (if tasks exist).
- [ ] Test list ordering, permissions, archived parent restrictions and completion semantics.

Acceptance: custom columns persist, order survives refresh, viewer cannot mutate lists.

## Day 4 — Task CRUD

- [ ] Implement TaskService, controller, Form Requests, policy and routes.
- [ ] Add task creation, detail, title/description editing and archive; set created_by from authenticated user, never request input.
- [ ] Task detail modal with title, description, creator, list and placeholders for upcoming features.
- [ ] Support list changes via simple selector; completed_at set on entering completed list, cleared on reopening, preserved between completed lists.
- [ ] Assign append position on create/move, not a constant default for every card.
- [ ] Test CRUD, nested ownership, cross-board denial and completion timestamps.

Acceptance: tasks can be created and edited in authorized boards and persist after refresh.

## Day 5 — Drag & Drop

- [ ] Install compatible dnd-kit packages if not already present; implement keyboard-accessible list/task sorting and cross-list task movement within the same board.
- [ ] Add authenticated PATCH move/reorder endpoints accepting destination list and previous/next IDs; validate neighbors belong to destination and are adjacent after excluding moved item.
- [ ] Server computes fractional position using decimal-safe arithmetic, locks affected parent/list rows in consistent order within transaction, rebalances positions when precision exhausted. Stable ordering by position then id.
- [ ] Optimistic UI update with rollback/reload on failure; prevent stale conflicting moves from silently corrupting ordering.
- [ ] Update completion state atomically with move; no cross-board moves in MVP.
- [ ] Test first/last/empty list moves, repeated reorder, invalid neighbors, permission denial and persistence.

Acceptance: smooth drag/drop, keyboard alternative, correct order after reload, no unauthorized moves.

## Day 6 — Labels, Priority & Dates

- [ ] Implement board-scoped label CRUD and task-label attach/detach; enforce same-board constraint and uniqueness.
- [ ] Add priority enum validation and start/due date editing; validate due date >= start date when both supplied.
- [ ] Show labels, priority and due/overdue badges on cards; completed tasks are not overdue.
- [ ] Build task modal controls and board label management.
- [ ] Test invalid priority/date, duplicate labels, cross-board label denial and viewer access.

Acceptance: labels and dates persist and are displayed correctly; no cross-board data leakage.

## Day 7 — Checklists

- [ ] Implement checklist and item CRUD, ordering and completion toggles with task-level authorization.
- [ ] Add checklist UI in task modal; show completed/total count on task card.
- [ ] Validate nested task/checklist/item ancestry; handle empty checklist without division by zero.
- [ ] Checklist completion does not automatically complete parent task in MVP.
- [ ] Test nested access, ordering, toggles and progress counts.

Acceptance: multiple checklists per task, item completion and progress persist correctly.

## Day 8 — Search, Filters & Archive

- [ ] Board search by title/description; filters by priority, labels, due date and completion; use scoped queries and pagination where appropriate.
- [ ] Archive view for boards/lists/tasks; restore only when parent is active and user authorized. Archived records excluded from normal board queries.
- [ ] Dashboard summary of accessible active tasks (total, due today, overdue, completed); avoid exposing unauthorized board counts.
- [ ] Provide basic My Tasks view as accessible tasks created by current user; label it clearly because assignment is deferred. Today/Upcoming/Calendar remain deferred if not implemented.
- [ ] Test filters, search isolation, archive/restore and summary accuracy.

Acceptance: users find and restore authorized tasks without seeing other workspaces/private boards.

## Day 9 — Testing, Security & Responsive UI

- [ ] Run full backend tests and production frontend build; run installed lint/typecheck commands.
- [ ] Add regression tests for role matrix, direct URL access, nested ID tampering, registration privilege escalation, archived parents, membership revocation and transaction rollback.
- [ ] Verify CSRF, request validation, escaped descriptions, mass-assignment protections and no secrets in repository.
- [ ] Review N+1 queries, eager loading, indexes, empty/loading/error states and mobile usability.
- [ ] Manual smoke test: login → workspace → board → list → task → move → label → checklist → archive → restore.

Acceptance: tests/build pass, critical security issues resolved, usable desktop/mobile layout. Report any unverified manual tests.

## Day 10 — Deployment Preparation & Release

- [ ] Document actual PHP/Node/MySQL requirements based on installed versions; verify hosting compatibility.
- [ ] Build assets locally/CI (`npm ci`, `npm run build`); install production Composer dependencies; do not upload node_modules.
- [ ] Prepare production env example (no secrets): APP_ENV=production, APP_DEBUG=false, APP_URL, DB settings, database session/cache/queue, mail config, HTTPS cookie settings.
- [ ] Configure document root to Laravel public directory, writable storage/bootstrap/cache, deny access to private files; verify HTTPS.
- [ ] Back up DB before approved production migrations; use `php artisan migrate --force` only with explicit deployment approval. Cache configuration/routes/views where compatible. Configure scheduler/queue only if required.
- [ ] Document admin bootstrap, backup/restore, rollback and post-deployment smoke tests. Do not deploy automatically without host details and approval.
- [ ] Produce release summary and known limitations; tag/commit only if requested.

Acceptance: reproducible deployment instructions and verified local production build; actual deployment marked complete only after authorized execution and smoke tests.

## 6. Suggested routes

Use named web routes with auth middleware: /dashboard, /workspaces, /workspaces/{workspace}, /workspaces/{workspace}/boards, /boards/{board}, /boards/{board}/lists, /lists/{list}/tasks, /tasks/{task}, /tasks/{task}/move, /boards/{board}/labels, /tasks/{task}/checklists, /archive, /my-tasks. Use scoped bindings or explicit ancestry checks. Mutations use POST/PATCH/DELETE as appropriate; archive/restore use explicit actions. Existing starter auth/settings routes remain intact.

## 7. Future roadmap (not part of Day 1–10)

MVP 2: Today/Upcoming/Calendar, recurring tasks, reminders, attachments, activity log, templates, time tracking. MVP 3: admin user management UI, workspace/board member management UI, task_assignees many-to-many, comments, mentions, real-time updates, automation, API/webhooks and optional AI. Revisit assignment-based My Tasks when task_assignees is implemented.

## 8. Daily completion tracker

- [x] Day 1 — Foundation
- [ ] Day 2 — Workspace & Board CRUD
- [ ] Day 3 — Board Lists
- [ ] Day 4 — Task CRUD
- [ ] Day 5 — Drag & Drop
- [ ] Day 6 — Labels, Priority & Dates
- [ ] Day 7 — Checklists
- [ ] Day 8 — Search, Filters & Archive
- [ ] Day 9 — Testing & Responsive UI
- [ ] Day 10 — Deployment

## 9. Decisions to verify

This blueprint is based on the conversation, not repository inspection. Additional implementation defaults: admin-only workspace creation, production registration disabled, no hard deletes, same-board moves only, UTC storage, explicit board role precedence for ordinary members, owner deletion restricted, default lists on board creation, basic creator-based My Tasks. Confirm these if existing code or intended behavior differs. The 10-day plan is a scope sequence, not a guaranteed time estimate.
