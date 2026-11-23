<?php
$pageTitle   = 'SurfCrew - Surf Lessons';
$currentPage = 'lessons.php';
$pageCss     = 'lessons.css';

// Spots for the "Surf spot" dropdowns. These spot_id values match sample_data.sql.
// Replace this array with the query SELECT spot_id, name FROM spots ORDER BY name
// once this page is connected to the database.
$spots = [
    ['spot_id' => 1, 'name' => 'Cowell Beach'],
    ['spot_id' => 2, 'name' => 'Steamer Lane'],
    ['spot_id' => 3, 'name' => 'Pleasure Point'],
];

require __DIR__ . '/../includes/db.php';   // gives us $pdo

$userId = 1;


$skills = ['Beginner', 'Intermediate', 'Advanced'];
$durations = [30 => '30 minutes', 60 => '1 hour', 90 => '1.5 hours', 120 => '2 hours'];

function e($text){
    return htmlspecialchars((string)$text);

}

function formatDuration($minutes){
    $minutes = (int)$minutes;
    if ($minutes % 60 == 0) {
        $h = $minutes /60;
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
    'already'     => ['error',   'You are already registered for this lesson.'],
    'unavailable' => ['error',   'That lesson is full or its registration has closed.'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;


// ---------- 2. QUERY 1 (read): who is the current user? ----------
// Used to prefill the instructor name and to check "Hosting requires a verified account".
$stmt = $pdo->prepare('SELECT full_name, is_verified FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch() ?: ['full_name' => '', 'is_verified' => 0];


// ---------- 3. Forms (POST): register for a lesson, host a lesson ----------
$errors = [];
$old    = [];   // what the person typed, so the host form can be refilled after an error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);

        // QUERY 2 (insert): one guarded INSERT ... SELECT. The row is only added if the
        // registration deadline has not passed AND there is still room, so the capacity
        // check and the insert happen together.
        $stmt = $pdo->prepare(
            'INSERT INTO lesson_registrations (user_id, lesson_id)
             SELECT ?, l.lesson_id
             FROM surf_lessons l
             WHERE l.lesson_id = ?
               AND l.registration_deadline >= CURDATE()
               AND (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) < l.capacity'
        );
        try {
            $stmt->execute([$userId, $lessonId]);
            $msg = $stmt->rowCount() === 1 ? 'registered' : 'unavailable';
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) == 1062) {   // duplicate (user_id, lesson_id)
                $msg = 'already';
            } else {
                throw $ex;
            }
        }
        header('Location: lessons.php?msg=' . $msg);
        exit;
    }

    if ($action === 'host') {
        $old = [
            'title'       => trim($_POST['title'] ?? ''),
            'location'    => trim($_POST['location'] ?? ''),
            'lesson_date' => trim($_POST['lesson_date'] ?? ''),
            'start_time'  => trim($_POST['start_time'] ?? ''),
            'duration'    => (int) ($_POST['duration'] ?? 0),
            'skill'       => trim($_POST['skill'] ?? ''),
            'capacity'    => (int) ($_POST['capacity'] ?? 0),
            'deadline'    => trim($_POST['deadline'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
        ];

        if (!$me['is_verified'])                                   $errors[] = 'Hosting requires a verified account.';
        if ($old['title'] === '' || strlen($old['title']) > 120)  $errors[] = 'Enter a lesson title (up to 120 characters).';
        if ($old['location'] === '' || strlen($old['location']) > 150) $errors[] = 'Enter a location (up to 150 characters).';
        if (!validDate($old['lesson_date']))                       $errors[] = 'Choose a valid lesson date.';
        elseif ($old['lesson_date'] < date('Y-m-d'))               $errors[] = 'The lesson date cannot be in the past.';
        if (!validTime($old['start_time']))                        $errors[] = 'Choose a start time.';
        if (!isset($durations[$old['duration']]))                  $errors[] = 'Choose a duration.';
        if (!in_array($old['skill'], $skills, true))               $errors[] = 'Choose a skill level.';
        if ($old['capacity'] < 1 || $old['capacity'] > 8)          $errors[] = 'Maximum participants must be between 1 and 8.';
        if (!validDate($old['deadline']))                          $errors[] = 'Choose a valid registration deadline.';
        elseif (validDate($old['lesson_date']) && $old['deadline'] > $old['lesson_date'])
                                                                   $errors[] = 'The registration deadline cannot be after the lesson date.';
        if ($old['description'] === '')                            $errors[] = 'Add a short description.';

        if (!$errors) {
            // QUERY 3 (insert): host a lesson. The instructor is the logged-in user (host_id),
            // so the name is read from users and never stored twice.
            $stmt = $pdo->prepare(
                'INSERT INTO surf_lessons
                   (host_id, title, location, lesson_date, start_time, duration_minutes,
                    skill_level, capacity, registration_deadline, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId, $old['title'], $old['location'], $old['lesson_date'], $old['start_time'],
                $old['duration'], $old['skill'], $old['capacity'], $old['deadline'], $old['description'],
            ]);
            header('Location: lessons.php?tab=hosted&msg=hosted');   // redirect so a refresh cannot post twice
            exit;
        }
    }
}


// ---------- 4. Read the filters and tab ----------
$tab      = (($_GET['tab'] ?? 'available') === 'hosted') ? 'hosted' : 'available';
$location = trim($_GET['location'] ?? 'Santa Cruz, CA');
$date     = trim($_GET['date'] ?? '');
$skill    = trim($_GET['skill'] ?? '');
if (!validDate($date))              $date  = '';
if (!in_array($skill, $skills, true)) $skill = '';

// "Santa Cruz, CA" should still match "Cowell Beach, Santa Cruz": drop a trailing ", CA".
$needle = trim(preg_replace('/,\s*[A-Za-z]{2}$/', '', $location));


// ---------- 5. QUERY 4 / QUERY 5 (read): the lesson list ----------
if ($tab === 'available') {
    // QUERY 4: all lessons that match the filters, with instructor name and how many
    // people are registered. spots left = capacity - registered_count (calculated, not stored).
    $sql = 'SELECT l.lesson_id, l.title, u.full_name AS instructor, l.location,
                   l.lesson_date, l.start_time, l.duration_minutes, l.skill_level,
                   l.capacity, l.registration_deadline,
                   (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) AS registered_count,
                   EXISTS (SELECT 1 FROM lesson_registrations x
                           WHERE x.lesson_id = l.lesson_id AND x.user_id = ?) AS registered
            FROM surf_lessons l
            JOIN users u ON u.user_id = l.host_id
            WHERE l.location LIKE ?';
    $params = [$userId, '%' . $needle . '%'];
    if ($date !== '')  { $sql .= ' AND l.lesson_date = ?';  $params[] = $date; }
    if ($skill !== '') { $sql .= ' AND l.skill_level = ?';  $params[] = $skill; }
    $sql .= ' ORDER BY l.lesson_date, l.start_time';
} else {
    // QUERY 5: lessons the current user is hosting, with how many people have registered.
    $sql = 'SELECT l.lesson_id, l.title, u.full_name AS instructor, l.location,
                   l.lesson_date, l.start_time, l.duration_minutes, l.skill_level,
                   l.capacity, l.registration_deadline,
                   (SELECT COUNT(*) FROM lesson_registrations r WHERE r.lesson_id = l.lesson_id) AS registered_count
            FROM surf_lessons l
            JOIN users u ON u.user_id = l.host_id
            WHERE l.host_id = ?
            ORDER BY l.lesson_date, l.start_time';
    $params = [$userId];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lessons = $stmt->fetchAll();

$count      = count($lessons);
$countLabel = $count . ($count === 1 ? ' lesson' : ' lessons');
$today      = date('Y-m-d');


require __DIR__ . '/../includes/header.php'; 
?>

<section class ="lesson-page" aria-labelledby="lesson-title">
    <div class="lesson-intro">
        <div>
            <h1 id="lesson-title">Surf Lessons</h1>
            <p>Learn with local instructors. Find a lesson that suits your experience and schedule.</p>
        </div>
        <a class="btn btn-primary host-top-button" href="#host-lesson">Host a Surf Lesson</a>
    </div>

    <form class="lesson-filters" method="GET" action="lessons.php" aria-label="Find surf lessons" onsubmit="return false;">
        <div class="field">
            <label for="filter-location">Location</label>
            <input type="text" id="filter-location" name="location" type="text" value="Santa Cruz, CA">
        </div>
        
        <div class="field">
            <label for="filter-date">Date</label>
            <input id="filter-date" name="date" type="date" value="<?= e($date) ?>" >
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
            <button class="btn btn-secondary" type="button">Apply filters</button>
            <button class="btn btn-secondary" type="reset">Reset</button>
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
                         <a class="lesson-tab <?= $tab === 'available' ? 'active' : '' ?>" href="lessons.php">Available</a>
                        <a class="lesson-tab <?= $tab === 'hosted' ? 'active' : '' ?>" href="lessons.php?tab=hosted">Hosted</a>
                    </div>
                </div>
                <p class="lesson-sort"><?= e($countLabel) ?> . Soonest first</p>
            </div>

            <?php if ($tab === 'available'): ?>
                <div class="lesson-info card">
                    <h3>Before you register</h3>
                    <p>Choose your skill level and contact the instructor about equipment, meeting details, and any payment arrangements.</p>
                </div>
            <?php endif; ?>

            <?php if ($count === 0): ?>
                <p class="empty">
                    <?= $tab === 'hosted' ? 'You are not hosting any lessons yet. Use the form to create one.' : 'No lessons match your filters.' ?>
                </p>
            <?php endif; ?>


            <div class="lesson-info card">
                <h3>Before you register</h3>
                <p>Choose your skill level and contact the instructor about equipment, meeting details, and any payment arrangements.</p>
            </div>

            <?php foreach ($lessons as $lesson): ?>
                 <?php
                    $spotsLeft = (int) $lesson['capacity'] - (int) $lesson['registered_count'];
                    $closed    = $lesson['registration_deadline'] < $today;
                ?>
                <article class="lesson-item card">
                  <h3><?= e($lesson['title']) ?></h3>
                    <p>Instructor: <?= e($lesson['instructor']) ?> · <?= e($lesson['location']) ?></p>
                    <p><?= e(date('M j, Y', strtotime($lesson['lesson_date']))) ?> · <?= e(date('g:i A', strtotime($lesson['start_time']))) ?> · <?= e(formatDuration($lesson['duration_minutes'])) ?></p>
                    <?php if ($tab === 'hosted'): ?>
                        <p>Skill level: <?= e($lesson['skill_level']) ?> · <?= e($lesson['registered_count']) ?> of <?= e($lesson['capacity']) ?> registered</p>
                    <?php else: ?>
                        <p>Skill level: <?= e($lesson['skill_level']) ?> · <?= e($spotsLeft) ?> of <?= e($lesson['capacity']) ?> spots available</p>
                    <?php endif; ?>

                    <div class="lesson-bottom">
                        <p>Registration deadline: <?= e(date('M j, Y', strtotime($lesson['registration_deadline']))) ?></p>
                        <?php if ($tab === 'available'): ?>
                            <?php if ($lesson['registered']): ?>
                                <button type="button" class="btn btn-primary registered-button" disabled>Registered ✓</button>
                            <?php elseif ($closed): ?>
                                <button type="button" class="btn btn-primary registered-button" disabled>Registration closed</button>
                            <?php elseif ($spotsLeft <= 0): ?>
                                <button type="button" class="btn btn-primary registered-button" disabled>Full</button>
                            <?php else: ?>
                                <form class="register-form" method="post" action="lessons.php">
                                    <input type="hidden" name="action" value="register">
                                    <input type="hidden" name="lesson_id" value="<?= (int) $lesson['lesson_id'] ?>">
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
                    <input type="text" id="instructor-name" value="<?= e($me['full_name']) ?>" readonly>
                </div>
                <div class="field">
                    <label for="lesson-location">Location</label>
                    <input type="text" id="lesson-location" name="location" placeholder="Beach / meeting point" required>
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
                    <button type="submit" class="btn btn-primary">Create Lesson</button>
                </div>
            </form>
        </section>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>