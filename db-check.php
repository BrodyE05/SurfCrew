<?php
// Teammates open this page to verify their setup. Delete this file before submission.
try {
    require __DIR__ . '/includes/db.php';
    echo 'Database connection OK';
} catch (PDOException $e) {
    echo htmlspecialchars($e->getMessage());
}
