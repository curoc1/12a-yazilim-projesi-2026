<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;

final class Renderer
{
    public function __construct(private readonly Application $app, private readonly Session $session) {}

    public function page(string $template, array $data = [], ?array $actor = null, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        $e = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = $this->session->token();
        $hidden = static function (array $fields) use ($e, $csrf): void {
            echo '<input type="hidden" name="_csrf" value="'.$e($csrf).'">';
            foreach ($fields as $name=>$value) { echo '<input type="hidden" name="'.$e($name).'" value="'.$e($value).'">'; }
        };
        $flash = $this->session->takeFlash();
        $isAdmin = $actor && $this->app->access->can($actor, 'admin');
        $canReport = $actor && $this->app->access->can($actor, 'report');
        $currentPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $unreadCount = $actor ? $this->app->notifications->unreadCount($actor) : 0;
        $backHref = null;
        $backLabel = null;
        if ($actor) {
            if (preg_match('#^/internships/([1-9][0-9]*)#', $currentPath, $m) && $status !== 404) {
                $backHref = '/internships/' . $m[1];
                $backLabel = 'Staj dosyasına dön';
            } elseif ($isAdmin && str_starts_with($currentPath, '/admin/audit')) {
                $backHref = '/admin/audit';
                $backLabel = 'Denetim günlüğüne dön';
            } elseif ($isAdmin && str_starts_with($currentPath, '/admin')) {
                $backHref = '/admin';
                $backLabel = 'Yönetim paneline dön';
            } elseif ($canReport && str_starts_with($currentPath, '/reports')) {
                $backHref = '/reports';
                $backLabel = 'Raporlara dön';
            } elseif (str_starts_with($currentPath, '/notifications')) {
                $backHref = '/notifications';
                $backLabel = 'Bildirimlere dön';
            }
        }
        $roleNames = ['admin' => 'Yönetici', 'teacher' => 'Koordinatör öğretmen', 'workplace' => 'İşletme yetkilisi', 'student' => 'Öğrenci', 'guardian' => 'Veli'];
        $roles = $roleNames;
        $statusNames = ['present' => 'Geldi', 'absent' => 'Gelmedi', 'excused' => 'İzinli', 'late' => 'Geç geldi', 'draft' => 'Taslak', 'submitted' => 'İncelemede', 'approved' => 'Onaylandı', 'correction' => 'Düzeltme istendi', 'correction_requested' => 'Düzeltme istendi'];
        $dateTime = static fn (mixed $timestamp): string => $timestamp ? gmdate('d.m.Y H:i', (int) $timestamp) . ' UTC' : '—';
        $templateFile = $this->app->config->root . '/templates/' . $template . '.php';
        extract($data, EXTR_SKIP);
        require $this->app->config->root . '/templates/layout.php';
    }
}
