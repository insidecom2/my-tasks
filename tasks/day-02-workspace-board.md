# Day 2 — Workspace and board CRUD

**Depends on:** Day 1 schema, policies, authentication, and layout.

## Tasks

- [x] Add workspace and board services, controllers, form requests, and named authenticated routes.
- [x] Implement authorized workspace list/show/create/update/soft-delete; only system admins create workspaces, and only owners or system admins delete them.
- [x] Implement board list/show/create/update/archive, private-by-default visibility, and permitted access scopes.
- [x] Create each workspace and its owner membership atomically; enforce owner identity and prohibit ordinary operations from changing or removing the owner.
- [x] Implement internal membership operations with role validation, duplicate handling, workspace-membership prerequisites, and revocation rules.
- [x] Support optional transactional default lists: To Do, In Progress, Done; only Done is completed.
- [x] Build workspace overview, board cards, create/edit dialogs, board shell, visibility control, and empty states.
- [x] Test CRUD, transaction rollback, ownership invariants, visibility, and unauthorized access.

## Decisions

- Workspace deletion preserves memberships for restoration. Workspace restoration is admin-only and preserves prior access.
- A workspace member cannot be removed while they remain on any board in that workspace.
- Board creation automatically creates To Do, In Progress, and Done, with only Done marked completed.

## Acceptance

- [x] An admin can create a workspace and board; owner membership exists after creation.
- [x] Ordinary users see only permitted boards. No membership-management UI or public membership endpoints are required.
