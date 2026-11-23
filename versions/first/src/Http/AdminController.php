<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Domain\Problem;
use STS\Domain\Validate;

final class AdminController
{
    public function __construct(private readonly Application $app, private readonly Session $session, private readonly Renderer $view) {}

    public function index(array $actor): void
    {
        $this->view->page('admin', ['title' => 'Yönetim', 'users' => $this->app->admin->users($actor), 'catalog' => $this->app->school->catalog($actor)], $actor);
    }

    public function audit(array $actor): void
    {
        $this->view->page('audit', ['title' => 'Denetim günlüğü', 'entries' => $this->app->admin->auditLog($actor)], $actor);
    }

    public function mutate(array $actor, string $path, array $data): void
    {
        $this->app->access->requireRole($actor, ['admin']);
        $id = static fn (): int => Validate::id($data['id'] ?? null);
        switch ($path) {
            case '/admin/users/create': $this->app->admin->createUser($actor, $data); break;
            case '/admin/users/update': $this->app->admin->updateUser($actor, $id(), $data); break;
            case '/admin/users/reset': $this->app->admin->resetPassword($actor, $id(), is_string($data['password'] ?? null) ? $data['password'] : ''); break;
            case '/admin/users/state': $this->app->admin->setState($actor, $id(), Validate::text($data['state'] ?? '', 'Durum', 30)); break;
            case '/admin/users/unlock': $this->app->admin->unlock($actor, $id()); break;
            case '/admin/workplaces/create': $this->app->school->createWorkplace($actor, $data); break;
            case '/admin/workplaces/update': $this->app->school->updateWorkplace($actor, $id(), $data); break;
            case '/admin/terms/create': $this->app->school->createTerm($actor, $data); break;
            case '/admin/links/guardian': $this->app->school->linkGuardian($actor, Validate::id($data['guardian_id'] ?? null), Validate::id($data['student_id'] ?? null)); break;
            case '/admin/links/guardian/remove': $this->app->school->unlinkGuardian($actor, Validate::id($data['guardian_id'] ?? null), Validate::id($data['student_id'] ?? null)); break;
            case '/admin/links/official': $this->app->school->linkOfficial($actor, Validate::id($data['workplace_id'] ?? null), Validate::id($data['user_id'] ?? null)); break;
            case '/admin/links/official/remove': $this->app->school->unlinkOfficial($actor, Validate::id($data['workplace_id'] ?? null), Validate::id($data['user_id'] ?? null)); break;
            case '/admin/internships/create': $this->app->school->assign($actor, $data); break;
            case '/admin/internships/update': $this->app->school->updateAssignment($actor, $id(), $data); break;
            case '/admin/archive':
                if (!in_array($data['archived'] ?? null, ['0', '1'], true)) { throw new Problem('Arşiv durumu geçersiz.'); }
                $this->app->school->archive($actor, Validate::text($data['entity'] ?? '', 'Kayıt türü', 30), $id(), $data['archived'] === '1');
                break;
            default: throw new Problem('Sayfa bulunamadı.', 404);
        }
        $this->session->flash('Değişiklik kaydedildi.');
        header('Location: /admin', true, 303);
    }
}
