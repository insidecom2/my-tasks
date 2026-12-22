# Day 1 — Foundation

**Depends on:** Existing starter application; inspect its actual state before making changes.

## Tasks

- [x] Audit installed versions, migrations, models, routes, existing tests, and the current database against the source plan; preserve existing data and applied migrations.
- [x] Verify the existing user, workspace, membership, board, list, and task migrations, UUID models, relationships, task-priority cast, and membership pivot IDs.
- [x] Complete the remaining label, task-label, checklist, and checklist-item tables and models, the remaining enums and casts, and useful factories; verify the schema against the source plan.
- [x] Reconcile the nullable, indexed `sessions.user_id` UUID with the user key using a safe forward migration; verify UUID login with database sessions in the SQLite test database.
- [x] Verify the current user role, admin bootstrap, registration configuration, and existing login, logout, and password-reset tests without exposing credentials.
- [x] Configure registration for the agreed admin-provisioned deployment and verify ordinary-account provisioning.
- [x] Define workspace, board, list, and task policies and scoped access helpers. Cover role precedence, private boards, cross-workspace access, and archived/deleted parents.
- [x] Build the authenticated layout, navigation, profile menu, and dashboard empty state; mark unavailable destinations as coming soon or disable them.
- [x] Run existing focused model, admin-seeder, authentication, and dashboard tests against the disposable SQLite test database and run the frontend build.
- [x] Run the policy tests and verify UUID authentication with database-backed SQLite test sessions.

## Recheck results

- On 2026-12-20, the full suite passed: 53 passed and 3 skipped, with 196 assertions. The production-mode frontend build, TypeScript, frontend checks, Pint, and PHPStan with a 512 MB limit passed.
- The local MySQL 5.7.39 database was refreshed after consolidating the migration definitions. The session user ID is nullable, indexed, and UUID-sized; workspace owner deletion is restricted. A UUID login using database sessions passed on SQLite; an actual MySQL browser login has not been tested.
- Public registration is available in local/testing environments and disabled elsewhere. Ordinary users can be created with `php artisan app:create-local-user`; they must verify their email after signing in. Configure mail delivery for verification.
- Existing `users.user_id` remains in the schema, though it is not specified in the plan. The refreshed database was seeded with the configured admin.

## Decisions and constraints

- Support the current MySQL 5.7 environment and target MySQL 8 compatibility; MySQL 8 has not been tested.
- Do not implement workspace services or CRUD on this day. Avoid destructive database commands without explicit approval.

## Acceptance

- [x] The schema migrates on a disposable database; UUID user login works with database sessions in SQLite.
- [x] Relationships and policy tests pass, including viewer restrictions and cross-workspace denial.
- [x] The authenticated dashboard renders in feature tests and unimplemented navigation is clearly identified in the UI code. A manual browser review remains unperformed.
