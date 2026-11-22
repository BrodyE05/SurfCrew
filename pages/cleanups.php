<?php
$pageTitle   = 'SurfCrew - Beach Cleanups';
$currentPage = 'cleanups.php';
$pageCss     = 'cleanups.css';

// Spots for the "Surf spot" dropdown. These spot_id values match sample_data.sql.
// Replace this array with the query SELECT spot_id, name FROM spots ORDER BY name
// once this page is connected to the database.
$spots = [
    ['spot_id' => 1, 'name' => 'Cowell Beach'],
    ['spot_id' => 2, 'name' => 'Steamer Lane'],
    ['spot_id' => 3, 'name' => 'Pleasure Point'],
];
require __DIR__ . '/../includes/header.php';
?>

<section class="cleanup-page" aria-labelledby="cleanup-title">
  <!-- title and top action section -->
  <div class="cleanup-intro">
    <div>
      <h1 id="cleanup-title">Beach Cleanups</h1>
      <p>Help protect the coast. Find a cleanup nearby or organize one with your community.</p>
    </div>
    <a class="btn btn-primary host-top-button" href="#host-cleanup">Host a Cleanup</a>
  </div>

  <!-- search/filter controls. placeholder display until backend filtering added) -->
  <form class="cleanup-filters" aria-label="Find cleanup events" onsubmit="return false;">
    <div class="field">
      <label for="filter-location">Location</label>
      <select id="filter-location" name="location">
        <option value="" selected>All spots</option>
        <?php foreach ($spots as $spot): ?>
          <option value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"><?= htmlspecialchars((string) $spot['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="filter-date">Date</label>
      <input id="filter-date" name="date" type="date">
    </div>
    <div class="filter-actions">
      <button class="btn btn-secondary" type="button">Apply filters</button>
      <button class="btn btn-secondary" type="reset">Reset</button>
    </div>
  </form>

  <div class="cleanup-columns">
    <!-- left column: events list -->
    <section class="events-column" aria-labelledby="events-title">
      <div class="events-toolbar">
        <div class="events-heading">
          <h2 id="events-title">Available events</h2>
          <div class="event-tabs" aria-label="Event categories">
            <button type="button" class="event-tab active" aria-pressed="true">Available</button>
            <button type="button" class="event-tab" aria-pressed="false">Hosted</button>
          </div>
        </div>
        <p class="event-sort">1 events · Soonest first</p>
      </div>

      <article class="cleanup-event card">
        <h3>Keep Pleasure Point clean</h3>
        <p>Pleasure Point, Santa Cruz - East Cliff stairs</p>
        <p>Nov 21, 2026 · 10:00 AM · Estimated duration: 90 minutes</p>
        <p>Registered: 12 / 25 participants</p>
        <div class="event-bottom">
          <p>Registration deadline: Nov 19, 2026</p>
          <button type="button" class="btn btn-primary registered-button" disabled>Registered ✓</button>
        </div>
      </article>
    </section>

    <!-- right column: event hosting. no database connection -->
    <section class="host-panel card" id="host-cleanup" aria-labelledby="host-title">
      <h2 id="host-title">Host a Cleanup</h2>
      <p class="verification-note">Hosting requires a verified account.</p>

      <form class="host-form" onsubmit="return false;">
        <div class="field">
          <label for="event-title">Event title</label>
          <input id="event-title" name="title" type="text" placeholder="e.g. Weekend beach cleanup" required>
        </div>
        <div class="field">
          <label for="spot_id">Surf spot</label>
          <select id="spot_id" name="spot_id" required>
            <option value="" disabled selected>Choose a spot</option>
            <?php foreach ($spots as $spot): ?>
              <option value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"><?= htmlspecialchars($spot['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="event-date">Date</label>
          <input id="event-date" name="event_date" type="date" required>
        </div>
        <div class="field">
          <label for="event-time">Start time</label>
          <input id="event-time" name="start_time" type="time" required>
        </div>
        <div class="field">
          <label for="event-duration">Duration</label>
          <select id="event-duration" name="duration">
            <option value="30">30 minutes</option>
            <option value="60">1 hour</option>
            <option value="90">90 minutes</option>
            <option value="120" selected>2 hours</option>
            <option value="180">3 hours</option>
          </select>
        </div>
        <div class="field">
          <label for="event-capacity">Maximum number of participants</label>
          <input id="event-capacity" name="capacity" type="number" min="1" value="30" required>
        </div>
        <div class="field full-width">
          <label for="event-deadline">Registration deadline</label>
          <input id="event-deadline" name="deadline" type="date" required>
        </div>
        <div class="field full-width">
          <label for="event-description">Event description</label>
          <textarea id="event-description" name="description" rows="3" placeholder="Describe the cleanup, meeting point, and what to bring." required></textarea>
        </div>
        <div class="full-width">
          <button type="button" class="btn btn-primary">Create Event</button>
        </div>
      </form>
      <p class="host-tip">Bring reusable gloves and water. Event hosts share supplies and meeting instructions after registration.</p>
    </section>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
