<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use STS\Application;
use STS\Http\Kernel;

try {
    $app = Application::boot();
    $kernel = new Kernel($app);
    $kernel->handle();
} catch (\Throwable $error) {
    error_log('[STS-V3] Boot failure: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    echo 'Uygulama şu anda başlatılamıyor. Yapılandırma ve çalışma dizini izinlerini kontrol edin.';
}
