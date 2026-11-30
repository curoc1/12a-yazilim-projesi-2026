<?php
declare(strict_types=1);

$currentPath = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$trail = array_column($breadcrumbs, 'href');
$trail[] = $currentPath;
$current = static fn(string $url): string => $currentPath === $url ? ' aria-current="page"' : '';
$openBranch = static fn(string $url): string => in_array($url, $trail, true) ? ' open data-current-branch' : '';
?>
<aside id="school-explorer" class="tree-pane no-print" aria-label="Okul menüsü">
    <div class="tree-pane__header">
        <a class="tree-pane__directory" href="/schools"<?= $current('/schools') ?>>Tüm okullar</a>
        <button type="button" class="btn btn--sm sidebar-close" aria-label="Okul menüsünü kapat" hidden>×</button>
    </div>
    <div class="tree-drawer" role="group" aria-label="Okullar, alanlar ve sınıflar">
        <?php if (!$schoolTree): ?><p class="tree-pane__empty">Aktif okul bulunamadı.</p><?php endif; ?>
        <?php foreach ($schoolTree as $id => $node): ?>
            <?php $schoolUrl = '/schools/' . $id; ?>
            <details data-branch="<?= $e($schoolUrl) ?>"<?= $openBranch($schoolUrl) ?>>
                <summary><?= $e($node['name']) ?></summary>
                <a href="<?= $e($schoolUrl) ?>"<?= $current($schoolUrl) ?>>Okul özeti</a>
                <?php foreach ($node['departments'] as $deptId => $dept): ?>
                    <?php $departmentUrl = '/departments/' . $deptId; ?>
                    <details data-branch="<?= $e($departmentUrl) ?>"<?= $openBranch($departmentUrl) ?>>
                        <summary><?= $e($dept['name']) ?></summary>
                        <a href="<?= $e($departmentUrl) ?>"<?= $current($departmentUrl) ?>>Alan panosu</a>
                        <?php foreach ($dept['classes'] as $classId => $name): ?>
                            <?php $classUrl = '/classes/' . $classId; ?>
                            <a href="<?= $e($classUrl) ?>"<?= $current($classUrl) ?>><?= $e($name) ?></a>
                            <?php if ($screen === 'student_detail' && (int) $detail['student']['class_id'] === (int) $classId): ?>
                                <span class="tree-profile" aria-current="page"><?= $e($detail['student']['full_name']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </details>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
    </div>
</aside>
