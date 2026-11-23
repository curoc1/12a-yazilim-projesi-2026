<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

try {
    (new STS\Http\Kernel(STS\Application::boot()))->handle();
} catch (Throwable $error) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Uygulama şu anda başlatılamıyor. Yapılandırma ve çalışma dizini izinlerini kontrol edin.';
}
