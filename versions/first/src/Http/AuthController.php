<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Domain\Problem;

final class AuthController
{
    public function __construct(private readonly Application $app, private readonly Session $session, private readonly Renderer $view) {}

    public function login(string $method): void
    {
        if ($method === 'GET') {
            $this->view->page('login', ['title' => 'Giriş']);
            return;
        }
        try {
            $identifier = $_POST['identifier'] ?? '';
            $password = $_POST['password'] ?? '';
            if (!is_string($identifier) || !is_string($password)) {
                throw new Problem('Giriş bilgileri geçersiz.', 422);
            }
            $this->session->login($this->app->auth->login($identifier, $password));
            header('Location: /', true, 303);
        } catch (Problem $problem) {
            $this->view->page('login', ['title' => 'Giriş', 'error' => $problem->getMessage()], null, $problem->status);
        }
    }

    public function logout(): void
    {
        $this->session->logout();
        $this->session->flash('Güvenle çıkış yaptınız.');
        header('Location: /login', true, 303);
    }
}
