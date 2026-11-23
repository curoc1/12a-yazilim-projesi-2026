<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

$root = dirname(__DIR__);
$config = STS\Infrastructure\Config::load($root);
if (!str_starts_with($config->runtime, $root . '/runtime/tests/')) {
    throw new RuntimeException('HTTP fixture requires an isolated test directory');
}
$app = STS\Application::boot($config);
$password = bin2hex(random_bytes(20));
$app->admin->bootstrapAdmin('http_fixture_admin', 'http-admin@fixture.invalid', $password);
// Consumed privately by http_smoke.py through a subprocess pipe. Never log this JSON.
echo json_encode(['username' => 'http_fixture_admin', 'password' => $password], JSON_THROW_ON_ERROR);
