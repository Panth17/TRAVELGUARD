<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = tg_require_user();

$pageTitle = 'Advanced Trip Planner';
$pageDescription = 'Build and manage multi-stop travel itineraries.';

$appLayout = true;
$activeApp = 'trips';
$appTitle = 'Advanced Trip Planner';

$breadcrumbs = [
    [
        'label' => 'Workspace',
        'href' => url('dashboard.php')
    ],
    [
        'label' => 'Trip Planner',
        'href' => null
    ]
];

/*
|--------------------------------------------------------------------------
| Shared application styles + Phase 5 planner styles
|--------------------------------------------------------------------------
*/
$pageStyles = [
    asset('css/app.css'),
    asset('css/app-refresh.css'),
    asset('css/trip-planner.css')
];

/*
|--------------------------------------------------------------------------
| Shared application JavaScript + Phase 5 planner JavaScript
|--------------------------------------------------------------------------
*/
$pageScripts = [
    asset('js/app-shell.js'),
    asset('js/trip-planner.js')
];

require __DIR__ . '/includes/header.php';
?>

<section class="tp-page">

    <!-- Hero -->
    <div class="tp-hero">
        <div>
            <span class="tp-eyebrow">PHASE 5 · TRIP PLANNING</span>

            <h1>Plan your next journey</h1>

            <p>
                Build a multi-stop itinerary, organize travel dates
                and keep your estimated budget in one place.
            </p>
        </div>

        <div class="tp-hero-mark" aria-hidden="true">✦</div>
    </div>

    <!-- Status messages -->
    <div
        id="tp-message"
        class="tp-message"
        role="status"
        aria-live="polite"
        hidden
    ></div>

    <!-- Trip and stop forms -->
    <div class="tp-layout">

        <!-- Create / Edit Trip -->
        <section class="tp-panel tp-form-panel">

            <div class="tp-panel-head">
                <div>
                    <span class="tp-eyebrow">YOUR ITINERARY</span>
                    <h2>Create or edit a trip</h2>
                </div>

                <span class="tp-step">01</span>
            </div>

            <form id="tp-trip-form" class="tp-form">

                <input type="hidden" name="trip_id">

                <label class="tp-wide">
                    Trip name

                    <input
                        name="name"
                        required
                        minlength="2"
                        maxlength="180"
                        placeholder="e.g. Himachal Adventure Escape"
                    >
                </label>

                <label>
                    Starting location

                    <input
                        name="origin"
                        maxlength="180"
                        placeholder="Ahmedabad"
                    >
                </label>

                <label>
                    Travel mode

                    <select name="travel_mode">
                        <option value="mixed">Mixed / not decided</option>
                        <option value="car">Car</option>
                        <option value="bus">Bus</option>
                        <option value="train">Train</option>
                        <option value="flight">Flight</option>
                        <option value="other">Other</option>
                    </select>
                </label>

                <label>
                    Start date

                    <input name="start_date" type="date">
                </label>

                <label>
                    End date

                    <input name="end_date" type="date">
                </label>

                <label>
                    Trip status

                    <select name="trip_status">
                        <option value="draft">Draft</option>
                        <option value="planned">Planned</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </label>

                <label>
                    Budget amount

                    <input
                        name="budget_amount"
                        type="number"
                        min="0"
                        step="0.01"
                        placeholder="25000"
                    >
                </label>

                <label>
                    Currency

                    <select name="budget_currency">
                        <option value="INR">INR ₹</option>
                        <option value="USD">USD $</option>
                        <option value="EUR">EUR €</option>
                        <option value="AED">AED</option>
                        <option value="GBP">GBP £</option>
                    </select>
                </label>

                <label class="tp-wide">
                    Trip notes

                    <textarea
                        name="notes"
                        rows="3"
                        maxlength="5000"
                        placeholder="Accommodation, booking references, things to remember…"
                    ></textarea>
                </label>

                <div class="tp-actions tp-wide">

                    <button
                        class="btn btn--primary"
                        id="tp-save-trip"
                        type="submit"
                    >
                        Create trip
                    </button>

                    <button
                        class="btn btn--outline"
                        id="tp-cancel-edit"
                        type="button"
                        hidden
                    >
                        Cancel edit
                    </button>

                </div>

            </form>
        </section>

        <!-- Add Destination Stop -->
        <section class="tp-panel tp-stop-panel">

            <div class="tp-panel-head">
                <div>
                    <span class="tp-eyebrow">BUILD YOUR ROUTE</span>
                    <h2>Add a destination stop</h2>
                </div>

                <span class="tp-step">02</span>
            </div>

            <form id="tp-stop-form" class="tp-form">

                <input type="hidden" name="stop_id">

                <label class="tp-wide">
                    Select trip

                    <select
                        name="trip_id"
                        id="tp-stop-trip"
                        required
                    >
                        <option value="">
                            Create or select a trip first
                        </option>
                    </select>
                </label>

                <label class="tp-wide">
                    Destination

                    <select
                        name="destination_id"
                        id="tp-destination"
                        required
                    >
                        <option value="">
                            Select published destination
                        </option>
                    </select>
                </label>

                <label>
                    Visit date

                    <input
                        name="planned_visit_date"
                        type="date"
                    >
                </label>

                <label>
                    Transport to stop

                    <select name="transport_mode">
                        <option value="other">Not decided</option>
                        <option value="car">Car</option>
                        <option value="bus">Bus</option>
                        <option value="train">Train</option>
                        <option value="flight">Flight</option>
                        <option value="boat">Boat</option>
                        <option value="walk">Walk</option>
                    </select>
                </label>

                <label class="tp-wide">
                    Activity / plan

                    <input
                        name="activity_title"
                        maxlength="180"
                        placeholder="Sightseeing, trekking, museum visit…"
                    >
                </label>

                <label>
                    Estimated cost

                    <input
                        name="estimated_cost"
                        type="number"
                        min="0"
                        step="0.01"
                        placeholder="3000"
                    >
                </label>

                <label>
                    Currency

                    <select name="currency">
                        <option value="INR">INR ₹</option>
                        <option value="USD">USD $</option>
                        <option value="EUR">EUR €</option>
                        <option value="AED">AED</option>
                    </select>
                </label>

                <label class="tp-wide">
                    Stop notes

                    <textarea
                        name="notes"
                        rows="2"
                        maxlength="1000"
                        placeholder="Local transport, timings, reservation notes…"
                    ></textarea>
                </label>

                <div class="tp-actions tp-wide">

                    <button
                        class="btn btn--primary"
                        id="tp-save-stop"
                        type="submit"
                    >
                        Add stop to itinerary
                    </button>

                    <button
                        class="btn btn--outline"
                        id="tp-cancel-stop-edit"
                        type="button"
                        hidden
                    >
                        Cancel edit
                    </button>

                </div>

            </form>
        </section>

    </div>

    <!-- Trips workspace -->
    <section class="tp-section">

        <div class="tp-section-head">

            <div>
                <span class="tp-eyebrow">TRAVEL WORKSPACE</span>

                <h2>Your trips</h2>

                <p>
                    Review your routes, stops and estimated costs.
                </p>
            </div>

            <button
                class="btn btn--outline btn--sm"
                id="tp-refresh"
                type="button"
            >
                Refresh
            </button>

        </div>

        <div id="tp-trips" class="tp-trips">
            <p class="tp-empty">Loading your trips…</p>
        </div>

    </section>

    <!-- Disclaimer -->
    <p class="tp-disclaimer">
        Budget and travel duration are user-provided estimates.
        TravelGuard does not make bookings or guarantee route
        conditions. Check current transport schedules and official
        safety information before departure.
    </p>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
