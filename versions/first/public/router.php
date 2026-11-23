<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/assets/app.css') {
    header('Content-Type: text/css; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    readfile(__DIR__ . '/assets/app.css');
    return true;
}
require __DIR__ . '/index.php';
return true;
