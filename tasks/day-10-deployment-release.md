# Day 10 — Deployment preparation and release

**Depends on:** Day 9 verification and confirmed hosting requirements.

## Tasks

- [ ] Document actual PHP, Node, MySQL, and extension requirements from the installed application; confirm compatibility with the selected host.
- [ ] Verify a reproducible local or CI asset build and production Composer installation; do not upload `node_modules`.
- [ ] Prepare a production environment example without secrets, covering app, database, session, cache, queue, mail, HTTPS, and cookies.
- [ ] Document Laravel's public document root, writable directories, private-file access controls, and HTTPS checks.
- [ ] Document backup/restore, approved migration and rollback procedures, admin bootstrap, optional scheduler/queue setup, and post-deployment smoke tests.
- [ ] Produce the release summary and known limitations; deploy, tag, or commit only when explicitly authorized.

## Acceptance

- [ ] Deployment instructions are reproducible and the local production build is verified.
- [ ] Actual deployment is complete only after authorization, execution, and smoke tests.
