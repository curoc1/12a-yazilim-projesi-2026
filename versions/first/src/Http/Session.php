<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Domain\Problem;

final class Session
{
    public function __construct(private readonly Application $app) {}

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $this->app->config->idleSeconds);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_save_path($this->app->config->sessionPath);
        session_name('sts_session');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => $this->app->config->cookieSecure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        session_start();
        if (!isset($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
    }

    public function actor(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $now = $this->app->clock->now();
        $expired = $now - (int) ($_SESSION['last_activity'] ?? 0) >= $this->app->config->idleSeconds;
        $actor = $this->app->auth->user((int) $_SESSION['user_id']);
        if ($expired || !$actor || !(bool) $actor['active'] || $actor['archived_at'] !== null
            || (int) $actor['auth_version'] !== (int) ($_SESSION['auth_version'] ?? -1)) {
            $this->logout();
            $this->flash('Oturumunuz sona erdi. Lütfen yeniden giriş yapın.');
            return null;
        }
        $_SESSION['last_activity'] = $now;
        return $actor;
    }

    public function login(array $actor): void
    {
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => (int) $actor['id'], 'auth_version' => (int) $actor['auth_version'],
            'last_activity' => $this->app->clock->now(), '_csrf' => bin2hex(random_bytes(32)),
        ];
    }

    public function logout(): void
    {
        $_SESSION = ['_csrf' => bin2hex(random_bytes(32))];
        session_regenerate_id(true);
    }

    public function token(): string { return (string) $_SESSION['_csrf']; }

    public function checkCsrf(mixed $token): void
    {
        if (!is_string($token) || !hash_equals($this->token(), $token)) {
            throw new Problem('Formun güvenlik doğrulaması başarısız. Sayfayı yenileyip yeniden deneyin.', 403);
        }
    }

    public function flash(string $message): void { $_SESSION['_flash'] = $message; }

    public function takeFlash(): ?string
    {
        $message = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return is_string($message) ? $message : null;
    }
}
