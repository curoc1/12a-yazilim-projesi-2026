<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Domain\Problem;
use STS\Domain\Validate;
use Throwable;

final class Kernel
{
    public function __construct(private readonly Application $app) {}

    public function handle(): void
    {
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($path === '/health' && in_array($method, ['GET', 'HEAD'], true)) {
            header('Content-Type: application/json; charset=utf-8');
            if ($method === 'GET') {
                echo '{"status":"ok"}';
            }
            return;
        }
        if (in_array($method, ['GET', 'HEAD'], true) && !isset($_COOKIE['sts_session'])) {
            if ($path === '/login') {
                if ($method === 'HEAD') {
                    http_response_code(200);
                    header('Content-Type: text/html; charset=utf-8');
                    return;
                }
            } else {
                header('Location: /login', true, 303);
                return;
            }
        }
        $session = new Session($this->app);
        $session->start();
        $view = new Renderer($this->app, $session);
        $actor = null;
        try {
            $actor = $session->actor();
            if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) { throw new Problem('İstek yöntemi desteklenmiyor.', 405); }
            $routeMethod = $method === 'HEAD' ? 'GET' : $method;
            if ($routeMethod === 'POST') { $session->checkCsrf($_POST['_csrf'] ?? null); }
            $auth = new AuthController($this->app, $session, $view);
            if ($path === '/login') { $auth->login($routeMethod); return; }
            if (!$actor) {
                if ($routeMethod === 'GET') { header('Location: /login', true, 303); return; }
                throw new Problem('Devam etmek için giriş yapın.', 401);
            }
            if ($routeMethod === 'POST' && $path === '/logout') { $auth->logout(); return; }
            $admin = new AdminController($this->app, $session, $view);
            $tracking = new TrackingController($this->app, $session, $view);
            if ($routeMethod === 'GET') {
                if ($path === '/') {
                    $view->page('dashboard', ['title' => 'Stajlarım', 'internships' => $this->app->access->list($actor), 'summaryOnly' => $actor['role'] === 'guardian'], $actor);
                    return;
                }
                if ($path === '/admin') { $admin->index($actor); return; }
                if ($path === '/admin/audit') { $admin->audit($actor); return; }
                if (preg_match('#^/internships/([1-9][0-9]*)$#D', (string) $path, $match)) { $tracking->detail($actor, Validate::id($match[1])); return; }
                if ($path === '/reports' || $path === '/reports.csv') {
                    if ($path === '/reports.csv') {
                        $csv = $this->app->reports->csv($actor, $_GET);
                        header('Content-Type: text/csv; charset=utf-8');
                        header('Content-Disposition: attachment; filename="staj-raporu.csv"');
                        echo $csv;
                    } else {
                        $view->page('reports', ['title' => 'Raporlar', 'rows' => $this->app->reports->rows($actor, $_GET), 'filters' => $_GET, 'options' => $this->app->reports->filterOptions($actor)], $actor);
                    }
                    return;
                }
                if ($path === '/notifications') {
                    $view->page('notifications', ['title' => 'Bildirimler', 'notifications' => $this->app->notifications->list($actor)], $actor);
                    return;
                }
            } else {
                if (str_starts_with((string) $path, '/admin/')) { $admin->mutate($actor, $path, $_POST); return; }
                if (preg_match('#^/internships/([1-9][0-9]*)/([a-z/]+)$#D', (string) $path, $match)) { $tracking->mutate($actor, Validate::id($match[1]), $match[2], $_POST); return; }
                if ($path === '/notifications/read') {
                    $this->app->notifications->markRead($actor, Validate::id($_POST['id'] ?? null));
                    $session->flash('Bildirim okundu olarak işaretlendi.');
                    header('Location: /notifications', true, 303);
                    return;
                }
            }
            throw new Problem('Sayfa bulunamadı.', 404);
        } catch (Problem $problem) {
            $view->page('error', ['title' => 'İşlem tamamlanamadı', 'message' => $problem->getMessage(), 'status' => $problem->status], $actor, $problem->status);
        } catch (Throwable $error) {
            $reference = bin2hex(random_bytes(8));
            error_log(json_encode(['event' => 'http_error', 'reference' => $reference, 'class' => get_class($error), 'time' => gmdate('c')]) . PHP_EOL, 3, $this->app->config->runtime . '/http-errors.log');
            $view->page('error', ['title' => 'İşlem tamamlanamadı', 'message' => 'Beklenmeyen bir hata oluştu. Yöneticiye şu referansı iletin: ' . $reference, 'status' => 500], $actor, 500);
        }
    }
}
