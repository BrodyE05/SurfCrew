<?php
$pageTitle   = 'SurfCrew - My Account';
$currentPage = 'account.php';
$pageCss     = 'account.css';

// ---------- 1. Sample data ----------
// DATABASE PLAN:
//   Once login exists, the logged-in user's id comes from the session and
//   each array below becomes a prepared-statement query, for example:
//       require __DIR__ . '/../includes/db.php';   // gives us $pdo
//       $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
//       $stmt->execute([$userId]);
//       $user = $stmt->fetch();
// UNTIL THEN: hard-coded arrays that match the Figma demo.

$user = [
    'name'          => 'Sam Rivera',
    'username'      => 'sam_rivera',
    'verified'      => true,
    'bio'           => 'Santa Cruz local, weekend surfer, and beach cleanup organizer. Always happy to meet new people in the lineup.',
    'member_since'  => 'March 2025',
    'email'         => 'sam.rivera@example.com',
    'notifications' => 'Email enabled',
];

// Numbers for the three stat cards at the top
$stats = [
    ['value' => 6, 'label' => 'Cleanups attended'],
    ['value' => 3, 'label' => 'Lessons registered for'],
    ['value' => 4, 'label' => 'Discussions created'],
];

// Cleanups this user is registered for. 'is_host' adds "You are the host".
$cleanups = [
    ['title' => 'Cowell Beach morning cleanup', 'location' => 'Cowell Beach',   'date' => 'Nov 14, 2026', 'time' => '9:00 AM',  'duration' => '2 hours',    'is_host' => true],
    ['title' => 'Keep Pleasure Point clean',    'location' => 'Pleasure Point', 'date' => 'Nov 21, 2026', 'time' => '10:00 AM', 'duration' => '90 minutes', 'is_host' => false],
];

// Surf lessons this user is registered for
$lessons = [
    ['title' => 'First waves at Cowell',             'instructor' => 'Jordan Lee',  'date' => 'Nov 15, 2026', 'time' => '8:00 AM', 'level' => 'Beginner',     'duration' => '90 minutes'],
    ['title' => 'Build your turns at Pleasure Point', 'instructor' => 'Alex Morgan', 'date' => 'Nov 22, 2026', 'time' => '7:30 AM', 'level' => 'Intermediate', 'duration' => '2 hours'],
];

// Community posts this user started
$posts = [
    ['title' => 'Anyone joining the Cowell cleanup on Saturday?', 'category' => 'General Discussion', 'date' => 'Nov 4, 2026',  'comments' => 3],
    ['title' => 'Weekend surf meetup at Cowell?',                 'category' => 'Surf Meetups',       'date' => 'Oct 30, 2026', 'comments' => 6],
];

// Cleanup events this user is hosting
$hostedEvents = [
    ['title' => 'Cowell Beach morning cleanup', 'date' => 'Nov 14, 2026', 'time' => '9:00 AM', 'registered' => 18, 'capacity' => 30],
    ['title' => 'Seabright shoreline sweep',    'date' => 'Nov 28, 2026', 'time' => '9:30 AM', 'registered' => 8,  'capacity' => 20],
];


// ---------- 2. Small helpers ----------
// Short name for htmlspecialchars(), since every piece of user data shown
// on the page must go through it (team rule 6).
function e($text) {
    return htmlspecialchars((string) $text);
}

// Initials for the avatar circle, for example "Sam Rivera" -> "SR".
$initials = '';
foreach (explode(' ', $user['name']) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}


// ---------- 3. Start the page ----------
require __DIR__ . '/../includes/header.php';
?>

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
        <h2 class="profile-name"><?= e($user['name']) ?></h2>
        <p class="profile-username">@<?= e($user['username']) ?></p>
        <?php if ($user['verified']): ?>
          <span class="verified-badge">✓ Verified</span>
        <?php endif; ?>
        <p class="profile-bio"><?= e($user['bio']) ?></p>
        <p class="meta">Member since <?= e($user['member_since']) ?></p>
        <div class="card-actions">
          <button type="button" class="btn btn-secondary btn-small">Edit Profile</button>
        </div>
      </section>

      <section class="settings-card card" aria-labelledby="settings-title">
        <h2 id="settings-title">Account settings</h2>
        <p>Email: <?= e($user['email']) ?></p>
        <p>Notifications: <?= e($user['notifications']) ?></p>
        <div class="card-actions">
          <button type="button" class="btn btn-secondary btn-small">Edit settings</button>
          <button type="button" class="btn btn-secondary btn-small">Password</button>
          <button type="button" class="btn btn-secondary btn-small">Log out</button>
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
              <p><?= e($cleanup['location']) ?> · <?= e($cleanup['date']) ?> · <?= e($cleanup['time']) ?></p>
              <div class="item-bottom">
                <p class="meta">
                  Registered · <?= e($cleanup['duration']) ?>
                  <?php if ($cleanup['is_host']): ?> · You are the host<?php endif; ?>
                </p>
                <button type="button" class="btn btn-secondary btn-small">Unregister</button>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <!-- registered lessons -->
        <section class="activity-card card" aria-labelledby="lessons-title">
          <h2 id="lessons-title">Registered surf lessons</h2>
          <?php foreach ($lessons as $lesson): ?>
            <article class="activity-item">
              <h3><?= e($lesson['title']) ?></h3>
              <p><?= e($lesson['instructor']) ?> · <?= e($lesson['date']) ?> · <?= e($lesson['time']) ?></p>
              <div class="item-bottom">
                <p class="meta">Registered · <?= e($lesson['level']) ?> · <?= e($lesson['duration']) ?></p>
                <button type="button" class="btn btn-secondary btn-small">Unregister</button>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <!-- community posts -->
        <section class="activity-card card" aria-labelledby="posts-title">
          <h2 id="posts-title">Community discussion posts</h2>
          <?php foreach ($posts as $post): ?>
            <article class="activity-item">
              <h3><?= e($post['title']) ?></h3>
              <p><?= e($post['category']) ?> · <?= e($post['date']) ?></p>
              <p class="meta">
                <?= e($post['comments']) ?> comments ·
                <a href="community.php">View discussion</a>
              </p>
            </article>
          <?php endforeach; ?>
        </section>

        <!-- hosted events -->
        <section class="activity-card card" aria-labelledby="hosted-title">
          <h2 id="hosted-title">Events hosted</h2>
          <?php foreach ($hostedEvents as $event): ?>
            <article class="activity-item">
              <h3><?= e($event['title']) ?></h3>
              <p><?= e($event['date']) ?> · <?= e($event['time']) ?> · Beach cleanup</p>
              <p class="meta">
                <?= e($event['registered']) ?> / <?= e($event['capacity']) ?> registered ·
                <a href="cleanups.php">Manage event</a>
              </p>
            </article>
          <?php endforeach; ?>
        </section>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
