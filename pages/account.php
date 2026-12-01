<?php
$pageTitle   = 'SurfCrew - My Account';
$currentPage = 'account.php';
$pageCss     = 'account.css';

// ---------- 1. Session and database ----------
// session_start() must run before ANY html is sent. The session remembers
// who is logged in by storing their user_id in $_SESSION['user_id'].
session_start();
require __DIR__ . '/../includes/db.php';   // gives us $pdo


// ---------- 2. Small helpers ----------
// Short name for htmlspecialchars(), since every piece of user data shown
// on the page must go through it (team rule 6).
function e($text) {
    return htmlspecialchars((string) $text);
}

// 90 -> "90 minutes", 120 -> "2 hours", 60 -> "1 hour"
function formatDuration($minutes) {
    $minutes = (int) $minutes;
    if ($minutes % 60 === 0) {
        $hours = $minutes / 60;
        return $hours . ($hours === 1 ? ' hour' : ' hours');
    }
    return $minutes . ' minutes';
}

// '2026-11-28' -> "Nov 28, 2026"   and   '09:00:00' -> "9:00 AM"
function formatDate($date) { return date('M j, Y', strtotime($date)); }
function formatTime($time) { return date('g:i A', strtotime($time)); }


// ---------- 3. Handle the forms (log in, sign up, log out) ----------
// All three forms post back to this same page. A hidden input named
// "action" tells us which form was sent.
$loginError    = '';
$signupErrors  = [];
$profileErrors = [];
$profileOld    = null;
$old           = [];   // what the user typed, so the form can be refilled after an error
$profileFlash  = $_SESSION['profile_flash'] ?? '';
unset($_SESSION['profile_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Read a text field safely: always a trimmed string, even if missing
    $field = function ($name) {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    };

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: account.php');
        exit;
    }

    if ($action === 'login') {
        $login    = $field('login');          // email OR username
        $password = $_POST['password'] ?? '';
        $old['login'] = $login;

        $stmt = $pdo->prepare('SELECT user_id, password_hash FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$login, $login]);
        $found = $stmt->fetch();

        // password_verify() checks the typed password against the stored hash.
        // Same message for "no such user" and "wrong password" so nobody can
        // use this form to find out which emails have accounts.
        if ($found && is_string($password) && password_verify($password, $found['password_hash'])) {
            session_regenerate_id(true);   // new session id after login (prevents session fixation)
            $_SESSION['user_id'] = (int) $found['user_id'];
            header('Location: account.php');
            exit;
        }
        $loginError = 'That email/username and password do not match.';
    }

    if ($action === 'signup') {
        $displayName = $field('display_name');
        $username    = $field('username');
        $email       = $field('email');
        $password    = $_POST['password'] ?? '';
        $old = ['display_name' => $displayName, 'username' => $username, 'email' => $email];

        if ($displayName === '' || strlen($displayName) > 80) {
            $signupErrors[] = 'Enter your name (80 characters max).';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $signupErrors[] = 'Username must be 3–30 letters, numbers, or underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $signupErrors[] = 'Enter a valid email address.';
        }
        if (!is_string($password) || strlen($password) < 8) {
            $signupErrors[] = 'Password must be at least 8 characters.';
        }

        // Username and email must not already be taken
        if (!$signupErrors) {
            $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username, $email]);
            foreach ($stmt->fetchAll() as $taken) {
                if (strcasecmp($taken['username'], $username) === 0) {
                    $signupErrors[] = 'That username is taken.';
                }
                if (strcasecmp($taken['email'], $email) === 0) {
                    $signupErrors[] = 'An account with that email already exists.';
                }
            }
        }

        if (!$signupErrors) {
            $stmt = $pdo->prepare('INSERT INTO users (username, display_name, email, password_hash) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $displayName, $email, password_hash($password, PASSWORD_DEFAULT)]);

            // Log the new user straight in
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            header('Location: account.php');
            exit;
        }
    }

    if ($action === 'unregister_cleanup' || $action === 'unregister_lesson') {
        if (!isset($_SESSION['user_id'])) {
            header('Location: account.php');
            exit;
        }
        $currentId = (int) $_SESSION['user_id'];
        if ($action === 'unregister_cleanup') {
            $cleanupId = filter_var($_POST['cleanup_id'] ?? '', FILTER_VALIDATE_INT);
            if ($cleanupId && $cleanupId > 0) {
                $stmt = $pdo->prepare(
                    'DELETE FROM cleanup_signups WHERE cleanup_id = ? AND user_id = ?'
                );
                $stmt->execute([$cleanupId, $currentId]);
            }
        } else {
            $lessonId = filter_var($_POST['lesson_id'] ?? '', FILTER_VALIDATE_INT);
            if ($lessonId && $lessonId > 0) {
                $stmt = $pdo->prepare(
                    'DELETE FROM lesson_registrations WHERE lesson_id = ? AND user_id = ?'
                );
                $stmt->execute([$lessonId, $currentId]);
            }
        }
        header('Location: account.php');
        exit;
    }

    if ($action === 'update_profile') {
        if (!isset($_SESSION['user_id'])) {
            header('Location: account.php');
            exit;
        }
        $displayName = $field('display_name');
        $bio = $field('bio');
        $profileOld = ['display_name' => $displayName, 'bio' => $bio];
        if ($displayName === '' || strlen($displayName) > 80) {
            $profileErrors[] = 'Enter your name (80 characters max).';
        }
        if (strlen($bio) > 500) {
            $profileErrors[] = 'Bio must be 500 characters or fewer.';
        }
        if (!$profileErrors) {
            $stmt = $pdo->prepare(
                'UPDATE users SET display_name = ?, bio = ? WHERE user_id = ?'
            );
            $stmt->execute([$displayName, $bio, (int) $_SESSION['user_id']]);
            $_SESSION['profile_flash'] = 'saved';
            header('Location: account.php');
            exit;
        }
    }
}


// ---------- 4. Load the logged-in user's data ----------
$user = null;
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];

    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    // The account was deleted while they were logged in: treat as logged out
    if (!$user) {
        $_SESSION = [];
        session_destroy();
    }
}

if ($user) {
    // Numbers for the three stat cards at the top
    $stmt = $pdo->prepare(
        'SELECT (SELECT COUNT(*) FROM cleanup_signups      WHERE user_id   = ?) AS cleanups,
                (SELECT COUNT(*) FROM lesson_registrations WHERE user_id   = ?) AS lessons,
                (SELECT COUNT(*) FROM posts                WHERE author_id = ?) AS posts'
    );
    $stmt->execute([$userId, $userId, $userId]);
    $counts = $stmt->fetch();
    $stats = [
        ['value' => $counts['cleanups'], 'label' => 'Cleanups attended'],
        ['value' => $counts['lessons'],  'label' => 'Lessons registered for'],
        ['value' => $counts['posts'],    'label' => 'Discussions created'],
    ];

    // Upcoming cleanups the user signed up for OR is hosting
    $stmt = $pdo->prepare(
        'SELECT c.cleanup_id, c.title, s.name AS location, c.event_date, c.start_time, c.duration_minutes,
                c.host_id = ? AS is_host
         FROM cleanups c
         JOIN spots s ON s.spot_id = c.spot_id
         WHERE c.event_date >= CURDATE()
           AND (c.host_id = ?
                OR EXISTS (SELECT 1 FROM cleanup_signups cs WHERE cs.cleanup_id = c.cleanup_id AND cs.user_id = ?))
         ORDER BY c.event_date, c.start_time'
    );
    $stmt->execute([$userId, $userId, $userId]);
    $cleanups = $stmt->fetchAll();

    // Upcoming surf lessons the user is registered for
    $stmt = $pdo->prepare(
        'SELECT l.lesson_id, l.title, l.instructor_name, l.lesson_date, l.start_time, l.skill_level, l.duration_minutes
         FROM lessons l
         JOIN lesson_registrations r ON r.lesson_id = l.lesson_id
         WHERE r.user_id = ? AND l.lesson_date >= CURDATE()
         ORDER BY l.lesson_date, l.start_time'
    );
    $stmt->execute([$userId]);
    $lessons = $stmt->fetchAll();

    // Posts the user wrote or commented on, with each post's comment count
    $stmt = $pdo->prepare(
        'SELECT p.post_id, p.title, cat.name AS category, p.created_at, COUNT(cm.comment_id) AS comments
         FROM posts p
         JOIN categories cat ON cat.category_id = p.category_id
         LEFT JOIN comments cm ON cm.post_id = p.post_id
         WHERE p.author_id = ?
            OR EXISTS (
                 SELECT 1 FROM comments mine
                 WHERE mine.post_id = p.post_id AND mine.author_id = ?
            )
         GROUP BY p.post_id, p.title, cat.name, p.created_at
         ORDER BY p.created_at DESC'
    );
    $stmt->execute([$userId, $userId]);
    $posts = $stmt->fetchAll();

    // Upcoming cleanups the user is hosting, with how many people signed up
    $stmt = $pdo->prepare(
        'SELECT c.title, c.event_date, c.start_time, c.max_participants, COUNT(cs.signup_id) AS registered
         FROM cleanups c
         LEFT JOIN cleanup_signups cs ON cs.cleanup_id = c.cleanup_id
         WHERE c.host_id = ? AND c.event_date >= CURDATE()
         GROUP BY c.cleanup_id, c.title, c.event_date, c.start_time, c.max_participants
         ORDER BY c.event_date, c.start_time'
    );
    $stmt->execute([$userId]);
    $hostedEvents = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT l.lesson_id, l.title, s.name AS spot_name, l.instructor_name,
                l.lesson_date, l.start_time, l.skill_level, l.duration_minutes
         FROM lessons l
         JOIN spots s ON s.spot_id = l.spot_id
         WHERE l.host_id = ? AND l.lesson_date >= CURDATE()
         ORDER BY l.lesson_date, l.start_time'
    );
    $stmt->execute([$userId]);
    $hostedLessons = $stmt->fetchAll();

    // Initials for the avatar circle, for example "Sam Rivera" -> "SR"
    $initials = '';
    foreach (preg_split('/\s+/', $user['display_name']) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    $initials = substr($initials, 0, 2);
}


// ---------- 5. Start the page ----------
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$user): ?>
<!-- ===== Logged out: log in or quick sign up ===== -->
<section class="account-page" aria-labelledby="account-title">
  <div class="account-intro">
    <h1 id="account-title">My Account</h1>
    <p>Log in to see your cleanups, lessons, and posts, or create an account in a few seconds.</p>
  </div>

  <div class="auth-layout">
    <form class="auth-card card" method="post" action="account.php" aria-labelledby="login-title">
      <h2 id="login-title">Log in</h2>
      <input type="hidden" name="action" value="login">

      <?php if ($loginError): ?>
        <p class="form-error" role="alert"><?= e($loginError) ?></p>
      <?php endif; ?>

      <div class="form-field">
        <label for="login-name">Email or username</label>
        <input id="login-name" name="login" type="text" autocomplete="username" required
               value="<?= e($old['login'] ?? '') ?>">
      </div>
      <div class="form-field">
        <label for="login-password">Password</label>
        <input id="login-password" name="password" type="password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary">Log in</button>
    </form>

    <form class="auth-card card" method="post" action="account.php" aria-labelledby="signup-title">
      <h2 id="signup-title">New here? Sign up</h2>
      <input type="hidden" name="action" value="signup">

      <?php if ($signupErrors): ?>
        <ul class="form-error" role="alert">
          <?php foreach ($signupErrors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <div class="form-field">
        <label for="signup-name">Name</label>
        <input id="signup-name" name="display_name" type="text" maxlength="80" autocomplete="name" required
               value="<?= e($old['display_name'] ?? '') ?>">
      </div>
      <div class="form-field">
        <label for="signup-username">Username</label>
        <input id="signup-username" name="username" type="text" minlength="3" maxlength="30"
               pattern="[A-Za-z0-9_]+" autocomplete="username" required
               value="<?= e($old['username'] ?? '') ?>">
      </div>
      <div class="form-field">
        <label for="signup-email">Email</label>
        <input id="signup-email" name="email" type="email" maxlength="120" autocomplete="email" required
               value="<?= e($old['email'] ?? '') ?>">
      </div>
      <div class="form-field">
        <label for="signup-password">Password</label>
        <input id="signup-password" name="password" type="password" minlength="8" autocomplete="new-password" required>
        <p class="meta">At least 8 characters.</p>
      </div>

      <button type="submit" class="btn btn-primary">Create account</button>
    </form>
  </div>
</section>

<?php else: ?>
<!-- ===== Logged in: the account dashboard ===== -->
<section class="account-page" aria-labelledby="account-title">
  <div class="account-intro">
    <h1 id="account-title">My Account</h1>
    <p>Manage your profile, upcoming activities, and contributions to the community.</p>
  </div>

  <div class="account-layout">
    <!-- left column: profile and settings -->
    <aside class="account-sidebar">
      <section class="profile-card card" aria-label="Profile">
        <div class="avatar" aria-hidden="true"><?= e($initials) ?></div>
        <h2 class="profile-name"><?= e($user['display_name']) ?></h2>
        <p class="profile-username">@<?= e($user['username']) ?></p>
        <?php if ($user['is_verified']): ?>
          <span class="verified-badge">✓ Verified</span>
        <?php endif; ?>
        <?php if ($user['bio']): ?>
          <p class="profile-bio"><?= e($user['bio']) ?></p>
        <?php endif; ?>
        <p class="meta">Member since <?= e(date('F Y', strtotime($user['created_at']))) ?></p>
        <?php if ($profileFlash === 'saved'): ?>
          <p class="form-success" role="status">Your profile was saved.</p>
        <?php endif; ?>
        <details class="edit-profile" <?= $profileErrors ? 'open' : '' ?>>
          <summary class="btn btn-secondary btn-small">Edit Profile</summary>
          <?php if ($profileErrors): ?>
            <ul class="form-error" role="alert">
              <?php foreach ($profileErrors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <form method="post" action="account.php">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-field">
              <label for="profile-name">Name</label>
              <input id="profile-name" name="display_name" type="text" maxlength="80" required
                     value="<?= e($profileOld['display_name'] ?? $user['display_name']) ?>">
            </div>
            <div class="form-field">
              <label for="profile-bio">Bio</label>
              <textarea id="profile-bio" name="bio" maxlength="500" rows="4"><?= e($profileOld['bio'] ?? ($user['bio'] ?? '')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-small">Save profile</button>
          </form>
        </details>
      </section>

      <section class="settings-card card" aria-labelledby="settings-title">
        <h2 id="settings-title">Account settings</h2>
        <p>Email: <?= e($user['email']) ?></p>
        <p>Notifications: <?= $user['notifications_on'] ? 'Email enabled' : 'Off' ?></p>
        <div class="card-actions">
          <a class="btn btn-secondary btn-small" href="settings.php">Edit settings</a>
          <a class="btn btn-secondary btn-small" href="settings.php#password">Password</a>
          <form method="post" action="account.php">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn btn-secondary btn-small">Log out</button>
          </form>
        </div>
      </section>
    </aside>

    <!-- right column: stats and activity -->
    <div class="account-main">
      <div class="stats-row">
        <?php foreach ($stats as $stat): ?>
          <div class="stat-card card">
            <p class="stat-value"><?= e($stat['value']) ?></p>
            <p class="stat-label"><?= e($stat['label']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="activity-grid">
        <!-- upcoming cleanups -->
        <section class="activity-card card" aria-labelledby="cleanups-title">
          <h2 id="cleanups-title">Upcoming beach cleanups</h2>
          <?php foreach ($cleanups as $cleanup): ?>
            <article class="activity-item">
              <h3><?= e($cleanup['title']) ?></h3>
              <p><?= e($cleanup['location']) ?> · <?= e(formatDate($cleanup['event_date'])) ?> · <?= e(formatTime($cleanup['start_time'])) ?></p>
              <div class="item-bottom">
                <p class="meta">
                  <?= $cleanup['is_host'] ? 'You are the host' : 'Registered' ?> · <?= e(formatDuration($cleanup['duration_minutes'])) ?>
                </p>
                <?php if (!$cleanup['is_host']): ?>
                  <form method="post" action="account.php">
                    <input type="hidden" name="action" value="unregister_cleanup">
                    <input type="hidden" name="cleanup_id" value="<?= (int) $cleanup['cleanup_id'] ?>">
                    <button type="submit" class="btn btn-secondary btn-small">Unregister</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
          <?php if (!$cleanups): ?>
            <p class="empty-note">No upcoming cleanups. <a href="cleanups.php">Find one to join</a>.</p>
          <?php endif; ?>
        </section>

        <!-- registered lessons -->
        <section class="activity-card card" aria-labelledby="lessons-title">
          <h2 id="lessons-title">Registered surf lessons</h2>
          <?php foreach ($lessons as $lesson): ?>
            <article class="activity-item">
              <h3><?= e($lesson['title']) ?></h3>
              <p><?= e($lesson['instructor_name']) ?> · <?= e(formatDate($lesson['lesson_date'])) ?> · <?= e(formatTime($lesson['start_time'])) ?></p>
              <div class="item-bottom">
                <p class="meta">Registered · <?= e($lesson['skill_level']) ?> · <?= e(formatDuration($lesson['duration_minutes'])) ?></p>
                <form method="post" action="account.php">
                  <input type="hidden" name="action" value="unregister_lesson">
                  <input type="hidden" name="lesson_id" value="<?= (int) $lesson['lesson_id'] ?>">
                  <button type="submit" class="btn btn-secondary btn-small">Unregister</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
          <?php if (!$lessons): ?>
            <p class="empty-note">No upcoming lessons. <a href="lessons.php">Browse surf lessons</a>.</p>
          <?php endif; ?>
        </section>

        <!-- community posts -->
        <section class="activity-card card" aria-labelledby="posts-title">
          <h2 id="posts-title">Community discussion posts</h2>
          <?php foreach ($posts as $post): ?>
            <article class="activity-item">
              <h3><?= e($post['title']) ?></h3>
              <p><?= e($post['category']) ?> · <?= e(formatDate($post['created_at'])) ?></p>
              <p class="meta">
                <?= e($post['comments']) ?> <?= $post['comments'] == 1 ? 'comment' : 'comments' ?> ·
                <a href="community.php?post=<?= (int) $post['post_id'] ?>">View discussion</a>
              </p>
            </article>
          <?php endforeach; ?>
          <?php if (!$posts): ?>
            <p class="empty-note">You haven't posted yet. <a href="community.php">Start a discussion</a>.</p>
          <?php endif; ?>
        </section>

        <!-- hosted events -->
        <section class="activity-card card" aria-labelledby="hosted-title">
          <h2 id="hosted-title">Events hosted</h2>
          <?php if ($hostedEvents): ?>
            <h3 class="hosted-group">Beach cleanups</h3>
            <?php foreach ($hostedEvents as $event): ?>
              <article class="activity-item">
                <h3><?= e($event['title']) ?></h3>
                <p><?= e(formatDate($event['event_date'])) ?> · <?= e(formatTime($event['start_time'])) ?> · Beach cleanup</p>
                <p class="meta">
                  <?= e($event['registered']) ?> / <?= e($event['max_participants']) ?> registered ·
                  <a href="cleanups.php?view=hosted">Manage event</a>
                </p>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
          <?php if ($hostedLessons): ?>
            <h3 class="hosted-group">Surf lessons</h3>
            <?php foreach ($hostedLessons as $lesson): ?>
              <article class="activity-item">
                <h3><?= e($lesson['title']) ?></h3>
                <p><?= e($lesson['instructor_name']) ?> · <?= e($lesson['spot_name']) ?> · <?= e(formatDate($lesson['lesson_date'])) ?> · <?= e(formatTime($lesson['start_time'])) ?></p>
                <p class="meta">
                  <?= e($lesson['skill_level']) ?> · <?= e(formatDuration($lesson['duration_minutes'])) ?> ·
                  <a href="lessons.php?tab=hosted">Manage</a>
                </p>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
          <?php if (!$hostedEvents && !$hostedLessons): ?>
            <p class="empty-note">You aren't hosting any upcoming events.</p>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
