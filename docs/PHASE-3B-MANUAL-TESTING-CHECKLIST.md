# Phase 3B Manual Testing Checklist — Laragon

- [ ] Back up `travelguard` and the project before migration.
- [ ] Confirm migrations 001–009 applied and 010 pending; run dry-run; apply migration manually.
- [ ] Admin login required to open `admin.php` and `api/admin-health.php`.
- [ ] Non-admin request is rejected; unauthenticated request is rejected.
- [ ] POST without valid CSRF token returns 419; repeated writes are rate limited.
- [ ] WHO refresh returns imported/skipped counts; imported rows have `status=draft`, unknown severity, unconfirmed status and unreviewed geography.
- [ ] A malformed/failed provider response does not delete existing advisories; sync state records failure.
- [ ] Edit a draft, choose a geographic area, reviewed severity/level, confirmation, publication date, validity, source URL and one or more published destinations.
- [ ] Publish a complete advisory; confirm it appears on only associated public destination pages.
- [ ] Attempt publish without a destination association; it must fail.
- [ ] Attempt publish without severity, advisory level or publication date; it must fail.
- [ ] Expire an advisory; public page must not show it as current.
- [ ] Verify unknown severity, missing level/date, invalid date or expired validity returns no numeric health score.
- [ ] Verify no active advisory is described as not verified safe.
- [ ] Verify no successful source sync is displayed as unavailable, not zero risk.
- [ ] Verify existing Phase 1 destination pages, Phase 2 assessments and Phase 3A weather panel/scheduler continue to work.
- [ ] If configuring the hourly health task, verify it does not alter the existing weather task.
