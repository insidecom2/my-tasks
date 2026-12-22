# Day 9 — Testing, security, and responsive UI

**Depends on:** Days 1–8 implemented and individually verified.

## Tasks

- [ ] Run the full backend suite, production frontend build, and installed lint and type-check commands; report failures accurately.
- [ ] Add focused regression coverage for role precedence, direct URLs, nested ID tampering, registration privilege escalation, archived parents, membership revocation, and transaction rollback.
- [ ] Verify CSRF, validation, escaped descriptions, mass-assignment boundaries, and secrets handling.
- [ ] Review N+1 queries, eager loading, indexes, loading/empty/error states, and desktop/mobile usability.
- [ ] Smoke test login → workspace → board → list → task → move → label → checklist → archive → restore.

## Acceptance

- [ ] Tests and build pass, critical security issues are resolved, and the UI is usable on desktop and mobile.
- [ ] Report any manual checks that could not be performed.
