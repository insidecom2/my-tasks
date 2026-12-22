# Day 3 Board Lists — Analyst Overview

## Confirmed goal and scope

Allow board managers to create, rename, reorder, archive, and restore board lists. Keep list tasks when archiving and expose no hard-delete action. Show active lists as horizontally scrollable Kanban columns with an add-list action and empty task placeholders. Apply list completion changes transactionally to task completion timestamps.

## Actors and flow

- Board managers (including workspace owners/managers and system admins under existing board access rules) manage lists.
- Board viewers can see board lists but cannot mutate them.
- A manager creates or renames a list, changes ordering, changes completion state, archives a list, or restores an archived list on an active board.

## Acceptance criteria

- AC-001: A manager can create a custom list, and it is visible after refresh.
- AC-002: A manager can reorder active lists, and their order survives refresh.
- AC-003: A manager can rename a list and change whether it represents completed work.
- AC-004: A manager can archive and restore a list without losing its tasks.
- AC-005: A viewer cannot mutate lists; a list under an archived board cannot be mutated.
- AC-006: Completion changes affect active tasks transactionally. Completing stamps tasks without a completion timestamp and preserves existing timestamps. Reopening clears active-task timestamps. Archived and soft-deleted tasks are unchanged.
- AC-007: No hard-delete endpoint is available for lists.

## Edge cases and constraints

- Reorder input must include every active list on the board exactly once; reject duplicate, missing, or foreign list IDs.
- Restore is allowed only for an archived list on an active, authorized board.
- Archived tasks and soft-deleted tasks are outside completion timestamp updates.
- Existing board, list, and task schemas already provide list ordering, `is_completed`, task timestamps, archival, and soft deletion; no schema change is planned.

## Affected layers and dependencies

- Backend: routes, controller, form requests, service, authorization, and feature tests.
- Frontend: Inertia board page and list management controls.
- Database: existing schema only; no migration.
- Depends on Day 2 board access and board page.

## Implementation sequence

1. Define authenticated list routes and manager-authorized request/controller actions.
2. Implement transactional list lifecycle, ordering, and completion timestamp behavior.
3. Add board list controls and archived-list restore access.
4. Verify ordering, authorization, archive/restore, archived-parent denial, and completion behavior.

## Unanswered questions

None. Completion timestamp behavior was explicitly confirmed by the user on 2026-12-22.
