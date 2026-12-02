<?php
// Shared header. Each page sets these three variables BEFORE including this file:
//   $pageTitle   - text for the browser tab
//   $currentPage - this page's file name, for example 'home.php'
//   $pageCss     - this page's stylesheet file name, for example 'home.css'
//   $extraHead   - optional HTML printed in <head>. Only the Home page sets this, for Leaflet.

// Nav links in order: file name => label (links are relative to pages/)
$navLinks = [
    'home.php'      => 'Home',
    'community.php' => 'Community',
    'cleanups.php'  => 'Beach Cleanups',
    'lessons.php'   => 'Surf Lessons',
    'account.php'   => 'My Account',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>

  <!-- Arimo font from Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;700&display=swap" rel="stylesheet">

  <!-- Shared styles, then this page's styles -->
  <link rel="stylesheet" href="../css/base.css">
  <link rel="stylesheet" href="../css/<?= htmlspecialchars($pageCss) ?>">
  <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>
  <header class="site-header">
    <span class="logo">SurfCrew</span>
    <nav class="site-nav">
      <?php foreach ($navLinks as $file => $label): ?>
        <a href="<?= $file ?>"<?= $file === $currentPage ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
  </header>

  <main class="container">
