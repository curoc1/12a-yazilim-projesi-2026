<?php
declare(strict_types=1);

$uriPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($uriPath === '/favicon.ico') {
    http_response_code(204);
    header('Cache-Control: public, max-age=86400');
    return true;
}

if (str_starts_with($uriPath, '/assets/')) {
    if (str_contains($uriPath, '..') || str_contains($uriPath, "\0")) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Geçersiz dosya yolu.';
        return true;
    }

    $assetsRoot = realpath(__DIR__ . '/assets');
    $target = realpath(__DIR__ . $uriPath);
    if ($assetsRoot === false || $target === false || !str_starts_with($target, $assetsRoot . DIRECTORY_SEPARATOR) || !is_file($target)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Dosya bulunamadı.';
        return true;
    }

    $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        default => 'application/octet-stream',
    };

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=300');
    header('Content-Length: ' . (string) filesize($target));
    readfile($target);
    return true;
}

require __DIR__ . '/index.php';
return true;
