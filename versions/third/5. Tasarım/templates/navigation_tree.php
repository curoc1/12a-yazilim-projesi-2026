<?php
declare(strict_types=1);
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$trail = array_column($breadcrumbs, 'href');
$trail[] = $currentPath;
$current = static fn(string $url): string => $currentPath === $url ? ' aria-current="page"' : '';
?>
<aside class="tree-pane no-print">
    <nav aria-label="Okul gezgini">
        <details class="tree-drawer" open>
            <summary>Okul gezgini</summary>
            <?php if (!$schoolTree): ?><a href="/schools">Okul listesine git</a><?php endif; ?>
            <?php foreach ($schoolTree as $id => $node): ?>
                <?php $url = '/schools/' . $id; ?>
                <details <?= in_array($url, $trail, true) ? 'open' : '' ?>>
                    <summary><?= $e($node['name']) ?></summary>
                    <a href="<?= $e($url) ?>"<?= $current($url) ?>>Okul özeti</a>
                    <?php foreach ($node['departments'] as $deptId => $dept): ?>
                        <?php $url = '/departments/' . $deptId; ?>
                        <details <?= in_array($url, $trail, true) ? 'open' : '' ?>>
                            <summary><?= $e($dept['name']) ?></summary>
                            <a href="<?= $e($url) ?>"<?= $current($url) ?>>Alan panosu</a>
                            <?php foreach ($dept['classes'] as $classId => $name): ?>
                                <?php $url = '/classes/' . $classId; ?>
                                <a href="<?= $e($url) ?>"<?= $current($url) ?>><?= $e($name) ?></a>
                                <?php if ($screen === 'student_detail' && (int) $detail['student']['class_id'] === (int) $classId): ?>
                                    <span class="tree-profile" aria-current="page"><?= $e($detail['student']['full_name']) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </details>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </details>
    </nav>
</aside>
