<?php
$pageTitle   = 'SurfCrew - Surf Lessons';
$currentPage = 'lessons.php';
$pageCss     = 'lessons.css';

require __DIR__ . '/../includes/db.php';   // gives us $pdo

session_start();
$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

$skills = ['Beginner', 'Intermediate', 'Advanced'];
$durations = [30 => '30 minutes', 60 => '1 hour', 90 => '1.5 hours', 120 => '2 hours'];
function e($text) {
    return htmlspecialchars((string) $text);
}

function formatDuration($minutes) {
    $minutes = (int) $minutes;
    if ($minutes % 60 === 0) {
        $h = $minutes / 60;
        return $h . ($h == 1 ? ' hour' : ' hours');
    }
    return $minutes . ' minutes';
}

function validDate($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function validTime($s) {
    $d = DateTime::createFromFormat('H:i', $s);
    return $d && $d->format('H:i') === $s;
}

// Messages shown after a redirect. Only these keys are allowed in the URL.
$messages = [
    'hosted'      => ['success', 'Your lesson was created and is now open for registration.'],
    'registered'  => ['success', 'You are registered for this lesson.'],
    'unregistered'=> ['success', 'You unregistered from this lesson.'],
    'already'     => ['error',   'You are already registered for this lesson.'],
    'unavailable' => ['error',   'That lesson is full or its registration has closed.'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;


// ---------- 2. QUERY 1 and QUERY 2 (reads): the current user and the surf spots ----------
// QUERY 1 runs only for a logged-in user. Guests get an empty name and are not verified.
$me = ['display_name' => '', 'is_verified' => 0];
if ($userId) {
    $stmt = $pdo->prepare('SELECT display_name, is_verified FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $found = $stmt->fetch();
    if ($found) {
        $me = $found;
    } else {
        $userId = null;
    }
}

// QUERY 2: the Location drop-down in the host form. A lesson is tied to a spot (spot_id).
$spots   = $pdo->query('SELECT spot_id, name, city FROM spots ORDER BY name')->fetchAll();
$spotIds = array_map('intval', array_column($spots, 'spot_id'));


// ---------- 3. Forms (POST): register for a lesson, host a lesson ----------
$errors = [];
$old    = [];   // what the person typed, so the host form can be refilled after an error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $returnTab = (($_POST['return_tab'] ?? '') === 'hosted') ? 'hosted' : 'available';
    $returnLocation = (int) ($_POST['return_location'] ?? 0);
    $rawReturnDate = $_POST['return_date'] ?? '';
    $returnDate = is_string($rawReturnDate) ? trim($rawReturnDate) : '';
    $rawReturnSkill = $_POST['return_skill'] ?? '';
    $returnSkill = is_string($rawReturnSkill) ? trim($rawReturnSkill) : '';
    if (!validDate($returnDate))                $returnDate = '';
    if (!in_array($returnSkill, $skills, true)) $returnSkill = '';
    if ($returnLocation < 1 || !in_array($returnLocation, $spotIds, true)) $returnLocation = 0;
    $returnQuery = http_build_query([
        'tab' => $returnTab, 'location' => $returnLocation > 0 ? $returnLocation : '',
        'date' => $returnDate, 'skill' => $returnSkill,
    ]);

    if ($action === 'register') {
        if (!$userId) {
            header('Location: account.php');
            exit;
        }
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);

        // QUERY 3 (insert): one guarded INSERT ... SELECT. The row is only added if the
        // registration deadline has not passed AND there is still room, so the capacity
        // check and the insert happen together. UNIQUE (lesson_id, user_id) blocks double sign-ups.
        $stmt = $pdo->prepare(
            'INSERT INTO lesson_registrations (lesson_id, user_id)
             SELECT l.lesson_id, ?
             FROM lessons l
             WHERE l.lesson_id = ?
               AND l.registration_deadline >= CURDATE()
               AND (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) < l.max_participants'
        );
        try {
            $stmt->execute([$userId, $lessonId]);
            $msg = $stmt->rowCount() === 1 ? 'registered' : 'unavailable';
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) == 1062) {   // duplicate (lesson_id, user_id)
                $msg = 'already';
            } else {
                throw $ex;
            }
        }
        header('Location: lessons.php?' . $returnQuery . '&msg=' . $msg);
        exit;
    }

    if ($action === 'unregister') {
        if (!$userId) {
            header('Location: account.php');
            exit;
        }
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $stmt = $pdo->prepare(
            'DELETE FROM lesson_registrations WHERE lesson_id = ? AND user_id = ?'
        );
        $stmt->execute([$lessonId, $userId]);
        $redirect = 'lessons.php?' . $returnQuery;
        if ($stmt->rowCount() === 1) $redirect .= '&msg=unregistered';
        header('Location: ' . $redirect);
        exit;
    }

    if ($action === 'host') {
        if (!$userId) {
            header('Location: account.php');
            exit;
        }
        $old = [
            'title'       => trim($_POST['title'] ?? ''),
            'instructor'  => trim($_POST['instructor_name'] ?? ''),
            'spot_id'     => (int) ($_POST['spot_id'] ?? 0),
            'lesson_date' => trim($_POST['lesson_date'] ?? ''),
            'start_time'  => trim($_POST['start_time'] ?? ''),
            'duration'    => (int) ($_POST['duration'] ?? 0),
            'skill'       => trim($_POST['skill'] ?? ''),
            'capacity'    => (int) ($_POST['capacity'] ?? 0),
            'deadline'    => trim($_POST['deadline'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
        ];

        if (!$me['is_verified'])                                       $errors[] = 'Hosting requires a verified account.';
        if ($old['title'] === '' || strlen($old['title']) > 120)      $errors[] = 'Enter a lesson title (up to 120 characters).';
        if ($old['instructor'] === '' || strlen($old['instructor']) > 80) $errors[] = 'Enter the instructor name (up to 80 characters).';
        if (!in_array($old['spot_id'], $spotIds, true))                $errors[] = 'Choose a location.';
        if (!validDate($old['lesson_date']))                           $errors[] = 'Choose a valid lesson date.';
        elseif ($old['lesson_date'] < date('Y-m-d'))                   $errors[] = 'The lesson date cannot be in the past.';
        if (!validTime($old['start_time']))                            $errors[] = 'Choose a start time.';
        if (!isset($durations[$old['duration']]))                      $errors[] = 'Choose a duration.';
        if (!in_array($old['skill'], $skills, true))                   $errors[] = 'Choose a skill level.';
        if ($old['capacity'] < 1 || $old['capacity'] > 8)              $errors[] = 'Maximum participants must be between 1 and 8.';
        if (!validDate($old['deadline']))                              $errors[] = 'Choose a valid registration deadline.';
        elseif (validDate($old['lesson_date']) && $old['deadline'] > $old['lesson_date'])
                                                                       $errors[] = 'The registration deadline cannot be after the lesson date.';
        if ($old['description'] === '')                                $errors[] = 'Add a short description.';

        if (!$errors) {
            // QUERY 4 (insert): host a lesson. host_id is the logged-in user.
            $stmt = $pdo->prepare(
                'INSERT INTO lessons
                   (host_id, spot_id, title, instructor_name, lesson_date, start_time,
                    duration_minutes, skill_level, max_participants, registration_deadline, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId, $old['spot_id'], $old['title'], $old['instructor'], $old['lesson_date'],
                $old['start_time'], $old['duration'], $old['skill'], $old['capacity'],
                $old['deadline'], $old['description'],
            ]);
            header('Location: lessons.php?tab=hosted&msg=hosted');   // redirect so a refresh cannot post twice
            exit;
        }
    }
}


// ---------- 4. Read the filters and tab ----------
$tab      = (($_GET['tab'] ?? 'available') === 'hosted') ? 'hosted' : 'available';
$rawLocation = $_GET['location'] ?? '0';
$location = is_string($rawLocation) ? (int) $rawLocation : 0;
$rawDate  = $_GET['date'] ?? '';
$date     = is_string($rawDate) ? trim($rawDate) : '';
$rawSkill = $_GET['skill'] ?? '';
$skill    = is_string($rawSkill) ? trim($rawSkill) : '';
if (!validDate($date))                $date  = '';
if (!in_array($skill, $skills, true)) $skill = '';
if ($location < 1 || !in_array($location, $spotIds, true)) $location = 0;

// Shared by the Available and Hosted queries. A spot filter is added only for a real spot_id.
$filterSql = '';
$filterParams = [];
if ($location > 0) { $filterSql .= ' AND l.spot_id = ?';     $filterParams[] = $location; }
if ($date !== '')  { $filterSql .= ' AND l.lesson_date = ?'; $filterParams[] = $date; }
if ($skill !== '') { $filterSql .= ' AND l.skill_level = ?'; $filterParams[] = $skill; }

$filterQuery = ['location' => $location > 0 ? $location : '', 'date' => $date, 'skill' => $skill];
$availableUrl = 'lessons.php?' . http_build_query($filterQuery);
$hostedUrl    = 'lessons.php?' . http_build_query(['tab' => 'hosted'] + $filterQuery);


// ---------- 5. QUERY 5 / QUERY 6 (reads): the lesson list ----------
$lessons = [];
if ($tab === 'available') {
    // QUERY 5: all lessons that match the filters, with the spot name and how many people
    // are registered. spots left = max_participants - registered_count (calculated, not stored).
    $sql = 'SELECT l.lesson_id, l.title, l.instructor_name, s.name AS spot_name, s.city,
                   l.lesson_date, l.start_time, l.duration_minutes, l.skill_level,
                   l.max_participants, l.registration_deadline,
                   (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) AS registered_count,
                   EXISTS (SELECT 1 FROM lesson_registrations x
                           WHERE x.lesson_id = l.lesson_id AND x.user_id = ?) AS registered
            FROM lessons l
            JOIN spots s ON s.spot_id = l.spot_id
            WHERE 1 = 1';
    $params = [$userId ?: 0];
    $sql .= $filterSql;
    $params = array_merge($params, $filterParams);
    $sql .= ' ORDER BY l.lesson_date, l.start_time';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $lessons = $stmt->fetchAll();
} elseif ($userId) {
    // QUERY 6: lessons the current user is hosting, with the same location, date, and skill filters.
    $sql = 'SELECT l.lesson_id, l.title, l.instructor_name, s.name AS spot_name, s.city,
                   l.lesson_date, l.start_time, l.duration_minutes, l.skill_level,
                   l.max_participants, l.registration_deadline,
                   (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) AS registered_count
            FROM lessons l
            JOIN spots s ON s.spot_id = l.spot_id
            WHERE l.host_id = ?';
    $params = [$userId];
    $sql .= $filterSql;
    $params = array_merge($params, $filterParams);
    $sql .= ' ORDER BY l.lesson_date, l.start_time';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $lessons = $stmt->fetchAll();
}

$count      = count($lessons);
$countLabel = $count . ($count === 1 ? ' lesson' : ' lessons');
$today      = date('Y-m-d');

require __DIR__ . '/../includes/header.php';
?>

<section class="lesson-page" aria-labelledby="lesson-title">
    <div class="lesson-intro">
        <div>
            <h1 id="lesson-title">Surf Lessons</h1>
            <p>Learn with local instructors. Find a lesson that suits your experience and schedule.</p>
        </div>
        <a class="btn btn-primary host-top-button" href="#host-lesson">Host a Surf Lesson</a>
    </div>

    <form class="lesson-filters" method="get" action="lessons.php" aria-label="Find surf lessons">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="field">
            <label for="filter-location">Location</label>
            <select id="filter-location" name="location">
                <option value="">All spots</option>
                <?php foreach ($spots as $spot): ?>
                    <option value="<?= (int) $spot['spot_id'] ?>" <?= $location === (int) $spot['spot_id'] ? 'selected' : '' ?>>
                        <?= e($spot['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="filter-date">Date</label>
            <input type="date" id="filter-date" name="date" value="<?= e($date) ?>">
        </div>

        <div class="field">
            <label for="filter-skill">Skill level</label>
            <select id="filter-skill" name="skill">
                <option value="">All levels</option>
                <?php foreach ($skills as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $skill ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="lessons.php">Reset</a>
        </div>
    </form>

    <p class="payment-note card">Any lesson payments are arranged directly between the instructor and participants. Payments are not processed through this site.</p>

    <?php if ($flash): ?>
        <p class="form-message <?= e($flash[0]) ?>"><?= e($flash[1]) ?></p>
    <?php endif; ?>

    <div class="lessons-columns">
        <section class="lessons-column" aria-labelledby="lessons-title">
            <div class="lessons-toolbar">
                <div class="lessons-heading">
                    <h2 id="lessons-title"><?= $tab === 'hosted' ? 'Hosted Lessons' : 'Available Lessons' ?></h2>
                    <div class="lessons-tab" aria-label="Lesson categories">
                        <a class="lesson-tab <?= $tab === 'available' ? 'active' : '' ?>" href="<?= e($availableUrl) ?>">Available</a>
                        <a class="lesson-tab <?= $tab === 'hosted' ? 'active' : '' ?>" href="<?= e($hostedUrl) ?>">Hosted</a>
                    </div>
                </div>
                <p class="lesson-sort"><?= e($countLabel) ?> · Soonest first</p>
            </div>

            <?php if ($tab === 'available'): ?>
                <div class="lesson-info card">
                    <h3>Before you register</h3>
                    <p>Choose your skill level and contact the instructor about equipment, meeting details, and any payment arrangements.</p>
                </div>
            <?php endif; ?>

            <?php if ($tab === 'hosted' && !$userId): ?>
                <p><a href="account.php">Log in</a> to see your hosted lessons.</p>
            <?php elseif ($count === 0): ?>
                <p class="empty">
                    <?= $tab === 'hosted' ? 'You are not hosting any lessons yet. Use the form to create one.' : 'No lessons match your filters.' ?>
                </p>
            <?php endif; ?>

            <?php foreach ($lessons as $lesson): ?>
                <?php
                    $spotsLeft = (int) $lesson['max_participants'] - (int) $lesson['registered_count'];
                    $closed    = $lesson['registration_deadline'] < $today;
                ?>
                <article class="lesson-item card">
                    <h3><?= e($lesson['title']) ?></h3>
                    <p>Instructor: <?= e($lesson['instructor_name']) ?> · <?= e($lesson['spot_name']) ?>, <?= e($lesson['city']) ?></p>
                    <p><?= e(date('M j, Y', strtotime($lesson['lesson_date']))) ?> · <?= e(date('g:i A', strtotime($lesson['start_time']))) ?> · <?= e(formatDuration($lesson['duration_minutes'])) ?></p>
                    <?php if ($tab === 'hosted'): ?>
                        <p>Skill level: <?= e($lesson['skill_level']) ?> · <?= e($lesson['registered_count']) ?> of <?= e($lesson['max_participants']) ?> registered</p>
                    <?php else: ?>
                        <p>Skill level: <?= e($lesson['skill_level']) ?> · <?= e($spotsLeft) ?> of <?= e($lesson['max_participants']) ?> spots available</p>
                    <?php endif; ?>

                    <div class="lesson-bottom">
                        <p>Registration deadline: <?= e(date('M j, Y', strtotime($lesson['registration_deadline']))) ?></p>
                        <?php if ($tab === 'available'): ?>
                            <?php if ($lesson['registered']): ?>
                                <form class="register-form" method="post" action="lessons.php">
                                    <input type="hidden" name="action" value="unregister">
                                    <input type="hidden" name="lesson_id" value="<?= (int) $lesson['lesson_id'] ?>">
                                    <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                    <input type="hidden" name="return_location" value="<?= $location > 0 ? (int) $location : '' ?>">
                                    <input type="hidden" name="return_date" value="<?= e($date) ?>">
                                    <input type="hidden" name="return_skill" value="<?= e($skill) ?>">
                                    <button type="submit" class="btn btn-secondary">Unregister</button>
                                </form>
                            <?php elseif ($closed): ?>
                                <button type="button" class="btn btn-primary registered-button" disabled>Registration closed</button>
                            <?php elseif ($spotsLeft <= 0): ?>
                                <button type="button" class="btn btn-primary registered-button" disabled>Full</button>
                            <?php elseif (!$userId): ?>
                                <a href="account.php" class="btn btn-primary">Log in to Register</a>
                            <?php else: ?>
                                <form class="register-form" method="post" action="lessons.php">
                                    <input type="hidden" name="action" value="register">
                                    <input type="hidden" name="lesson_id" value="<?= (int) $lesson['lesson_id'] ?>">
                                    <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                    <input type="hidden" name="return_location" value="<?= $location > 0 ? (int) $location : '' ?>">
                                    <input type="hidden" name="return_date" value="<?= e($date) ?>">
                                    <input type="hidden" name="return_skill" value="<?= e($skill) ?>">
                                    <button type="submit" class="btn btn-primary">Register</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="host-panel card" id="host-lesson" aria-labelledby="host-title">
            <h2 id="host-title">Host a Surf Lesson</h2>
            <p class="verification-note">Hosting requires a verified account.</p>

            <?php if (!$userId): ?>
                <p><a href="account.php">Log in</a> to host a lesson.</p>
            <?php elseif (!$me['is_verified']): ?>
                <p>Your account must be verified before you can host a lesson.</p>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="form-message error">
                    <?php foreach ($errors as $err): ?>
                        <p><?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="host-form" method="post" action="lessons.php#host-lesson">
                <input type="hidden" name="action" value="host">

                <div class="field full-width">
                    <label for="lesson-title-input">Lesson title</label>
                    <input type="text" id="lesson-title-input" name="title" maxlength="120" placeholder="e.g. First waves at Cowell" value="<?= e($old['title'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="instructor-name">Instructor name</label>
                    <input type="text" id="instructor-name" name="instructor_name" maxlength="80" placeholder="Your full name" value="<?= e($old['instructor'] ?? $me['display_name']) ?>" required>
                </div>
                <div class="field">
                    <label for="lesson-spot">Location</label>
                    <select id="lesson-spot" name="spot_id" required>
                        <option value="">Select a surf spot</option>
                        <?php foreach ($spots as $spot): ?>
                            <option value="<?= (int) $spot['spot_id'] ?>" <?= ((int) ($old['spot_id'] ?? 0)) === (int) $spot['spot_id'] ? 'selected' : '' ?>><?= e($spot['name']) ?>, <?= e($spot['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-date">Date</label>
                    <input type="date" id="lesson-date" name="lesson_date" value="<?= e($old['lesson_date'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="lesson-time">Start time</label>
                    <input type="time" id="lesson-time" name="start_time" value="<?= e($old['start_time'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="lesson-duration">Duration</label>
                    <select id="lesson-duration" name="duration" required>
                        <option value="">Select duration</option>
                        <?php foreach ($durations as $mins => $label): ?>
                            <option value="<?= (int) $mins ?>" <?= ((int) ($old['duration'] ?? 0)) === $mins ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-skill">Skill level</label>
                    <select id="lesson-skill" name="skill" required>
                        <option value="">Select skill level</option>
                        <?php foreach ($skills as $s): ?>
                            <option value="<?= e($s) ?>" <?= ($old['skill'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="lesson-capacity">Maximum number of participants</label>
                    <input type="number" id="lesson-capacity" name="capacity" min="1" max="8" value="<?= e($old['capacity'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="lesson-deadline">Registration deadline</label>
                    <input type="date" id="lesson-deadline" name="deadline" value="<?= e($old['deadline'] ?? '') ?>" required>
                </div>
                <div class="field full-width">
                    <label for="lesson-description">Description</label>
                    <textarea id="lesson-description" name="description" rows="3" placeholder="Lesson plan, equipment needed, and meeting instructions" required><?= e($old['description'] ?? '') ?></textarea>
                </div>
                <div class="full-width">
                    <button type="submit" class="btn btn-primary" <?= !$me['is_verified'] ? 'disabled' : '' ?>>Create Lesson</button>
                </div>
            </form>
        </section>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>