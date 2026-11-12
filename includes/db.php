<?php
// Database connection. Include this file on any page that needs the database.
// It gives you a PDO connection in $pdo.

$configFile = __DIR__ . '/../config/config.php';

// Stop with a clear message if the teammate has not made their config yet
if (!file_exists($configFile)) {
    die('config/config.php is missing. Copy config/config.example.php to config/config.php and fill in your credentials.');
}

$config = require $configFile;

$dsn = 'mysql:host=' . $config['host']
     . ';dbname=' . $config['dbname']
     . ';charset=' . $config['charset'];

$pdo = new PDO($dsn, $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw errors as exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as arrays
]);
