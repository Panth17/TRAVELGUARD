# Windows Task Scheduler — Phase 3

Run Task Scheduler as the Windows account that has access to Laragon and the project folder. Use `C:\laragon\bin\php\php-8.3.x\php.exe` (select the actual installed PHP path from Laragon).

For each task, set **Program/script** to the PHP executable, **Add arguments** to the script path, and **Start in** to `C:\laragon\www\test`.

| Task | Arguments | Suggested trigger |
|---|---|---|
| TravelGuard Weather | `cli/weather-sync.php` | Every 3 hours |
| TravelGuard WHO Health | `cli/health-sync.php` | Hourly |
| TravelGuard Security Review Status | `cli/security-sync.php` | Every 6 hours |
| TravelGuard Disaster | `cli/disaster-sync.php` | Hourly |

Optional combined task: `cli/risk-sync-all.php`. Do not schedule the combined task at the same time as all individual tasks; choose either the individual schedule or combined schedule to avoid unnecessary duplicate work. Existing weather/health scheduled tasks should be inspected before adding replacements.

Manual forced refresh:

```bat
php cli/weather-sync.php --force
php cli/health-sync.php --force
php cli/disaster-sync.php --force
php cli/risk-sync-all.php --force --limit=50
```

`--limit` is accepted by the combined job and disaster job for compatibility; disaster provider result caps are currently provider-side (500). `--offset` is supported by the weather job only. Check `storage/logs/app.log` after a failed run. Do not expose logs publicly.
