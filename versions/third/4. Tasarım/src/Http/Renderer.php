<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Infrastructure\Notifications;

final class Renderer
{
    public function __construct(
        private string $templatesDir,
        private Session $session,
        private Notifications $notifications,
        private \STS\School\SchoolRepository $schools,
    ) {}

    public function attendanceCalendar(\DateTimeImmutable $monthStart, array $attendanceDays): string
    {
        $e = self::escape(...);
        ob_start();
        require $this->templatesDir . '/attendance_calendar.php';
        return (string) ob_get_clean();
    }

    private static function escape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function render(string $view, array $data = [], ?array $actor = null): string
    {
        $e = self::escape(...);

        $tz = new \DateTimeZone('Europe/Istanbul');
        $dateTime = static function (mixed $ts) use ($tz): string {
            if ($ts === null || $ts === '') {
                return '—';
            }
            $intTs = (int) $ts;
            if ($intTs <= 0) {
                return '—';
            }
            return (new \DateTimeImmutable('@' . $intTs))->setTimezone($tz)->format('d.m.Y H:i');
        };

        $dateFmt = static function (mixed $iso): string {
            $str = trim((string) ($iso ?? ''));
            if ($str === '') {
                return '—';
            }
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $str, new \DateTimeZone('UTC'));
            return $dt && $dt->format('Y-m-d') === $str ? $dt->format('d.m.Y') : $str;
        };

        $phoneFmt = static function (mixed $raw): string {
            $digits = preg_replace('/\D+/', '', (string) ($raw ?? '')) ?? '';
            if (strlen($digits) === 10 && str_starts_with($digits, '5')) {
                return substr($digits, 0, 3) . ' ' . substr($digits, 3, 3) . ' ' . substr($digits, 6, 2) . ' ' . substr($digits, 8, 2);
            }
            return trim((string) ($raw ?? '')) !== '' ? (string) $raw : '—';
        };

        $roleLabel = static fn(string $role): string => match ($role) {
            'admin' => 'Okul Yöneticisi',
            'teacher' => 'Koordinatör Öğretmen',
            'workplace' => 'İşletme Yetkilisi',
            'student' => 'Öğrenci',
            'guardian' => 'Veli',
            default => $role,
        };

        $statusMeta = static fn(string $status): array => match ($status) {
            'active' => ['label' => 'İşletmede', 'class' => 'pill--success'],
            'unplaced' => ['label' => 'İşletmesiz', 'class' => 'pill--warning'],
            'transferred' => ['label' => 'Nakil / Değişiklik', 'class' => 'pill--info'],
            'completed' => ['label' => 'Tamamlandı', 'class' => 'pill--neutral'],
            'cancelled' => ['label' => 'İptal', 'class' => 'pill--danger'],
            'present' => ['label' => 'Geldi', 'class' => 'pill--success'],
            'absent' => ['label' => 'Gelmedi', 'class' => 'pill--danger'],
            'excused' => ['label' => 'İzinli', 'class' => 'pill--info'],
            'late' => ['label' => 'Geç Geldi', 'class' => 'pill--warning'],
            'draft' => ['label' => 'Taslak', 'class' => 'pill--neutral'],
            'submitted' => ['label' => 'İncelemede', 'class' => 'pill--info'],
            'correction_requested' => ['label' => 'Düzeltme', 'class' => 'pill--warning'],
            'approved' => ['label' => 'Onaylandı', 'class' => 'pill--success'],
            default => ['label' => $status, 'class' => 'pill--neutral'],
        };

        $csrf = $this->session->csrf();
        $csrfField = '<input type="hidden" name="_csrf" value="' . $e($csrf) . '">';
        $flash = $this->session->consumeFlash();
        $credentials = $this->session->consumeCredentials();
        $oldInput = $this->session->consumeOldInput();
        $oldForm = $oldInput['form'];
        $oldData = $oldInput['data'];
        $old = static function (string $name, string $default = '', ?string $form = null) use ($oldForm, $oldData): string {
            if ($form !== null && $oldForm !== $form) {
                return $default;
            }
            return isset($oldData[$name]) && is_scalar($oldData[$name]) ? (string) $oldData[$name] : $default;
        };
        $inlineErrorRendered = false;
        $formError = static function (string $form) use ($oldForm, $flash, $e, &$inlineErrorRendered): string {
            if ($form !== $oldForm || ($flash['type'] ?? '') !== 'error') {
                return '';
            }

            $inlineErrorRendered = true;
            return '<div class="alert alert--error field--full" role="alert" tabindex="-1" data-form-error>'
                . $e($flash['message']) . '</div>';
        };
        $unreadCount = $actor !== null ? $this->notifications->unreadCount($actor) : 0;

        $title = (string) ($data['title'] ?? 'Staj Takip Sistemi');
        $activeNav = (string) ($data['activeNav'] ?? '');
        $breadcrumbs = is_array($data['breadcrumbs'] ?? null) ? $data['breadcrumbs'] : [];

        $viewPath = $this->templatesDir . '/' . basename($view) . '.php';
        if (!is_file($viewPath)) {
            throw new \RuntimeException('Şablon bulunamadı: ' . $view);
        }

        $vars = array_merge($data, [
            'actor' => $actor,
            'e' => $e,
            'dateTime' => $dateTime,
            'dateFmt' => $dateFmt,
            'phoneFmt' => $phoneFmt,
            'roleLabel' => $roleLabel,
            'statusMeta' => $statusMeta,
            'csrf' => $csrf,
            'csrfField' => $csrfField,
            'flash' => $flash,
            'credentials' => $credentials,
            'oldForm' => $oldForm,
            'oldData' => $oldData,
            'old' => $old,
            'formError' => $formError,
            'unreadCount' => $unreadCount,
            'title' => $title,
            'activeNav' => $activeNav,
            'breadcrumbs' => $breadcrumbs,
        ]);

        $renderFile = static function (string $__path, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            require $__path;
            return (string) ob_get_clean();
        };

        $isAdmin = ($actor['role'] ?? null) === 'admin';
        $vars['showSchoolExplorer'] = $isAdmin && $activeNav === 'schools';
        $vars['schoolTree'] = $vars['showSchoolExplorer'] ? $this->schools->navigationTree() : [];
        $vars['screen'] = $view;
        $vars['content'] = $renderFile($viewPath, $vars);
        if ($inlineErrorRendered) {
            $vars['flash'] = null;
        }
        if ($isAdmin) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $this->rememberNavigationLocation($activeNav);
            }
            $vars['navigationPreferences'] = $this->session->navigationPreferences();
            $vars['schoolsNavUrl'] = $this->session->navigationLocation('schools', '/schools');
            $vars['auditNavUrl'] = $this->session->navigationLocation('audit', '/admin/audit');
            $vars['navigationScope'] = hash('sha256', 'school-explorer:' . $csrf);
        }
        return $renderFile($this->templatesDir . '/layout.php', $vars);
    }

    private function rememberNavigationLocation(string $section): void
    {
        $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        if ($section === 'schools' && preg_match('#^/(?:schools(?:/[0-9]+)?|(?:departments|classes|students|internships)/[0-9]+)$#D', $path) === 1) {
            $allowed = ['tab', 'archived', 'month'];
        } elseif ($section === 'audit' && $path === '/admin/audit') {
            $allowed = ['q', 'category', 'action', 'from', 'to', 'actor', 'page', 'per_page'];
        } else {
            return;
        }
        $query = [];
        foreach ($allowed as $key) {
            $value = $_GET[$key] ?? null;
            if (is_string($value) && $value !== '' && strlen($value) <= 480) {
                $query[$key] = $value;
            }
        }
        $url = $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        $this->session->rememberNavigationLocation($section, $url);
    }

}
