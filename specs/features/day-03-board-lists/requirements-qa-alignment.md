# Requirements QA Alignment: Day 3 Board Lists

## Gate Status
- Status: Approved
- Reviewer Notes: Added focused coverage for create/rename/completion requests, task retention, duplicate-order rejection, soft-deleted tasks, and the absence of a hard-delete route. User confirmed completion timestamp semantics.

## Requirement Quality Review
| ID | Requirement | Quality | Issue | Resolution Needed |
|---|---|---|---|---|
| FR-001 | Managers create and rename lists. | Clear and testable | None | None |
| FR-002 | Managers reorder active lists persistently. | Clear and testable | Invalid list sets must be rejected. | Covered by service validation; add malformed-order assertion if absent. |
| FR-003 | Managers archive and restore lists while retaining tasks. | Clear and testable | Restore requires an active authorized parent board. | None |
| FR-004 | Managers change list completion state and synchronize active task timestamps transactionally. | Clear and testable | Archived/deleted treatment was open. | Resolved by user: excluded. |
| FR-005 | Viewers and users of archived boards cannot mutate lists. | Clear and testable | None | None |
| NFR-001 | No list hard-delete endpoint is exposed. | Clear and testable | Route inspection required. | None |

## Acceptance Criteria
### FR-001 through FR-005, NFR-001
| AC ID | Source | Acceptance Criterion |
|---|---|---|
| AC-001 | Analyst | Manager-created custom lists appear after refresh. |
| AC-002 | Analyst | Reordered active lists retain their order after refresh. |
| AC-003 | Analyst | Manager can rename and toggle list completion state. |
| AC-004 | Analyst | Archive and restore preserve list tasks. |
| AC-005 | Analyst | Viewers and archived-board contexts cannot mutate lists. |
| AC-006 | User decision | Completion timestamps update transactionally for active tasks only; existing values remain when completing and clear when reopening. |
| AC-007 | Analyst | No hard-delete endpoint exists. |

## Pasted Test Cases
| Test Case ID | Source | Scenario | Expected Result | Type | Priority | Parse Quality |
|---|---|---|---|---|---|---|
| TC-001 | Feature test | Manager reorders lists; viewer attempts mutation; manager archives/restores. | Persisted positions; viewer denied; list restored. | Feature | High | Clear |
| TC-002 | Feature test | List completion changes with active, pre-completed, and archived tasks. | Active null timestamp set; existing timestamp preserved; archived untouched; reopening clears active timestamps. | Feature | High | Clear |
| TC-003 | Feature test | Mutate a list on an archived board. | Request is forbidden. | Feature | High | Clear |

## AC to Test Case Comparison
| AC ID | Analyst Acceptance Criterion | Matching Test Case ID | Coverage | Notes |
|---|---|---|---|---|
| AC-001 | List creation persists. | TC-004 | Covered | Created list queried from board relationship after request. |
| AC-002 | Ordering persists. | TC-001, TC-007 | Covered | Persisted positions checked after request. |
| AC-003 | Rename and completion toggle. | TC-005 | Covered | Route-level mutation asserted. |
| AC-004 | Archive/restore preserves tasks. | TC-001, TC-006 | Covered | Task relation checked after restore. |
| AC-005 | Viewer and archived-board restrictions. | TC-001, TC-003 | Covered | Viewer update and archived-parent store/update denied. |
| AC-006 | Completion timestamp semantics. | TC-002, TC-006 | Covered | Active, existing completed, archived, and soft-deleted task behavior checked. |
| AC-007 | No hard-delete endpoint. | TC-008 | Covered | Route registry inspected. |

## QA Traceability Matrix
| Requirement ID | AC ID | Test Case ID | Test Type | Priority | Coverage |
|---|---|---|---|---|---|
| FR-001 | AC-001 | TC-004 | Feature | High | Covered |
| FR-002 | AC-002 | TC-001, TC-007 | Feature | High | Covered |
| FR-003 | AC-004 | TC-001, TC-006 | Feature | High | Covered |
| FR-004 | AC-006 | TC-002, TC-006 | Feature | High | Covered |
| FR-005 | AC-005 | TC-001, TC-003 | Feature | High | Covered |
| NFR-001 | AC-007 | TC-008 | Route inspection | Medium | Covered |

## Planned Test Cases
| Test Case ID | Scenario | Expected Result | Type | Priority |
|---|---|---|---|---|
| TC-004 | Create list and fetch board again. | New list exists in board list props. | Feature | High |
| TC-005 | Rename and toggle completion via requests. | Name/state persist; timestamp service behavior is applied. | Feature | High |
| TC-006 | Archive a list containing a task, then restore. | Task remains related and available after restoration. | Feature | High |
| TC-007 | Submit duplicate, missing, or cross-board IDs to reorder. | Validation error; no positions change. | Feature | High |
| TC-008 | Attempt hard delete. | No list hard-delete route is registered. | Route inspection | Medium |
| TC-009 | Toggle completion with a soft-deleted task. | Soft-deleted task timestamp remains unchanged. | Feature | Medium |

## Extra or Conflicting Test Cases
| Test Case ID | Issue Type | Reason | Required Action |
|---|---|---|---|
| — | None | Existing tests align with confirmed semantics. | None |

## Edge Cases and Negative Tests
| ID | Scenario | Expected Handling | Covered By |
|---|---|---|---|
| EC-001 | Reorder contains duplicate, missing, or foreign list IDs. | Reject without partial updates. | Partial; missing direct assertion |
| EC-002 | Viewer mutates a list. | Forbidden. | TC-001 |
| EC-003 | List belongs to archived board. | Forbidden. | TC-003 |
| EC-004 | Restore list under inactive/unauthorized board. | Forbidden or not found. | Planned |
| EC-005 | Completion update includes archived or soft-deleted tasks. | Leave their timestamps unchanged. | Partial; soft-deleted missing |
| EC-006 | Archived list is restored with tasks. | Keep tasks intact. | Partial; child assertion missing |

## Open Questions
- None blocking. User confirmed completion behavior.

## Implementation Readiness
- Ready for architecture: Yes
- Ready for implementation: Yes
- Blocking gaps: None
