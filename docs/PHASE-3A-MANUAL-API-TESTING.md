# TRAVELGUARD Phase 3A — Manual API verification

These checks require the user's running Laragon + MySQL 8 environment, migration 009 applied, an administrator account and at least one published destination with valid coordinates.

## 1. Open an administrator session

1. Start Laragon Apache and MySQL.
2. Open `http://localhost/test/login.php`.
3. Sign in as the existing administrator.
4. Open `http://localhost/test/admin.php`.
5. Open browser Developer Tools → Console.

## 2. Check administrator status endpoint

```javascript
const statusResponse = await fetch('/test/api/admin-weather.php', {
  credentials: 'same-origin'
});
const statusBody = await statusResponse.json();
console.log(statusResponse.status, statusBody);
```

Expected: HTTP 200 and a success envelope with provider status, published destination count, update counts and per-destination rows. A new installation may report `connection_status: not_tested` until the first weather request.

## 3. Obtain the existing CSRF token

```javascript
const authResponse = await fetch('/test/api/auth.php', {
  credentials: 'same-origin'
});
const authBody = await authResponse.json();
const csrfToken = authBody.data?.csrf_token ?? authBody.csrf_token;
console.log('CSRF token available:', Boolean(csrfToken));
```

Do not paste or share the token. It is session-specific.

## 4. Refresh one published destination

Replace `123` with a published destination ID from the admin table:

```javascript
const refreshResponse = await fetch('/test/api/admin-weather.php', {
  method: 'POST',
  credentials: 'same-origin',
  headers: {
    'Content-Type': 'application/json',
    'X-CSRF-Token': csrfToken
  },
  body: JSON.stringify({ destination_id: 123 })
});
const refreshBody = await refreshResponse.json();
console.log(refreshResponse.status, refreshBody);
```

Expected: HTTP 200 and a success result with the observation ID and weather score. If Open-Meteo or the network is unavailable, expect a safe HTTP 503 response. The last successful observation must remain unchanged.

## 5. Negative authorization and CSRF tests

- Sign out, then request `GET /test/api/admin-weather.php`: expected HTTP 401.
- Sign in as a normal user, then request it: expected HTTP 403.
- As an administrator, POST without `X-CSRF-Token`: expected HTTP 419.
- POST with an invalid/non-published destination ID: expected HTTP 404 or 422.
- POST more than the configured manual-refresh rate: expected HTTP 429.

Use a separate browser profile or private window for the normal-user test so you do not replace the administrator session.

## 6. Verify persisted data

Run these read-only queries in phpMyAdmin:

```sql
SELECT d.city, d.country, s.last_attempt_at, s.last_success_at,
       s.last_error_code, s.consecutive_failures,
       o.observed_at, o.valid_until, o.weather_risk_score, o.weather_risk_level
FROM destinations d
LEFT JOIN weather_sync_state s ON s.destination_id = d.id
LEFT JOIN weather_observations o ON o.id = s.last_observation_id
WHERE d.status = 'published'
ORDER BY d.city;

SELECT d.city, o.requested_at, o.observed_at, o.weather_risk_score,
       o.weather_risk_level, o.weather_condition, o.source_url
FROM weather_observations o
JOIN destinations d ON d.id = o.destination_id
ORDER BY o.id DESC
LIMIT 50;
```

A failed refresh must not create an observation row or replace `last_observation_id`.

## 7. Verify the public destination page

Open `http://localhost/test/destination.php?place=<published-slug>`.

Confirm the page labels weather risk separately from the overall travel risk score, shows units and timestamps, identifies stale data, attributes Open-Meteo, and does not display an overall score unless the Phase 2 assessment is complete, published and unexpired.

## 8. External API check

The configured endpoint is `https://api.open-meteo.com/v1/forecast`. The application builds its query from each published destination's stored coordinates. The exact URL can be inspected in the browser Network panel after a manual refresh. Do not share destination-specific query URLs if they expose location data you do not wish to publish.
