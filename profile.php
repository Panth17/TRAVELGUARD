<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user=tg_require_user();
$pageTitle='Profile & Travel Workspace';$noIndex=true;$appLayout=true;$activeApp='settings';$appTitle='Profile & Settings';$breadcrumbs=[['Workspace',url('dashboard.php')],['Profile & Settings',null]];
$pageStyles=[asset('css/app.css'),asset('css/profile.css'),asset('css/app-refresh.css')];
$pageScripts=[asset('js/app-shell.js'),asset('js/profile.js')];
require __DIR__.'/includes/header.php';
?>
<div class="pf-wrap">
 <header class="pf-heading"><div><p class="pf-eyebrow">YOUR ACCOUNT</p><h1>Profile &amp; travel workspace</h1><p>Manage your account, preferences, saved destinations and trips.</p></div><a class="btn btn--outline" href="<?= e(url('dashboard.php')) ?>">Back to dashboard</a></header>
 <div class="pf-alert" id="pf-message" role="status" aria-live="polite" hidden></div>
 <section class="card pf-card" aria-labelledby="profile-title"><div class="pf-card-head"><div><h2 id="profile-title">Personal information</h2><p>Update the details associated with your account.</p></div></div>
  <form id="pf-profile" class="pf-grid">
   <label>Display name<input name="display_name" required minlength="2" maxlength="160" autocomplete="name"></label>
   <label>Email address<input name="email" type="email" required maxlength="254" autocomplete="email"></label>
   <label>First name<input name="first_name" maxlength="100"></label><label>Last name<input name="last_name" maxlength="100"></label>
   <label>Phone number<input name="phone_number" type="tel" maxlength="32" autocomplete="tel"></label><label>Country code<input name="country_code" maxlength="2" placeholder="IN"></label>
   <div class="pf-actions"><button class="btn btn--primary" type="submit">Save profile</button></div>
  </form>
 </section>
 <section class="card pf-card" aria-labelledby="password-title"><div class="pf-card-head"><div><h2 id="password-title">Account security</h2><p>Use at least 12 characters for your new password.</p></div></div>
  <form id="pf-password" class="pf-grid"><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="new_password" type="password" minlength="12" maxlength="200" required autocomplete="new-password"></label><label>Confirm new password<input name="confirm_password" type="password" minlength="12" maxlength="200" required autocomplete="new-password"></label><div class="pf-actions"><button class="btn btn--primary" type="submit">Change password</button></div></form>
 </section>
 <section class="card pf-card" aria-labelledby="preferences-title"><div class="pf-card-head"><div><h2 id="preferences-title">Travel preferences</h2><p>Saved to your account and used to tailor your workspace.</p></div></div>
  <form id="pf-preferences" class="pf-grid">
   <label>Preferred region<select name="region"><option value="all">Any region</option><option>Asia</option><option>Europe</option><option>Middle East</option><option>Africa</option><option>Americas</option><option>Oceania</option></select></label>
   <label>Distance units<select name="units"><option value="km">Kilometres</option><option value="mi">Miles</option></select></label>
   <fieldset><legend>Travel types</legend><div class="pf-checks"><label><input type="checkbox" name="travel_types" value="Adventure"> Adventure</label><label><input type="checkbox" name="travel_types" value="Culture"> Culture</label><label><input type="checkbox" name="travel_types" value="Nature"> Nature</label><label><input type="checkbox" name="travel_types" value="Business"> Business</label><label><input type="checkbox" name="travel_types" value="Family"> Family</label><label><input type="checkbox" name="travel_types" value="Relaxation"> Relaxation</label></div></fieldset>
   <label>Interests (comma-separated)<input name="travel_interests" maxlength="500" placeholder="Food, museums, hiking"></label>
   <label>Accessibility / travel requirements<input name="accessibility" maxlength="500" placeholder="Optional requirements"></label>
   <label class="pf-inline"><input type="checkbox" name="notifications" value="1"> Enable account notifications</label>
   <div class="pf-actions"><button class="btn btn--primary" type="submit">Save preferences</button></div>
  </form>
 </section>
 <section class="card pf-card" aria-labelledby="saved-title"><div class="pf-card-head"><div><h2 id="saved-title">Saved destinations</h2><p>Only destinations saved to your account appear here.</p></div></div><div class="pf-list" id="pf-saved"><p class="text-muted">Loading saved destinations…</p></div>
  <form id="pf-save-destination" class="pf-inline-form"><label for="pf-destination">Add a destination</label><select id="pf-destination" name="destination_id" required><option value="">Choose a published destination</option></select><button class="btn btn--outline" type="submit">Save destination</button></form>
 </section>
 <section class="card pf-card" aria-labelledby="trips-title"><div class="pf-card-head"><div><h2 id="trips-title">My trips</h2><p>Create and manage your travel plans.</p></div></div>
  <form id="pf-trip" class="pf-grid"><input type="hidden" name="trip_id"><label>Trip name<input name="name" required minlength="2" maxlength="180"></label><label>Status<select name="trip_status"><option value="draft">Draft</option><option value="planned">Planned</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></label><label>Start date<input name="start_date" type="date"></label><label>End date<input name="end_date" type="date"></label><label>Destination<select name="destination_id"><option value="">No destination selected</option></select></label><label class="pf-span">Notes<textarea name="notes" rows="2" maxlength="5000"></textarea></label><div class="pf-actions"><button class="btn btn--primary" type="submit" id="pf-trip-submit">Create trip</button><button class="btn btn--outline" type="button" id="pf-trip-cancel" hidden>Cancel edit</button></div></form>
  <div class="pf-list" id="pf-trips"><p class="text-muted">Loading trips…</p></div>
 </section>
 <section class="card pf-card" aria-labelledby="activity-title"><div class="pf-card-head"><div><h2 id="activity-title">Recent account activity</h2><p>Recent actions recorded for your account.</p></div></div><div class="pf-list" id="pf-activity"></div></section>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
