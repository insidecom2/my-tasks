# Day 8 — Search, filters, and archive

**Depends on:** Days 2–7 resource access, task fields, and archive behavior.

## Tasks

- [ ] Add board search over title and description and filters for priority, labels, due date, and completion using scoped queries and pagination where appropriate.
- [ ] Build authorized board, list, and task archive views; exclude archived records from normal queries and allow restore only with an active parent.
- [ ] Add dashboard totals for accessible active tasks, due today, overdue, and completed without exposing private-board counts.
- [ ] Add a clearly labeled My Tasks view for accessible tasks created by the current user; assignment is deferred.
- [ ] Test filter combinations, search isolation, archive and restore, parent restrictions, summary accuracy, and timezone boundaries.

## Dependencies and decisions

- Use the agreed workspace/member restoration and date/timezone semantics from earlier days.
- Today, Upcoming, and Calendar remain deferred unless separately implemented.

## Acceptance

- [ ] Users can find and restore authorized items without seeing data or counts from inaccessible workspaces and private boards.
