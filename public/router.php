<?php
// Router script for PHP's built-in web server (php -S 127.0.0.1:8001 -t public public/router.php)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Serve existing static assets directly (uploads, favicon, etc.), never PHP source outside index.php
if ($path !== '/' && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
    return false;
}

require __DIR__ . '/index.php';
