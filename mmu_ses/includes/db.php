<?php
/**
 * Database connection (PDO)
 * --------------------------------------------------------------------
 * If you use XAMPP, the defaults below should work out of the box.
 * Change only if you have a custom MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'mmu_ses');
define('DB_USER', 'root');        // default XAMPP user
define('DB_PASS', '');            // default XAMPP password is empty

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('<h2 style="font-family:sans-serif;color:#991b1b;padding:30px;">'
        . 'Database connection failed</h2>'
        . '<p style="font-family:sans-serif;padding:0 30px;">'
        . htmlspecialchars($e->getMessage()) . '</p>'
        . '<p style="font-family:sans-serif;padding:0 30px;color:#6b7280;">'
        . 'Did you import <code>database/ses_setup.sql</code> in phpMyAdmin? '
        . 'And is your MySQL server (XAMPP) running?</p>');
}
