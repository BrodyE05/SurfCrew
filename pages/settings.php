<?php
$pageTitle   = 'SurfCrew - Account Settings';
$currentPage = 'account.php';   // keeps "My Account" highlighted in the nav
$pageCss     = 'account.css';   // same styles as the account page

// ---------- 1. Session, database, and login check ----------
session_start();
require __DIR__ . '/../includes/db.php';   // gives us $pdo

// Only logged-in users can change settings. Everyone else goes to log in.
if (!isset($_SESSION['user_id'])) {
    header('Location: account.php');
    exit;
}
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT user_id, email, notifications_on, password_hash FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

// The account no longer exists: log out and go back to the login page
if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: account.php');
    exit;
}


// ---------- 2. Small helpers ----------
// Short name for htmlspecialchars() (team rule 6)
function e($text) {
    return htmlspecialchars((string) $text);
}


// ---------- 3. Handle the two forms ----------
// A hidden input named "action" says which form was sent.
$settingsErrors = [];
$passwordErrors = [];
$emailValue     = $user['email'];
$notifyValue    = (bool) $user['notifications_on'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'settings') {
        $rawEmail    = $_POST['email'] ?? '';
        $emailValue  = is_string($rawEmail) ? trim($rawEmail) : '';
        $notifyValue = isset($_POST['notifications']);   // an unticked checkbox is not sent at all

        if (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || strlen($emailValue) > 120) {
            $settingsErrors[] = 'Enter a valid email address.';
        } else {
            // The email must not belong to a different account
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
            $stmt->execute([$emailValue, $userId]);
            if ($stmt->fetch()) {
                $settingsErrors[] = 'Another account already uses that email.';
            }
        }

        if (!$settingsErrors) {
            $stmt = $pdo->prepare('UPDATE users SET email = ?, notifications_on = ? WHERE user_id = ?');
            $stmt->execute([$emailValue, $notifyValue ? 1 : 0, $userId]);
            $_SESSION['flash'] = 'settings';
            header('Location: settings.php');
            exit;
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!is_string($current) || !password_verify($current, $user['password_hash'])) {
            $passwordErrors[] = 'Your current password is incorrect.';
        }
        if (!is_string($new) || strlen($new) < 8) {
            $passwordErrors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $passwordErrors[] = 'The new passwords do not match.';
        }

        if (!$passwordErrors) {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);   // fresh session id after a password change
            $_SESSION['flash'] = 'password';
            header('Location: settings.php#password');
            exit;
        }
    }
}

// A one-time "saved" message set just before the redirect above
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);


// ---------- 4. Start the page ----------
require __DIR__ . '/../includes/header.php';
?>

<section class="account-page" aria-labelledby="settings-page-title">
  <div class="account-intro">
    <p class="back-link"><a href="account.php">← Back to My Account</a></p>
    <h1 id="settings-page-title">Account settings</h1>
    <p>Update your email, notifications, and password.</p>
  </div>

  <div class="auth-layout">
    <!-- email and notifications -->
    <form class="auth-card card" method="post" action="settings.php" aria-labelledby="settings-title">
      <h2 id="settings-title">Settings</h2>
      <input type="hidden" name="action" value="settings">

      <?php if ($flash === 'settings'): ?>
        <p class="form-success" role="status">Your settings were saved.</p>
      <?php endif; ?>
      <?php if ($settingsErrors): ?>
        <ul class="form-error" role="alert">
          <?php foreach ($settingsErrors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <div class="form-field">
        <label for="settings-email">Email</label>
        <input id="settings-email" name="email" type="email" maxlength="120" autocomplete="email" required
               value="<?= e($emailValue) ?>">
      </div>

      <label class="checkbox-field">
        <input type="checkbox" name="notifications" <?= $notifyValue ? 'checked' : '' ?>>
        Email me about my cleanups, lessons, and replies
      </label>

      <button type="submit" class="btn btn-primary">Save settings</button>
    </form>

    <!-- change password -->
    <form id="password" class="auth-card card" method="post" action="settings.php" aria-labelledby="password-title">
      <h2 id="password-title">Change password</h2>
      <input type="hidden" name="action" value="password">

      <?php if ($flash === 'password'): ?>
        <p class="form-success" role="status">Your password was changed.</p>
      <?php endif; ?>
      <?php if ($passwordErrors): ?>
        <ul class="form-error" role="alert">
          <?php foreach ($passwordErrors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <!-- hidden username helps password managers know which account this is -->
      <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>

      <div class="form-field">
        <label for="current-password">Current password</label>
        <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
      </div>
      <div class="form-field">
        <label for="new-password">New password</label>
        <input id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
        <p class="meta">At least 8 characters.</p>
      </div>
      <div class="form-field">
        <label for="confirm-password">Confirm new password</label>
        <input id="confirm-password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
      </div>

      <button type="submit" class="btn btn-primary">Change password</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
