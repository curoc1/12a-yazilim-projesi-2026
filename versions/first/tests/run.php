<?php
declare(strict_types=1);

require __DIR__.'/TestSuite.php';
$t = new TestSuite();
$t->test('Application bootstrap exists', function () use ($t): void {
    $t->true(is_file(__DIR__.'/../bootstrap.php'), 'Application not implemented');
});
if ($t->failed) { exit(1); }
require __DIR__.'/../bootstrap.php';
require __DIR__.'/MutableClock.php';
require __DIR__.'/fixtures.php';
$root = dirname(__DIR__);
$directory = $root.'/runtime/tests/run-'.bin2hex(random_bytes(6));
putenv('STS_DATA_DIR='.$directory);
$clock = new MutableClock(strtotime('2026-11-06 12:00:00 UTC'));
$app = STS\Application::boot(STS\Infrastructure\Config::load($root), $clock);
$fx = sts_fixture($app);
foreach (['integration.php', 'tracking.php', 'maintenance.php'] as $file) {
    if (!is_file(__DIR__.'/'.$file)) {
        $t->test($file.' implemented', fn() => $t->true(false, 'Test file missing'));
        continue;
    }
    $run = require __DIR__.'/'.$file;
    $run($t, $app, $fx);
}
echo "RESULT {$t->passed} passed; {$t->failed} failed\n";
if ($t->failed === 0 && is_dir($directory)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $entry) {
        $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
    }
    @rmdir($directory);
}
exit($t->failed > 0 ? 1 : 0);
