
<?php
$pageTitle   = 'SurfCrew - Beach Cleanups';
$currentPage = 'cleanups.php';
$pageCss     = 'cleanups.css';

// Spots for the "Surf spot" dropdown. These spot_id values match sample_data.sql.
// Replace this array with the query SELECT spot_id, name FROM spots ORDER BY name
// once this page is connected to the database.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/../includes/db.php';

$spots = $pdo->query(
    'SELECT spot_id, name FROM spots ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

// Identify the logged-in user from the existing account page session.
$userId = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : null;

$isVerified = false;

if ($userId !== null) {
    $userStmt = $pdo->prepare(
        'SELECT is_verified FROM users WHERE user_id = ?'
    );
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $userId = null;
    } else {
        $isVerified = (bool) $user['is_verified'];
    }
}

if (empty($_SESSION['cleanup_csrf'])) {
    $_SESSION['cleanup_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$old = [];

// Keep track of the selected tab and filters.
$view = $_GET['view'] ?? 'available';
$view = $view === 'hosted' ? 'hosted' : 'available';

$filterLocation = $_GET['location'] ?? '';
$filterDate = $_GET['date'] ?? '';

if (!is_string($filterLocation)) {
    $filterLocation = '';
}

if (!is_string($filterDate)) {
    $filterDate = '';
}

// Return to the correct tab after registering or unregistering.
$returnView = $_POST['return_view'] ?? 'available';
$returnView = $returnView === 'hosted' ? 'hosted' : 'available';

$returnLocation = $_POST['return_location'] ?? '';
$returnDate = $_POST['return_date'] ?? '';

if (!is_string($returnLocation)) {
    $returnLocation = '';
}

if (!is_string($returnDate)) {
    $returnDate = '';
}

function cleanupRedirect($status, $view, $location, $date) {
    $params = http_build_query([
        'status' => $status,
        'view' => $view,
        'location' => $location,
        'date' => $date
    ]);

    header('Location: cleanups.php?' . $params . '#events-title');
    exit;
}

// Save a new cleanup when a verified user submits the hosting form.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'create_cleanup'
) {
    $field = function ($key) {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };

    foreach ([
        'title', 'spot_id', 'event_date', 'start_time',
        'duration', 'capacity', 'deadline', 'description'
    ] as $key) {
        $old[$key] = $field($key);
    }

    if (!hash_equals($_SESSION['cleanup_csrf'], $field('csrf_token'))) {
        $errors[] = 'Invalid form submission. Refresh and try again.';
    }

    if (!$userId || !$isVerified) {
        $errors[] = 'You must log in with a verified account to host a cleanup.';
    }

    if ($old['title'] === '' || mb_strlen($old['title']) > 120) {
        $errors[] = 'Enter an event title (120 characters max).';
    }

    $spotId = filter_var($old['spot_id'], FILTER_VALIDATE_INT);

    if (
        !$spotId ||
        !in_array(
            $spotId,
            array_map('intval', array_column($spots, 'spot_id')),
            true
        )
    ) {
        $errors[] = 'Choose a valid surf spot.';
    }

    $duration = filter_var($old['duration'], FILTER_VALIDATE_INT);

    if (!in_array($duration, [30, 60, 90, 120, 180], true)) {
        $errors[] = 'Choose a valid duration.';
    }

    $capacity = filter_var($old['capacity'], FILTER_VALIDATE_INT);

    if ($capacity === false || $capacity < 1 || $capacity > 10000) {
        $errors[] = 'Enter a participant limit between 1 and 10000.';
    }

    $eventDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $old['event_date']
    );

    $deadline = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $old['deadline']
    );

    $today = new DateTimeImmutable('today');

    if (
        !$eventDate ||
        $eventDate->format('Y-m-d') !== $old['event_date'] ||
        $eventDate < $today
    ) {
        $errors[] = 'Choose a valid upcoming event date.';
    }

    if (
        !$deadline ||
        $deadline->format('Y-m-d') !== $old['deadline'] ||
        $deadline < $today ||
        ($eventDate && $deadline > $eventDate)
    ) {
        $errors[] = 'Registration deadline must be between today and the event date.';
    }

    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $old['start_time'])) {
        $errors[] = 'Choose a valid start time.';
    }

    if (
        $old['description'] === '' ||
        mb_strlen($old['description']) > 5000
    ) {
        $errors[] = 'Enter an event description (5000 characters max).';
    }

    if (!$errors) {
        $insert = $pdo->prepare(
            'INSERT INTO cleanups
                (host_id, spot_id, title, event_date, start_time,
                 duration_minutes, max_participants,
                 registration_deadline, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $insert->execute([
            $userId,
            $spotId,
            $old['title'],
            $old['event_date'],
            $old['start_time'],
            $duration,
            $capacity,
            $old['deadline'],
            $old['description']
        ]);

        cleanupRedirect('created', 'hosted', '', '');
    }
}

// Register a logged-in user for a cleanup event.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'register_cleanup'
) {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedId = $_POST['cleanup_id'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['cleanup_csrf'], $submittedToken)
    ) {
        $errors[] = 'Invalid registration request.';
    }

    if (!$userId) {
        $errors[] = 'Please log in before registering for a cleanup.';
    }

    $cleanupId = filter_var($submittedId, FILTER_VALIDATE_INT);

    if (!$cleanupId || $cleanupId < 1) {
        $errors[] = 'Invalid cleanup event.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare(
                'SELECT cleanup_id, event_date,
                        registration_deadline, max_participants
                 FROM cleanups
                 WHERE cleanup_id = ?
                 FOR UPDATE'
            );

            $check->execute([$cleanupId]);
            $cleanup = $check->fetch(PDO::FETCH_ASSOC);

            if (!$cleanup) {
                $errors[] = 'Cleanup event not found.';
            } elseif (
                $cleanup['event_date'] < date('Y-m-d') ||
                $cleanup['registration_deadline'] < date('Y-m-d')
            ) {
                $errors[] = 'Registration has closed for this event.';
            } else {
                $alreadyStmt = $pdo->prepare(
                    'SELECT signup_id
                     FROM cleanup_signups
                     WHERE cleanup_id = ? AND user_id = ?'
                );

                $alreadyStmt->execute([$cleanupId, $userId]);

                if ($alreadyStmt->fetch()) {
                    $errors[] = 'You are already registered for this cleanup.';
                } else {
                    $countStmt = $pdo->prepare(
                        'SELECT COUNT(*)
                         FROM cleanup_signups
                         WHERE cleanup_id = ?'
                    );

                    $countStmt->execute([$cleanupId]);
                    $currentCount = (int) $countStmt->fetchColumn();

                    if ($currentCount >= (int) $cleanup['max_participants']) {
                        $errors[] = 'This cleanup is already full.';
                    } else {
                        $register = $pdo->prepare(
                            'INSERT INTO cleanup_signups
                                (cleanup_id, user_id)
                             VALUES (?, ?)'
                        );

                        $register->execute([$cleanupId, $userId]);
                    }
                }
            }

            if ($errors) {
                $pdo->rollBack();
            } else {
                $pdo->commit();

                cleanupRedirect(
                    'registered',
                    $returnView,
                    $returnLocation,
                    $returnDate
                );
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $errors[] = 'You are already registered for this cleanup.';
            } else {
                error_log($e->getMessage());
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

// Unregister the logged-in user from a cleanup event.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'unregister_cleanup'
) {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedId = $_POST['cleanup_id'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['cleanup_csrf'], $submittedToken)
    ) {
        $errors[] = 'Invalid unregister request.';
    }

    if (!$userId) {
        $errors[] = 'You must be logged in to unregister.';
    }

    $cleanupId = filter_var($submittedId, FILTER_VALIDATE_INT);

    if (!$cleanupId || $cleanupId < 1) {
        $errors[] = 'Invalid cleanup event.';
    }

    if (!$errors) {
        try {
            $deleteStmt = $pdo->prepare(
                'DELETE FROM cleanup_signups
                 WHERE cleanup_id = ?
                   AND user_id = ?'
            );

            $deleteStmt->execute([$cleanupId, $userId]);

            if ($deleteStmt->rowCount() > 0) {
                cleanupRedirect(
                    'unregistered',
                    $returnView,
                    $returnLocation,
                    $returnDate
                );
            } else {
                $errors[] = 'You are not registered for this cleanup.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to unregister. Please try again.';
        }
    }
}

// Apply optional location and date filters to upcoming cleanup events.
$conditions = ['c.event_date >= CURDATE()'];
$params = [];

if ($filterLocation !== '') {
    $selectedSpotId = filter_var(
        $filterLocation,
        FILTER_VALIDATE_INT
    );

    if ($selectedSpotId !== false && $selectedSpotId > 0) {
        $conditions[] = 'c.spot_id = ?';
        $params[] = $selectedSpotId;
    } else {
        $conditions[] = '1 = 0';
    }
}

if ($filterDate !== '') {
    $selectedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $filterDate
    );

    if (
        $selectedDate &&
        $selectedDate->format('Y-m-d') === $filterDate
    ) {
        $conditions[] = 'c.event_date = ?';
        $params[] = $filterDate;
    } else {
        $conditions[] = '1 = 0';
    }
}

// Hosted tab only shows events created by the logged-in user.
if ($view === 'hosted') {
    $conditions[] = 'c.host_id = ?';
    $params[] = $userId ?? 0;
}

$eventSql = '
    SELECT
        c.cleanup_id,
        c.host_id,
        c.title,
        c.event_date,
        c.start_time,
        c.duration_minutes,
        c.max_participants,
        c.registration_deadline,
        c.description,
        s.name AS spot_name,
        s.city,
        u.display_name AS host_name,

        (SELECT COUNT(*)
         FROM cleanup_signups cs
         WHERE cs.cleanup_id = c.cleanup_id)
         AS registered_count,

        (SELECT COUNT(*)
         FROM cleanup_signups mine
         WHERE mine.cleanup_id = c.cleanup_id
           AND mine.user_id = ?)
         AS is_registered

    FROM cleanups c
    JOIN spots s ON s.spot_id = c.spot_id
    JOIN users u ON u.user_id = c.host_id
    WHERE ' . implode(' AND ', $conditions) . '
    ORDER BY c.event_date, c.start_time';

$eventStmt = $pdo->prepare($eventSql);

$eventStmt->execute(
    array_merge([$userId ?? 0], $params)
);

$events = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

// Preserve selected filters when switching tabs.
$availableUrl = 'cleanups.php?' . http_build_query([
    'view' => 'available',
    'location' => $filterLocation,
    'date' => $filterDate
]);

$hostedUrl = 'cleanups.php?' . http_build_query([
    'view' => 'hosted',
    'location' => $filterLocation,
    'date' => $filterDate
]);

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

  <!-- search/filter controls. This GET form is applied in the event query above. -->
  <form class="cleanup-filters" method="get" action="cleanups.php" aria-label="Find cleanup events">
    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">

    <div class="field">
      <label for="filter-location">Location</label>
      <select id="filter-location" name="location">
        <option value="">All spots</option>

        <?php foreach ($spots as $spot): ?>
          <option
            value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"
            <?= $filterLocation === (string) $spot['spot_id'] ? 'selected' : '' ?>
          >
            <?= htmlspecialchars((string) $spot['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="filter-date">Date</label>
      <input
        id="filter-date"
        name="date"
        type="date"
        value="<?= htmlspecialchars($filterDate) ?>"
      >
    </div>

    <div class="filter-actions">
      <button class="btn btn-secondary" type="submit">Apply filters</button>
      <a class="btn btn-secondary" href="cleanups.php?view=<?= htmlspecialchars($view) ?>">Reset</a>
    </div>
  </form>

  <div class="cleanup-columns">
    <!-- left column: events list -->
    <section class="events-column" aria-labelledby="events-title">
      <div class="events-toolbar">
        <div class="events-heading">
          <h2 id="events-title">
            <?= $view === 'hosted' ? 'Hosted events' : 'Available events' ?>
          </h2>

          <div class="event-tabs" aria-label="Event categories">
            <a
              href="<?= htmlspecialchars($availableUrl) ?>"
              class="event-tab <?= $view === 'available' ? 'active' : '' ?>"
              style="text-decoration: none; display: inline-block;"
              <?= $view === 'available' ? 'aria-current="page"' : '' ?>
            >
              Available
            </a>

            <a
              href="<?= htmlspecialchars($hostedUrl) ?>"
              class="event-tab <?= $view === 'hosted' ? 'active' : '' ?>"
              style="text-decoration: none; display: inline-block;"
              <?= $view === 'hosted' ? 'aria-current="page"' : '' ?>
            >
              Hosted
            </a>
          </div>
        </div>

        <p class="event-sort">
          <?= count($events) ?> events · Soonest first
        </p>
      </div>

      <?php if (($_GET['status'] ?? '') === 'created'): ?>
        <p role="status">Cleanup event created successfully!</p>
      <?php endif; ?>

      <?php if (($_GET['status'] ?? '') === 'registered'): ?>
        <p role="status">You successfully registered for the cleanup!</p>
      <?php endif; ?>

      <?php if (($_GET['status'] ?? '') === 'unregistered'): ?>
        <p role="status">You successfully unregistered from the cleanup.</p>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div role="alert">
          <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars($error) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($view === 'hosted' && !$userId): ?>
        <p><a href="account.php">Log in</a> to view your hosted events.</p>
      <?php elseif (!$events): ?>
        <p>
          <?= $view === 'hosted'
              ? 'You have no upcoming hosted cleanup events.'
              : 'No upcoming cleanup events found.' ?>
        </p>
      <?php endif; ?>

      <?php foreach ($events as $event): ?>
        <article class="cleanup-event card">
          <h3><?= htmlspecialchars($event['title']) ?></h3>

          <p>
            <?= htmlspecialchars($event['spot_name']) ?>,
            <?= htmlspecialchars($event['city']) ?>
          </p>

          <p>
            <?= date('M j, Y', strtotime($event['event_date'])) ?>
            ·
            <?= date('g:i A', strtotime($event['start_time'])) ?>
            · Estimated duration:
            <?= (int) $event['duration_minutes'] ?> minutes
          </p>

          <p>
            Registered:
            <?= (int) $event['registered_count'] ?>
            /
            <?= (int) $event['max_participants'] ?>
            participants
          </p>

          <div class="event-bottom">
            <p>
              Registration deadline:
              <?= date('M j, Y', strtotime($event['registration_deadline'])) ?>
            </p>

            <?php if ((int) $event['is_registered'] > 0): ?>

              <form method="post" action="cleanups.php#events-title">
                <input type="hidden" name="action" value="unregister_cleanup">
                <input
                  type="hidden"
                  name="csrf_token"
                  value="<?= htmlspecialchars($_SESSION['cleanup_csrf']) ?>"
                >
                <input
                  type="hidden"
                  name="cleanup_id"
                  value="<?= (int) $event['cleanup_id'] ?>"
                >
                <input type="hidden" name="return_view" value="<?= htmlspecialchars($view) ?>">
                <input type="hidden" name="return_location" value="<?= htmlspecialchars($filterLocation) ?>">
                <input type="hidden" name="return_date" value="<?= htmlspecialchars($filterDate) ?>">

                <button type="submit" class="btn btn-secondary">
                  Unregister
                </button>
              </form>

            <?php elseif ($view === 'hosted' && (int) $event['host_id'] === $userId): ?>

              <span class="meta">You are hosting this event</span>

            <?php elseif ($event['registration_deadline'] < date('Y-m-d')): ?>

              <button type="button" class="btn btn-secondary" disabled>
                Registration Closed
              </button>

            <?php elseif ((int) $event['registered_count'] >= (int) $event['max_participants']): ?>

              <button type="button" class="btn btn-secondary" disabled>
                Event Full
              </button>

            <?php elseif (!$userId): ?>

              <a href="account.php" class="btn btn-primary">
                Log in to Register
              </a>

            <?php else: ?>

              <form method="post" action="cleanups.php#events-title">
                <input type="hidden" name="action" value="register_cleanup">
                <input
                  type="hidden"
                  name="csrf_token"
                  value="<?= htmlspecialchars($_SESSION['cleanup_csrf']) ?>"
                >
                <input
                  type="hidden"
                  name="cleanup_id"
                  value="<?= (int) $event['cleanup_id'] ?>"
                >
                <input type="hidden" name="return_view" value="<?= htmlspecialchars($view) ?>">
                <input type="hidden" name="return_location" value="<?= htmlspecialchars($filterLocation) ?>">
                <input type="hidden" name="return_date" value="<?= htmlspecialchars($filterDate) ?>">

                <button type="submit" class="btn btn-primary">
                  Register
                </button>
              </form>

            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <!-- right column: event hosting. The form inserts a row into cleanups. -->
    <section class="host-panel card" id="host-cleanup" aria-labelledby="host-title">
      <h2 id="host-title">Host a Cleanup</h2>

      <p class="verification-note">
        Hosting requires a verified account.
      </p>

      <?php if ($errors): ?>
        <div role="alert">
          <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars($error) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!$userId): ?>
        <p><a href="account.php">Log in</a> to host a cleanup.</p>
      <?php elseif (!$isVerified): ?>
        <p>Your account must be verified before you can host a cleanup.</p>
      <?php endif; ?>

      <form class="host-form" method="post" action="cleanups.php#host-cleanup">
        <input type="hidden" name="action" value="create_cleanup">
        <input
          type="hidden"
          name="csrf_token"
          value="<?= htmlspecialchars($_SESSION['cleanup_csrf']) ?>"
        >

        <div class="field">
          <label for="event-title">Event title</label>
          <input
            id="event-title"
            name="title"
            type="text"
            placeholder="e.g. Weekend beach cleanup"
            maxlength="120"
            value="<?= htmlspecialchars($old['title'] ?? '') ?>"
            required
          >
        </div>

        <div class="field">
          <label for="spot_id">Surf spot</label>
          <select id="spot_id" name="spot_id" required>
            <option value="" disabled selected>Choose a spot</option>

            <?php foreach ($spots as $spot): ?>
              <option
                value="<?= htmlspecialchars((string) $spot['spot_id']) ?>"
                <?= ($old['spot_id'] ?? '') === (string) $spot['spot_id'] ? 'selected' : '' ?>
              >
                <?= htmlspecialchars($spot['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="event-date">Date</label>
          <input
            id="event-date"
            name="event_date"
            type="date"
            value="<?= htmlspecialchars($old['event_date'] ?? '') ?>"
            required
          >
        </div>

        <div class="field">
          <label for="event-time">Start time</label>
          <input
            id="event-time"
            name="start_time"
            type="time"
            value="<?= htmlspecialchars($old['start_time'] ?? '') ?>"
            required
          >
        </div>

        <div class="field">
          <label for="event-duration">Duration</label>
          <select id="event-duration" name="duration">
            <option value="30" <?= ($old['duration'] ?? '120') === '30' ? 'selected' : '' ?>>30 minutes</option>
            <option value="60" <?= ($old['duration'] ?? '120') === '60' ? 'selected' : '' ?>>1 hour</option>
            <option value="90" <?= ($old['duration'] ?? '120') === '90' ? 'selected' : '' ?>>90 minutes</option>
            <option value="120" <?= ($old['duration'] ?? '120') === '120' ? 'selected' : '' ?>>2 hours</option>
            <option value="180" <?= ($old['duration'] ?? '120') === '180' ? 'selected' : '' ?>>3 hours</option>
          </select>
        </div>

        <div class="field">
          <label for="event-capacity">Maximum number of participants</label>
          <input
            id="event-capacity"
            name="capacity"
            type="number"
            min="1"
            max="10000"
            value="<?= htmlspecialchars($old['capacity'] ?? '30') ?>"
            required
          >
        </div>

        <div class="field full-width">
          <label for="event-deadline">Registration deadline</label>
          <input
            id="event-deadline"
            name="deadline"
            type="date"
            value="<?= htmlspecialchars($old['deadline'] ?? '') ?>"
            required
          >
        </div>

        <div class="field full-width">
          <label for="event-description">Event description</label>
          <textarea
            id="event-description"
            name="description"
            rows="3"
            maxlength="5000"
            placeholder="Describe the cleanup, meeting point, and what to bring."
            required
          ><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
        </div>

        <div class="full-width">
          <button
            type="submit"
            class="btn btn-primary"
            <?= !$isVerified ? 'disabled' : '' ?>
          >
            Create Event
          </button>
        </div>
      </form>

      <p class="host-tip">
        Bring reusable gloves and water. Event hosts share supplies and meeting instructions after registration.
      </p>
    </section>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
