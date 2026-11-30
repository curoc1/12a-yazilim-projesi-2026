<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Domain\Problem;
use STS\Identity\AuthService;
use STS\Infrastructure\Config;
use STS\Shared\Clock;

final class Session
{
    public function __construct(
        private Config $config,
        private Clock $clock,
    ) {}

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = $this->isSecureRequest();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', (string) max($this->config->sessionIdleSeconds, 1800));

        session_save_path($this->config->sessionsPath);
        session_name('STSV3SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public function login(array $user): void
    {
        $this->start();
        session_regenerate_id(true);
        $_SESSION = [
            'uid' => (int) $user['id'],
            'auth_version' => (int) $user['auth_version'],
            'last_seen' => $this->clock->now(),
            'csrf' => bin2hex(random_bytes(32)),
        ];
    }

    public function logout(): void
    {
        $this->start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => $this->clock->now() - 42000,
                'path' => '/',
                'domain' => '',
                'secure' => $this->isSecureRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }

    public function user(AuthService $auth): ?array
    {
        $this->start();
        if (empty($_SESSION['uid']) || !is_int($_SESSION['uid'])) {
            return null;
        }

        $now = $this->clock->now();
        $lastSeen = isset($_SESSION['last_seen']) ? (int) $_SESSION['last_seen'] : 0;
        if ($lastSeen > 0 && ($now - $lastSeen) > $this->config->sessionIdleSeconds) {
            $this->logout();
            $this->start();
            $this->flash('warning', 'Oturumunuz hareketsizlik süresi dolduğu için sonlandırıldı. Lütfen yeniden giriş yapınız.');
            return null;
        }

        $user = $auth->user((int) $_SESSION['uid']);
        if (
            $user === null
            || empty($user['active'])
            || $user['archived_at'] !== null
            || (int) $user['auth_version'] !== (int) ($_SESSION['auth_version'] ?? -1)
        ) {
            $this->logout();
            return null;
        }

        $_SESSION['last_seen'] = $now;
        return $user;
    }

    public function csrf(): string
    {
        $this->start();
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public function verifyCsrf(mixed $token): void
    {
        $this->start();
        $expected = $_SESSION['csrf'] ?? null;
        if (!is_string($token) || !is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
            throw new Problem('Güvenlik doğrulaması (CSRF) başarısız. Sayfayı yenileyip yeniden deneyiniz.', 403);
        }
    }

    /** @return array{schools: bool, audit: bool} */
    public function navigationPreferences(): array
    {
        $this->start();
        return [
            'schools' => $_SESSION['navigation_preferences']['schools'] ?? true,
            'audit' => $_SESSION['navigation_preferences']['audit'] ?? true,
        ];
    }

    public function saveNavigationPreferences(bool $schools, bool $audit): void
    {
        $this->start();
        $preferences = ['schools' => $schools, 'audit' => $audit];
        $_SESSION['navigation_preferences'] = $preferences;
        foreach ($preferences as $section => $remember) {
            if (!$remember) {
                unset($_SESSION['navigation_locations'][$section]);
            }
        }
    }

    public function rememberNavigationLocation(string $section, string $location): void
    {
        if ($this->navigationPreferences()[$section] ?? false) {
            $_SESSION['navigation_locations'][$section] = $location;
        }
    }

    public function navigationLocation(string $section, string $fallback): string
    {
        if (!$this->navigationPreferences()[$section]) {
            return $fallback;
        }
        return $_SESSION['navigation_locations'][$section] ?? $fallback;
    }

    public function flash(string $type, string $message, ?int $expiresAt = null): void
    {
        $this->start();
        $allowed = ['success', 'error', 'warning', 'info'];
        $_SESSION['_flash'] = [
            'type' => in_array($type, $allowed, true) ? $type : 'info',
            'message' => $message,
            'expires_at' => $expiresAt,
        ];
    }

    public function consumeFlash(): ?array
    {
        $this->start();
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        if (isset($flash['expires_at'])) {
            $remaining = (int) $flash['expires_at'] - $this->clock->now();
            if ($remaining <= 0) {
                return null;
            }
            $flash['remaining_seconds'] = $remaining;
        }
        return $flash;
    }

    /**
     * One-time credential delivery banner (shown ONCE after account creation/reset, immediately deleted on render).
     */
    public function flashCredentials(array $credentials): void
    {
        $this->start();
        $_SESSION['_credentials'] = $credentials;
    }

    public function consumeCredentials(): ?array
    {
        $this->start();
        if (!isset($_SESSION['_credentials']) || !is_array($_SESSION['_credentials'])) {
            return null;
        }
        $creds = $_SESSION['_credentials'];
        unset($_SESSION['_credentials']);
        return $creds;
    }

    public function flashOldInput(string $formKey, array $data): void
    {
        $this->start();
        $_SESSION['_old_input'] = [
            'form' => substr($formKey, 0, 200),
            'data' => $this->sanitizeOldInput($data),
        ];
    }

    /**
     * @return array{form: string, data: array<string, mixed>}
     */
    public function consumeOldInput(): array
    {
        $this->start();
        if (!isset($_SESSION['_old_input']) || !is_array($_SESSION['_old_input'])) {
            return ['form' => '', 'data' => []];
        }
        $old = $_SESSION['_old_input'];
        unset($_SESSION['_old_input']);
        return [
            'form' => is_string($old['form'] ?? null) ? $old['form'] : '',
            'data' => is_array($old['data'] ?? null) ? $old['data'] : [],
        ];
    }

    private function sanitizeOldInput(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $k = (string) $key;
            if (preg_match('/password|csrf|token|secret/i', $k) === 1) {
                continue;
            }
            if (is_array($value)) {
                $clean[$k] = $this->sanitizeOldInput($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$k] = substr((string) ($value ?? ''), 0, 1000);
            }
        }
        return $clean;
    }

    private function isSecureRequest(): bool
    {
        if ($this->config->cookieSecure) {
            return true;
        }
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
