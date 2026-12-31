# Manual Browser Checklist (Laragon)

- [ ] Admin login works; non-admin cannot access `/api/admin-disaster.php`.
- [ ] CSRF-less POST to the disaster admin API is rejected.
- [ ] Existing destination management, login, dashboard, and risk pages still load.
- [ ] Published destination detail displays weather, health, security, and disaster sections separately.
- [ ] Missing provider data is labelled unavailable/incomplete, not zero.
- [ ] A fresh disaster sync inserts draft events; public page does not expose them.
- [ ] Admin GET on `/api/admin-disaster.php` lists events, sync status, and candidate mappings.
- [ ] `verify` action records source verification.
- [ ] `associate` with `verified` records geographic review for one destination.
- [ ] `publish` is rejected until at least one destination mapping is verified.
- [ ] Published event is visible only on the verified mapped destination.
- [ ] `archive` removes it from public display.
- [ ] Expired/closed events and provider failures are handled without deleting prior data.
- [ ] Test viewport widths 360, 390, 430, 768, 1024, 1366, 1440, and 1920 px.
