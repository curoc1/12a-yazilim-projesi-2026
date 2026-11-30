<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Automation\Automation;
use STS\Domain\{PasswordGenerator, Problem, Validate};
use STS\Infrastructure\{GmailSmtp, TeacherMailRateLimit};

final class Kernel
{
    private Session $session;
    private Renderer $renderer;

    public function __construct(private Application $app)
    {
        $this->session = new Session($app->config, $app->clock);
        $this->renderer = new Renderer($app->config->root . '/templates', $this->session, $app->notifications, $app->schoolRepository);
    }

    public function handle(): void
    {
        $this->sendSecurityHeaders();

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $isHead = $method === 'HEAD';
        $effectiveMethod = $isHead ? 'GET' : $method;
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $isApi = str_starts_with($path, '/api/') || $path === '/health';
        $actor = null;

        try {
            if ($effectiveMethod === 'GET' && $path === '/robots.txt') {
                http_response_code(200);
                header('Content-Type: text/plain; charset=utf-8');
                echo "User-agent: *\nDisallow: /\n";
                return;
            }

            if ($effectiveMethod === 'GET' && $path === '/health') {
                $dbOk = $this->app->db->one('SELECT 1 AS ok') !== null;
                $runtimeWritable = is_writable($this->app->config->runtime) && is_writable($this->app->config->sessionsPath);
                $healthy = $dbOk && $runtimeWritable;
                $this->json([
                    'status' => $healthy ? 'ok' : 'degraded',
                    'db' => $dbOk,
                    'runtime_writable' => $runtimeWritable,
                ], $healthy ? 200 : 503);
                return;
            }

            $actor = $this->session->user($this->app->auth);

            if ($path === '/login') {
                if ($effectiveMethod === 'GET') {
                    if ($actor !== null) {
                        $this->redirect('/');
                        return;
                    }
                    $this->html($this->renderer->render('login', [
                        'title' => 'Giriş Yap',
                        'activeNav' => 'login',
                        'identifier' => '',
                        'error' => null,
                    ]));
                    return;
                }
                if ($effectiveMethod === 'POST') {
                    $this->session->verifyCsrf($_POST['_csrf'] ?? null);
                    $identifier = trim((string) ($_POST['identifier'] ?? ''));
                    $password = (string) ($_POST['password'] ?? '');
                    try {
                        $user = $this->app->auth->login($identifier, $password);
                        $this->session->login($user);
                        $this->redirect('/');
                        return;
                    } catch (Problem $e) {
                        $this->html($this->renderer->render('login', [
                            'title' => 'Giriş Yap',
                            'activeNav' => 'login',
                            'identifier' => $identifier,
                            'error' => $e->getMessage(),
                        ]), $e->status);
                        return;
                    }
                }
                $this->methodNotAllowed();
                return;
            }

            if ($method === 'POST' && $path === '/logout') {
                $this->session->verifyCsrf($_POST['_csrf'] ?? null);
                if ($actor !== null) {
                    $this->app->audit->record((int) $actor['id'], 'logout', 'user', (int) $actor['id'], [], [
                        'role' => (string) $actor['role'],
                        'username' => (string) $actor['username'],
                    ]);
                }
                $this->session->logout();
                $this->redirect('/login');
                return;
            }

            if ($actor === null) {
                if ($isApi) {
                    $this->json(['error' => 'Oturum açmanız gerekmektedir.'], 401);
                    return;
                }
                $this->redirect('/login');
                return;
            }

            if ($effectiveMethod === 'POST') {
                $this->session->verifyCsrf($_POST['_csrf'] ?? null);
            }

            $this->dispatch($effectiveMethod, $path, $actor);
        } catch (Problem $e) {
            if ($isApi) {
                $this->json(['error' => $e->getMessage()], $e->status);
                return;
            }
            if ($method === 'POST' && $e->status !== 403 && $e->status !== 404) {
                $this->session->flashOldInput($path, $_POST);
                $this->session->flash('error', $e->getMessage());
                $this->redirect($this->formErrorLocation($path));
                return;
            }
            $this->html($this->renderer->render('error', [
                'title' => 'İşlem Gerçekleştirilemedi',
                'status' => $e->status,
                'message' => $e->getMessage(),
            ], $actor), $e->status);
        } catch (\Throwable $e) {
            error_log('[STS-V3] Unhandled exception: ' . $e->getMessage());
            if ($isApi) {
                $this->json(['error' => 'Beklenmeyen bir sunucu hatası oluştu.'], 500);
                return;
            }
            $this->html($this->renderer->render('error', [
                'title' => 'Sunucu Hatası',
                'status' => 500,
                'message' => 'Beklenmeyen bir sistem hatası oluştu. Lütfen daha sonra yeniden deneyiniz.',
            ], $actor), 500);
        }
    }

    private function dispatch(string $method, string $path, array $actor): void
    {
        // ─── Home / Dashboard ────────────────────────────────────────────────
        if ($method === 'GET' && $path === '/') {
            if ($actor['role'] === 'admin') {
                $this->redirect('/schools');
                return;
            }
            $this->renderDashboard($actor);
            return;
        }

        // ─── JSON Helper Endpoints (Admin-only) ──────────────────────────────
        if ($method === 'GET' && $path === '/api/guardians/lookup') {
            $this->app->access->requireRole($actor, ['admin']);
            $rawPhone = (string) ($_GET['phone'] ?? '');
            try {
                $guardian = $this->app->school->lookupGuardianByPhone($actor, $rawPhone);
                $this->json([
                    'valid' => true,
                    'found' => $guardian !== null,
                    'guardian' => $guardian,
                ]);
            } catch (Problem $problem) {
                $this->json([
                    'valid' => false,
                    'found' => false,
                    'guardian' => null,
                    'message' => $problem->getMessage(),
                ]);
            }
            return;
        }

        if ($method === 'GET' && $path === '/api/password-generate') {
            $this->app->access->requireRole($actor, ['admin']);
            $this->json(['password' => PasswordGenerator::generate()]);
            return;
        }

        if ($method === 'GET' && $path === '/api/check-unique') {
            $this->app->access->requireRole($actor, ['admin']);
            $type = trim((string) ($_GET['type'] ?? ''));
            $value = (string) ($_GET['value'] ?? '');
            try {
                $this->json($this->app->school->checkUnique($actor, $type, $value, $_GET));
            } catch (Problem $e) {
                if ($e->status === 403) {
                    throw $e;
                }
                $this->json([
                    'valid' => false,
                    'exists' => false,
                    'conflict_kind' => null,
                    'message' => $e->getMessage(),
                ]);
            }
            return;
        }

        // ─── Screen 1: Okullar ───────────────────────────────────────────────
        if ($method === 'GET' && $path === '/schools') {
            $includeArchived = ($_GET['archived'] ?? '0') === '1';
            $globalStats = $this->app->school->globalStats($actor);
            $schools = $this->app->school->listSchools($actor, $includeArchived);
            $this->html($this->renderer->render('schools', [
                'title' => 'Okullar',
                'activeNav' => 'schools',
                'breadcrumbs' => [
                    ['label' => 'Okullar', 'href' => null],
                ],
                'globalStats' => $globalStats,
                'schools' => $schools,
                'includeArchived' => $includeArchived,
            ], $actor));
            return;
        }

        if ($method === 'POST' && $path === '/schools/create') {
            $this->app->school->createSchool($actor, $_POST);
            $this->session->flash('success', 'Okul kaydı başarıyla oluşturuldu.');
            $this->redirect('/schools');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/update$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $this->app->school->updateSchool($actor, $schoolId, $_POST);
            $this->session->flash('success', 'Okul bilgileri güncellendi.');
            $this->redirect('/schools/' . $schoolId . '?tab=settings');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/archive$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $archived = ($_POST['archived'] ?? '1') === '1';
            $this->app->school->archiveSchool($actor, $schoolId, $archived);
            $this->session->flash('success', $archived ? 'Okul arşivlendi.' : 'Okul arşivden çıkarıldı.');
            $this->redirect('/schools');
            return;
        }

        // ─── Screen 2: Seçili Okul ───────────────────────────────────────────
        if ($method === 'GET' && preg_match('#^/schools/(\d+)$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $tab = (string) ($_GET['tab'] ?? 'departments');
            if (!in_array($tab, ['departments', 'terms', 'categories', 'settings'], true)) {
                $tab = 'departments';
            }
            $includeArchived = ($_GET['archived'] ?? '0') === '1';
            $school = $this->app->school->getSchool($actor, $schoolId);
            $departments = $this->app->school->listDepartments($actor, $schoolId, $includeArchived);
            $terms = $this->app->school->listTerms($actor, $schoolId, $includeArchived);
            $categories = $this->app->school->listCategories($actor, $schoolId, $includeArchived);

            $this->html($this->renderer->render('school_detail', [
                'title' => $school['name'],
                'activeNav' => 'schools',
                'breadcrumbs' => [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => $school['name'], 'href' => null],
                ],
                'school' => $school,
                'tab' => $tab,
                'includeArchived' => $includeArchived,
                'departments' => $departments,
                'terms' => $terms,
                'categories' => $categories,
            ], $actor));
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/departments/create$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $this->app->school->createDepartment($actor, $schoolId, $_POST);
            $this->session->flash('success', 'Alan / bölüm başarıyla eklendi.');
            $this->redirect('/schools/' . $schoolId . '?tab=departments');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/departments/(\d+)/update$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $deptId = (int) $m[2];
            $dept = $this->app->school->getDepartment($actor, $deptId);
            if ((int) $dept['school_id'] !== $schoolId) {
                throw new Problem('Alan / bölüm bu okula ait değil.', 404);
            }
            $this->app->school->updateDepartment($actor, $deptId, $_POST);
            $this->session->flash('success', 'Alan / bölüm bilgileri güncellendi.');
            $this->redirect('/schools/' . $schoolId . '?tab=departments');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/categories/create$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $this->app->school->createCategory($actor, $schoolId, $_POST);
            $this->session->flash('success', 'Sınıf kategorisi başarıyla eklendi.');
            $returnDepartment = filter_var($_POST['return_department'] ?? null, FILTER_VALIDATE_INT);
            $this->redirect($returnDepartment > 0
                ? '/departments/' . $returnDepartment . '?tab=classes&new_class=1'
                : '/schools/' . $schoolId . '?tab=categories');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/terms/create$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $this->app->school->createTerm($actor, $schoolId, $_POST);
            $this->session->flash('success', 'Eğitim / staj dönemi başarıyla eklendi.');
            $this->redirect('/schools/' . $schoolId . '?tab=terms');
            return;
        }

        if ($method === 'POST' && preg_match('#^/schools/(\d+)/archive-entity$#', $path, $m) === 1) {
            $schoolId = (int) $m[1];
            $entity = trim((string) ($_POST['entity'] ?? ''));
            $id = Validate::id($_POST['id'] ?? null);
            $archived = ($_POST['archived'] ?? '1') === '1';

            match ($entity) {
                'department' => $this->app->school->archiveDepartment($actor, $id, $archived),
                'category' => $this->app->school->archiveCategory($actor, $id, $archived),
                'term' => $this->app->school->archiveTerm($actor, $id, $archived),
                'class' => $this->app->school->archiveClass($actor, $id, $archived),
                'workplace' => $this->app->school->archiveWorkplace($actor, $id, $archived),
                'internship' => $this->app->school->archiveInternship($actor, $id, $archived),
                default => throw new Problem('Geçersiz arşivlenecek varlık türü.'),
            };

            $this->session->flash('success', $archived ? 'Kayıt arşivlendi.' : 'Kayıt arşivden çıkarıldı.');
            $this->redirect($this->safeRedirect($_POST['redirect'] ?? null, '/schools/' . $schoolId));
            return;
        }

        // ─── Screen 3: Seçili Alan ───────────────────────────────────────────
        if ($method === 'GET' && preg_match('#^/departments/(\d+)$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $tab = (string) ($_GET['tab'] ?? 'classes');
            if (!in_array($tab, ['classes', 'teachers', 'workplaces', 'guardians'], true)) {
                $tab = 'classes';
            }
            $includeArchived = ($_GET['archived'] ?? '0') === '1';
            $department = $this->app->school->getDepartment($actor, $deptId);
            $schoolId = (int) $department['school_id'];

            $classes = $this->app->school->listClasses($actor, $deptId, $includeArchived);
            $categories = $this->app->school->listCategories($actor, $schoolId, false);
            $teachers = $this->app->school->listTeachers($actor, $schoolId, $deptId);
            $workplaces = $this->app->school->listWorkplaces($actor, $schoolId, $deptId, $includeArchived);
            $guardians = $this->app->school->listGuardiansByDepartment($actor, $deptId);

            $mailUserIds = [];
            foreach ($teachers as $t) {
                $mailUserIds[] = (int) $t['user_id'];
            }
            foreach ($workplaces as $wp) {
                foreach ($wp['officials'] ?? [] as $off) {
                    $mailUserIds[] = (int) $off['user_id'];
                }
            }
            $mailStats = $actor['role'] === 'admin' ? $this->app->mailLogs->statsForUsers($mailUserIds) : [];

            $this->html($this->renderer->render('department_detail', [
                'title' => $department['name'],
                'activeNav' => 'schools',
                'breadcrumbs' => [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => $department['school_name'], 'href' => '/schools/' . $schoolId],
                    ['label' => $department['name'], 'href' => null],
                ],
                'department' => $department,
                'tab' => $tab,
                'includeArchived' => $includeArchived,
                'classes' => $classes,
                'categories' => $categories,
                'teachers' => $teachers,
                'workplaces' => $workplaces,
                'guardians' => $guardians,
                'mailStats' => $mailStats,
                'now' => $this->app->clock->now(),
            ], $actor));
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/classes/create$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $this->app->school->createClass($actor, $deptId, $_POST);
            $this->session->flash('success', 'Sınıf başarıyla oluşturuldu.');
            $this->redirect('/departments/' . $deptId . '?tab=classes');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/students/create$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $this->app->school->getDepartment($actor, $deptId);
            $targetClassId = Validate::id($_POST['class_id'] ?? null);
            $targetClass = $this->app->school->getClass($actor, $targetClassId);
            if ((int) $targetClass['department_id'] !== $deptId) {
                throw new Problem('Seçilen sınıf bu alana ait değil.', 422);
            }
            $this->handleStudentCreate($actor, $targetClassId, '/departments/' . $deptId . '?tab=classes');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/teachers/create$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $dept = $this->app->school->getDepartment($actor, $deptId);
            $res = $this->app->school->createTeacher($actor, (int) $dept['school_id'], array_merge($_POST, [
                'department_id' => $deptId,
            ]));
            $mailNote = 'Bu parola yalnızca bir kez gösterilir. Kayıt formundaki e-posta seçeneği ilk parolayı gönderir. Bilgi e-postası parola içermez.';
            $mailRes = null;
            if (($_POST['send_mail'] ?? '0') === '1') {
                $mailRes = $this->app->accountMail->trySendAccountMail(
                    $actor,
                    (int) $res['user_id'],
                    'account_created',
                    $res['password'],
                    true
                );
            }
            $this->session->flashCredentials([
                'title' => 'Yeni Koordinatör Öğretmen Giriş Bilgileri (Tek Seferlik Gösterim)',
                'items' => [[
                    'role_label' => 'Koordinatör Öğretmen',
                    'full_name' => $res['full_name'],
                    'login_label' => 'Kullanıcı Adı',
                    'login_value' => $res['username'],
                    'password' => $res['password'],
                    'note' => $mailNote,
                    'teacher_mail_department_id' => $deptId,
                    'teacher_mail_id' => $res['teacher_id'],
                ]],
            ]);
            if ($mailRes !== null) {
                $this->session->flash(
                    $mailRes['ok'] ? 'success' : 'warning',
                    $mailRes['ok']
                        ? 'Koordinatör öğretmen hesabı oluşturuldu ve bilgilendirme e-postası gönderildi.'
                        : 'Koordinatör öğretmen hesabı oluşturuldu ancak e-posta gönderilemedi: ' . $mailRes['error']
                );
            } else {
                $this->session->flash('success', 'Koordinatör öğretmen hesabı oluşturuldu.');
            }
            $this->redirect('/departments/' . $deptId . '?tab=teachers');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/([1-9][0-9]*)/teachers/([1-9][0-9]*)/enrollment-mail$#', $path, $m) === 1) {
            $deptId = Validate::id($m[1]);
            $teacherId = Validate::id($m[2]);
            try {
                $recipient = $this->app->school->teacherEnrollmentRecipient($actor, $deptId, $teacherId);
                $teacherRow = $this->app->schoolRepository->teacherById($teacherId) ?? throw new Problem('Koordinatör öğretmen bulunamadı.', 404);
                $res = $this->app->accountMail->sendAccountMail(
                    $actor,
                    (int) $teacherRow['user_id'],
                    'teacher_enrollment',
                    null,
                    true
                );
                $this->session->flash(
                    'success',
                    'Öğretmenin kayıtlı adresine (' . $recipient . ') e-posta gönderildi. Toplam gönderim: ' . (int) ($res['stats']['sent_count'] ?? 1) . '.'
                );
            } catch (Problem $e) {
                if (in_array($e->status, [403, 404], true)) {
                    throw $e;
                }
                $this->session->flash('error', $e->getMessage(), $e->retryAt);
            } catch (\RuntimeException | \JsonException | \Random\RandomException) {
                error_log('[STS-V3] Teacher enrollment mail attempt failed.');
                $this->session->flash('error', 'E-posta gönderimi doğrulanamadı. Lütfen daha sonra yeniden deneyin.');
            }
            $this->redirect('/departments/' . $deptId . '?tab=teachers');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/workplaces/create$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $dept = $this->app->school->getDepartment($actor, $deptId);
            $this->app->school->createWorkplace($actor, (int) $dept['school_id'], array_merge($_POST, [
                'department_id' => $deptId,
            ]));
            $this->session->flash('success', 'İşletme kaydı başarıyla oluşturuldu.');
            $this->redirect('/departments/' . $deptId . '?tab=workplaces');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/workplaces/(\d+)/update$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $wpId = (int) $m[2];
            $dept = $this->app->school->getDepartment($actor, $deptId);
            $wp = $this->app->schoolRepository->workplaceById($wpId) ?? throw new Problem('İşletme bulunamadı.', 404);
            if ((int) $wp['school_id'] !== (int) $dept['school_id']) {
                throw new Problem('İşletme bu okula ait değil.', 404);
            }
            $payload = $_POST;
            if (!array_key_exists('department_id', $payload)) {
                $payload['department_id'] = $deptId;
            }
            $this->app->school->updateWorkplace($actor, $wpId, $payload);
            $this->session->flash('success', 'İşletme bilgileri güncellendi.');
            $this->redirect('/departments/' . $deptId . '?tab=workplaces');
            return;
        }

        if ($method === 'POST' && preg_match('#^/departments/(\d+)/officials/create$#', $path, $m) === 1) {
            $deptId = (int) $m[1];
            $workplaceId = Validate::id($_POST['workplace_id'] ?? null);
            $res = $this->app->school->createOfficialAndLink($actor, $workplaceId, $_POST);
            $mailRes = null;
            if (($_POST['send_mail'] ?? '0') === '1') {
                $mailRes = $this->app->accountMail->trySendAccountMail(
                    $actor,
                    (int) $res['user_id'],
                    'account_created',
                    $res['password'],
                    false
                );
            }
            $this->session->flashCredentials([
                'title' => 'Yeni İşletme Yetkilisi Giriş Bilgileri (Tek Seferlik Gösterim)',
                'items' => [[
                    'role_label' => 'İşletme Yetkilisi',
                    'full_name' => $res['full_name'],
                    'login_label' => 'Kullanıcı Adı',
                    'login_value' => $res['username'],
                    'password' => $res['password'],
                    'note' => 'Yetkili seçilen işletmeye otomatik bağlandı.',
                ]],
            ]);
            if ($mailRes !== null) {
                $this->session->flash(
                    $mailRes['ok'] ? 'success' : 'warning',
                    $mailRes['ok']
                        ? 'İşletme yetkilisi oluşturuldu, bağlandı ve bilgilendirme e-postası gönderildi.'
                        : 'İşletme yetkilisi oluşturuldu ancak e-posta gönderilemedi: ' . $mailRes['error']
                );
            } else {
                $this->session->flash('success', 'İşletme yetkilisi oluşturuldu ve işletmeye bağlandı.');
            }
            $this->redirect('/departments/' . $deptId . '?tab=workplaces');
            return;
        }

        // ─── Screen 4: Seçili Sınıf Öğrenci Tablosu ─────────────────────────
        if ($method === 'GET' && preg_match('#^/classes/(\d+)$#', $path, $m) === 1) {
            $classId = (int) $m[1];
            $class = $this->app->school->getClass($actor, $classId);
            $schoolId = (int) $class['school_id'];
            $deptId = (int) $class['department_id'];
            $roster = $this->app->school->classRoster($actor, $classId);
            $departments = $this->app->school->listDepartments($actor, $schoolId, false);
            $schoolClasses = $this->app->school->listClassesBySchool($actor, $schoolId, false);

            $this->html($this->renderer->render('class_roster', [
                'title' => $class['name'] . ' — Öğrenci Listesi',
                'activeNav' => 'schools',
                'breadcrumbs' => [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => $class['school_name'], 'href' => '/schools/' . $schoolId],
                    ['label' => $class['department_name'], 'href' => '/departments/' . $deptId],
                    ['label' => $class['name'], 'href' => null],
                ],
                'class' => $class,
                'roster' => $roster,
                'departments' => $departments,
                'schoolClasses' => $schoolClasses,
            ], $actor));
            return;
        }

        if ($method === 'POST' && preg_match('#^/classes/(\d+)/students/create$#', $path, $m) === 1) {
            $routeClassId = (int) $m[1];
            $targetClassId = !empty($_POST['class_id']) ? Validate::id($_POST['class_id']) : $routeClassId;
            $this->handleStudentCreate($actor, $targetClassId, '/classes/' . $targetClassId);
            return;
        }

        if (preg_match('#^/students/([1-9][0-9]*)/photo$#D', $path, $m) === 1) {
            $studentId = Validate::id($m[1]);
            if ($method === 'GET') {
                $this->app->school->studentDetail($actor, $studentId);
                $jpeg = $this->app->studentPhotos->jpeg($studentId);
                header('Content-Type: image/jpeg');
                header('Cache-Control: private, no-store');
                header('Content-Length: ' . strlen($jpeg));
                if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
                    echo $jpeg;
                }
                return;
            }
            if ($method === 'POST') {
                $this->app->access->requireRole($actor, ['admin']);
                $this->app->school->studentDetail($actor, $studentId);
                $operation = $_POST['operation'] ?? '';
                if ($operation === 'save') {
                    $upload = $_FILES['photo'] ?? [];
                    $this->app->studentPhotos->save((int) $actor['id'], $studentId, is_array($upload) ? $upload : []);
                    $this->session->flash('success', 'Profil fotoğrafı kaydedildi.');
                } elseif ($operation === 'remove') {
                    $this->app->studentPhotos->remove((int) $actor['id'], $studentId);
                    $this->session->flash('success', 'Profil fotoğrafı kaldırıldı.');
                } else {
                    throw new Problem('Fotoğraf işlemini seçin.', 422);
                }
                $this->redirect('/students/' . $studentId);
                return;
            }
            $this->methodNotAllowed();
            return;
        }

        // ─── Screen 5: Öğrenci Detay Kartı & History (Geçmiş) ────────────────
        if ($method === 'GET' && preg_match('#^/students/(\d+)$#', $path, $m) === 1) {
            $studentId = (int) $m[1];
            $detail = $this->app->school->studentDetail($actor, $studentId);
            $student = $detail['student'];
            $month = $_GET['month'] ?? '';
            $localNow = (new \DateTimeImmutable('@' . $this->app->clock->now()))->setTimezone(new \DateTimeZone('Europe/Istanbul'));
            if (!is_string($month) || !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D', $month)) {
                $month = $localNow->format('Y-m');
            }
            $monthStart = new \DateTimeImmutable($month . '-01', $localNow->getTimezone());
            $attendance = $this->app->db->all(
                'SELECT a.date, a.status FROM attendance a JOIN internships i ON i.id = a.internship_id
                 WHERE i.student_id = ? AND a.archived_at IS NULL AND a.date >= ? AND a.date < ?
                 ORDER BY a.date, a.updated_at, a.id',
                [$studentId, $monthStart->format('Y-m-d'), $monthStart->modify('+1 month')->format('Y-m-d')]
            );
            $attendanceDays = array_column($attendance, 'status', 'date');
            if (($_GET['fragment'] ?? '') === 'attendance') {
                if ($actor['role'] === 'admin' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
                    $this->session->rememberNavigationLocation('schools', '/students/' . $studentId . '?month=' . $month);
                }
                $this->html($this->renderer->attendanceCalendar($monthStart, $attendanceDays));
                return;
            }
            $schoolId = (int) $student['school_id'];
            $deptId = (int) $student['department_id'];
            $classId = (int) $student['class_id'];

            $schoolClasses = [];
            $teachers = [];
            $workplaces = [];
            $terms = [];
            $mailStats = [];
            if ($actor['role'] === 'admin') {
                $schoolClasses = $this->app->school->listClassesBySchool($actor, $schoolId, false);
                $teachers = $this->app->school->listTeachers($actor, $schoolId, null);
                $workplaces = $this->app->school->listWorkplaces($actor, $schoolId, null, false);
                $terms = $this->app->school->listTerms($actor, $schoolId, false);
                $mailStats = $this->app->mailLogs->statsForUsers([(int) $student['user_id']]);
            }

            $breadcrumbs = in_array($actor['role'], ['admin', 'teacher'], true)
                ? [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => $student['school_name'], 'href' => '/schools/' . $schoolId],
                    ['label' => $student['department_name'], 'href' => '/departments/' . $deptId],
                    ['label' => $student['class_name'], 'href' => '/classes/' . $classId],
                    ['label' => $student['full_name'], 'href' => null],
                ]
                : [
                    ['label' => 'Ana Sayfa', 'href' => '/'],
                    ['label' => $student['full_name'], 'href' => null],
                ];

            $this->html($this->renderer->render('student_detail', [
                'title' => $student['full_name'] . ' — Öğrenci Detay Kartı',
                'activeNav' => in_array($actor['role'], ['admin', 'teacher'], true) ? 'schools' : 'dashboard',
                'breadcrumbs' => $breadcrumbs,
                'detail' => $detail,
                'hasProfilePhoto' => $this->app->studentPhotos->exists($studentId),
                'monthStart' => $monthStart,
                'attendanceDays' => $attendanceDays,
                'schoolClasses' => $schoolClasses,
                'teachers' => $teachers,
                'workplaces' => $workplaces,
                'terms' => $terms,
                'mailStats' => $mailStats,
                'today' => gmdate('Y-m-d', $this->app->clock->now()),
                'now' => $this->app->clock->now(),
            ], $actor));
            return;
        }

        if ($method === 'POST' && preg_match('#^/students/(\d+)/update$#', $path, $m) === 1) {
            $studentId = (int) $m[1];
            $res = $this->app->school->updateStudent($actor, $studentId, $_POST);
            if (!empty($res['guardian_created'])) {
                $this->session->flashCredentials([
                    'title' => 'Yeni Veli Hesabı Giriş Bilgileri (Tek Seferlik Gösterim)',
                    'items' => [[
                        'role_label' => 'Veli (Yeni Hesap)',
                        'full_name' => $res['guardian_name'],
                        'login_label' => 'Giriş Telefonu',
                        'login_value' => $res['guardian_phone'],
                        'password' => $res['guardian_password'],
                        'note' => 'Öğrenci yeni oluşturulan veli hesabına bağlandı.',
                    ]],
                ]);
            }
            $this->session->flash('success', 'Öğrenci bilgileri güncellendi.');
            $this->redirect('/students/' . $studentId);
            return;
        }

        if ($method === 'POST' && preg_match('#^/students/(\d+)/assign$#', $path, $m) === 1) {
            $studentId = (int) $m[1];
            $this->app->school->assignInternship($actor, array_merge($_POST, ['student_id' => $studentId]));
            $this->session->flash('success', 'Staj yerleştirmesi başarıyla kaydedildi.');
            $this->redirect('/students/' . $studentId);
            return;
        }

        if ($method === 'POST' && preg_match('#^/students/(\d+)/transfer$#', $path, $m) === 1) {
            $studentId = (int) $m[1];
            $this->app->school->transferInternship($actor, $studentId, $_POST);
            $this->session->flash('success', 'İşletme değişikliği (nakil) tamamlandı; önceki staj geçmişe kaydedildi.');
            $this->redirect('/students/' . $studentId);
            return;
        }

        // ─── Admin User Controls & Immutable Audit Log ───────────────────────
        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/reset$#', $path, $m) === 1) {
            $userId = (int) $m[1];
            $rawPass = isset($_POST['password']) && trim((string) $_POST['password']) !== '' ? (string) $_POST['password'] : null;
            $plain = $this->app->admin->resetPassword($actor, $userId, $rawPass);
            $targetUser = $this->app->auth->user($userId);

            $loginLabel = ($targetUser['role'] ?? '') === 'guardian' ? 'Giriş Telefonu' : 'Kullanıcı Adı';
            $loginValue = ($targetUser['role'] ?? '') === 'guardian'
                ? (string) ($targetUser['phone_login'] ?? $targetUser['username'] ?? '')
                : (string) ($targetUser['username'] ?? '');

            $this->session->flashCredentials([
                'title' => 'Parola Sıfırlandı — Yeni Giriş Bilgisi (Tek Seferlik Gösterim)',
                'items' => [[
                    'role_label' => $this->roleLabelTr((string) ($targetUser['role'] ?? '')),
                    'full_name' => $loginValue,
                    'login_label' => $loginLabel,
                    'login_value' => $loginValue,
                    'password' => $plain,
                    'note' => 'Önceki tüm aktif oturumlar geçersiz kılındı.',
                ]],
            ]);
            $this->session->flash('success', 'Kullanıcı parolası başarıyla sıfırlandı.');
            $this->redirect($this->safeRedirect($_POST['redirect'] ?? null, '/schools'));
            return;
        }

        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/state$#', $path, $m) === 1) {
            $userId = (int) $m[1];
            $state = trim((string) ($_POST['state'] ?? ''));
            $this->app->admin->setState($actor, $userId, $state);
            $stateMsg = match ($state) {
                'active' => 'Hesap aktifleştirildi.',
                'inactive' => 'Hesap pasifleştirildi.',
                'archived' => 'Hesap arşivlendi.',
                default => 'Hesap durumu güncellendi.',
            };
            $this->session->flash('success', $stateMsg);
            $this->redirect($this->safeRedirect($_POST['redirect'] ?? null, '/schools'));
            return;
        }

        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/unlock$#', $path, $m) === 1) {
            $userId = (int) $m[1];
            $this->app->admin->unlock($actor, $userId);
            $this->session->flash('success', 'Hesap giriş kilidi kaldırıldı.');
            $this->redirect($this->safeRedirect($_POST['redirect'] ?? null, '/schools'));
            return;
        }

        if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/send-mail$#', $path, $m) === 1) {
            $userId = (int) $m[1];
            $mode = trim((string) ($_POST['mode'] ?? 'info'));
            $redirect = $this->safeRedirect($_POST['redirect'] ?? null, '/schools');
            try {
                if ($mode === 'reset_and_send') {
                    $res = $this->app->accountMail->resetPasswordAndSendMail($actor, $userId, $this->app->admin);
                    $ctx = $res['context'];
                    $this->session->flashCredentials([
                        'title' => 'Parola Sıfırlandı — Yeni Giriş Bilgisi (Tek Seferlik Gösterim)',
                        'items' => [[
                            'role_label' => $ctx['role_label'],
                            'full_name' => $ctx['full_name'],
                            'login_label' => 'Kullanıcı Adı',
                            'login_value' => $ctx['username'],
                            'password' => $res['password'],
                            'note' => 'Önceki tüm aktif oturumlar geçersiz kılındı.',
                        ]],
                    ]);
                    if (!empty($res['mail']['ok'])) {
                        $sentCount = (int) ($res['mail']['stats']['sent_count'] ?? 1);
                        $this->session->flash('success', 'Parola sıfırlandı ve yeni giriş bilgileri e-posta ile gönderildi (Toplam gönderim: ' . $sentCount . ').');
                    } else {
                        $this->session->flash('warning', 'Parola sıfırlandı ancak e-posta gönderilemedi: ' . ($res['mail']['error'] ?? 'Bilinmeyen hata'));
                    }
                } else {
                    $res = $this->app->accountMail->sendAccountMail($actor, $userId, 'resend_info', null, true);
                    $sentCount = (int) ($res['stats']['sent_count'] ?? 1);
                    $this->session->flash('success', 'Hesap bilgileri e-postayla gönderildi (' . $res['recipient_email'] . ' · Toplam gönderim: ' . $sentCount . ').');
                }
            } catch (Problem $e) {
                if (in_array($e->status, [403, 404], true)) {
                    throw $e;
                }
                $this->session->flash('error', $e->getMessage(), $e->retryAt);
            }
            $this->redirect($redirect);
            return;
        }

        if ($method === 'POST' && $path === '/admin/navigation-settings') {
            $this->app->access->requireRole($actor, ['admin']);
            $this->session->saveNavigationPreferences(
                ($_POST['remember_schools'] ?? null) === '1',
                ($_POST['remember_audit'] ?? null) === '1',
            );
            $this->session->flash('success', 'Oturum tercihleri kaydedildi.');
            $returnUrl = $this->safeBackUrl();
            if (preg_match('#^/(?:schools(?:/[0-9]+)?|(?:departments|classes|students|internships)/[0-9]+|admin/(?:audit|automations(?:/logs)?)|reports|notifications)(?:\?[^\r\n]*)?$#D', $returnUrl) !== 1) {
                $returnUrl = '/schools';
            }
            $this->redirect($returnUrl);
            return;
        }

        if ($path === '/admin/automations/logs') {
            $this->app->access->requireRole($actor, ['admin']);
            if ($method === 'GET') {
                $this->html($this->renderer->render('automation_logs', [
                    'title' => 'Otomasyon Günlüğü', 'activeNav' => 'automation',
                    'log' => $this->app->automation->logs($_GET),
                    'ruleOptions' => $this->app->automation->logRules(),
                ], $actor));
                return;
            }
            if ($method === 'POST') {
                try {
                    $this->app->automation->retry(Validate::id($_POST['id'] ?? null), (int) $actor['id']);
                    $this->session->flash('success', 'Gönderim yeniden sıraya alındı.');
                } catch (Problem $error) {
                    $this->session->flash('error', $error->getMessage());
                }
                // Keep the list filters without allowing a redirect outside the log.
                $query = parse_url($this->safeBackUrl(), PHP_URL_QUERY);
                $this->redirect($path . (is_string($query) && !preg_match('/[\r\n]/', $query) ? '?' . $query : ''));
                return;
            }
            $this->methodNotAllowed();
            return;
        }

        if ($path === '/admin/automations') {
            $this->app->access->requireRole($actor, ['admin']);
            if ($method === 'GET') {
                $editing = null;
                if (isset($_GET['edit'])) {
                    $editing = $this->app->automation->rule(Validate::id($_GET['edit']));
                    if ($editing['archived_at'] !== null) throw new Problem('Bu kural arşivlenmiş.', 404);
                }
                $this->html($this->renderer->render('automations', [
                    'title' => 'Otomasyon',
                    'activeNav' => 'automation',
                    'events' => Automation::EVENTS,
                    'rules' => $this->app->automation->rules(),
                    'schoolOptions' => $this->app->schoolRepository->listSchools(),
                    'scopeOptions' => $this->app->automation->scopeOptions(),
                    'recipientPeople' => $this->app->automation->recipientPeople(),
                    'selectedUserIds' => $editing === null ? [] : $this->app->automation->selectedUserIds((int) $editing['id']),
                    'selectedScopeIds' => $editing === null ? [] : $this->app->automation->scopeIds((int) $editing['id']),
                    'selectedSchoolIds' => $editing === null ? [] : $this->app->automation->schoolIds((int) $editing['id']),
                    'deliveries' => $this->app->automation->history(5),
                    'editing' => $editing,
                ], $actor));
                return;
            }
            if ($method === 'POST') {
                $id = ($_POST['id'] ?? '') === '' ? null : Validate::id($_POST['id']);
                $action = $_POST['operation'] ?? '';
                if ($action === 'save') {
                    $input = $_POST;
                    $selection = $input['recipient_user_ids'] ?? '[]';
                    $input['recipient_user_ids'] = is_string($selection) ? json_decode($selection) : null;
                    try {
                        $this->app->automation->save($id, $input, (int) $actor['id']);
                    } catch (Problem $error) {
                        if ($error->status === 404) throw $error;
                        unset($input['addresses']);
                        $selection = $input['recipient_user_ids'];
                        $input['recipient_user_ids'] = is_array($selection) && array_is_list($selection)
                            ? array_values(array_filter($selection, static fn($value): bool => is_int($value) || is_string($value)))
                            : [];
                        $this->session->flashOldInput($path, $input);
                        $this->session->flash('error', $error->getMessage());
                        $this->redirect($path . ($id === null ? '' : '?edit=' . $id) . '#rule-editor');
                        return;
                    }
                    $message = 'Kural taslak olarak kaydedildi. Hazır olduğunda Etkinleştir’e basın.';
                } elseif ($id !== null && in_array($action, ['enable', 'pause', 'archive'], true)) {
                    if ($action === 'archive') {
                        $this->app->automation->archive($id, (int) $actor['id']);
                        $message = 'Kural arşivlendi. Gönderim geçmişi saklandı.';
                    } else {
                        $this->app->automation->setEnabled($id, $action === 'enable', (int) $actor['id']);
                        $message = $action === 'enable' ? 'Kural etkin. Bundan sonraki olaylar izlenecek.' : 'Kural durduruldu.';
                    }
                } else {
                    throw new Problem('Geçersiz otomasyon işlemi.');
                }
                $this->session->flash('success', $message);
                $this->redirect($path . '#rules');
                return;
            }
            $this->methodNotAllowed();
            return;
        }

        if ($method === 'GET' && $path === '/admin/audit') {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $requestedSize = $_GET['per_page'] ?? '50';
            $perPage = in_array($requestedSize, ['20', '50', '100'], true) ? (int) $requestedSize : 50;
            $auditResult = $this->app->admin->auditLogFiltered($actor, $_GET, $page, $perPage);
            $this->html($this->renderer->render('audit', [
                'title' => 'Denetim Günlüğü',
                'activeNav' => 'audit',
                'breadcrumbs' => [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => 'Denetim Günlüğü', 'href' => null],
                ],
                'logs' => $auditResult['items'],
                'audit' => $auditResult,
                'filters' => $_GET,
            ], $actor));
            return;
        }

        // ─── Tracking: Internship Detail & Mutations ─────────────────────────
        if ($method === 'GET' && preg_match('#^/internships/(\d+)$#', $path, $m) === 1) {
            $internshipId = (int) $m[1];
            $internship = $this->app->access->internship($actor, $internshipId);
            $tracking = $this->app->tracking->detail($actor, $internshipId);

            $writable = ($internship['status'] ?? '') === 'active'
                && ($internship['archived_at'] ?? null) === null
                && ($internship['term_archived_at'] ?? null) === null
                && ($internship['workplace_archived_at'] ?? null) === null
                && ($internship['student_archived_at'] ?? null) === null
                && ($internship['teacher_archived_at'] ?? null) === null
                && ($internship['school_archived_at'] ?? null) === null
                && ($internship['department_archived_at'] ?? null) === null
                && ($internship['class_archived_at'] ?? null) === null
                && !empty($internship['student_active'] ?? 1)
                && !empty($internship['teacher_active'] ?? 1);

            $breadcrumbs = in_array($actor['role'], ['admin', 'teacher'], true)
                ? [
                    ['label' => 'Okullar', 'href' => '/schools'],
                    ['label' => $internship['school_name'], 'href' => '/schools/' . $internship['school_id']],
                    ['label' => $internship['student_name'], 'href' => '/students/' . $internship['student_id']],
                    ['label' => 'Staj #' . $internship['id'], 'href' => null],
                ]
                : [
                    ['label' => 'Ana Sayfa', 'href' => '/'],
                    ['label' => $internship['student_name'] . ' — Staj #' . $internship['id'], 'href' => null],
                ];

            $this->html($this->renderer->render('internship_detail', [
                'title' => 'Staj Dosyası #' . $internship['id'] . ' — ' . $internship['student_name'],
                'activeNav' => in_array($actor['role'], ['admin', 'teacher'], true) ? 'schools' : 'dashboard',
                'breadcrumbs' => $breadcrumbs,
                'internship' => $internship,
                'tracking' => $tracking,
                'writable' => $writable,
                'canAttendance' => $writable && $this->app->access->can($actor, 'attendance'),
                'canWeeklyWrite' => $writable && $this->app->access->can($actor, 'weekly_write'),
                'canWeeklyReview' => $writable && $this->app->access->can($actor, 'weekly_review'),
                'canVisit' => $writable && $this->app->access->can($actor, 'visit'),
                'canEvalStudent' => $writable && $this->app->access->can($actor, 'evaluate_student'),
                'canEvalWorkplace' => $writable && $this->app->access->can($actor, 'evaluate_workplace'),
                'canEvalTeacher' => $writable && $this->app->access->can($actor, 'evaluate_teacher'),
                'canRiskReview' => $writable && $this->app->access->can($actor, 'risk_review'),
                'today' => gmdate('Y-m-d', $this->app->clock->now()),
            ], $actor));
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/attendance$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->saveAttendance($actor, $id, $_POST);
            $this->session->flash('success', 'Devam kaydı kaydedildi.');
            $this->redirect('/internships/' . $id . '#attendance');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/attendance/archive$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->archiveAttendance(
                $actor,
                $id,
                Validate::id($_POST['id'] ?? null),
                Validate::id($_POST['version'] ?? null),
                ($_POST['archived'] ?? '1') === '1'
            );
            $this->session->flash('success', 'Devam kaydı arşiv durumu güncellendi.');
            $this->redirect('/internships/' . $id . '#attendance');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/weekly$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->saveWeekly($actor, $id, $_POST);
            $this->session->flash('success', 'Haftalık rapor taslağı kaydedildi.');
            $this->redirect('/internships/' . $id . '#weekly');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/weekly/transition$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->transitionWeekly(
                $actor,
                $id,
                Validate::id($_POST['id'] ?? null),
                Validate::id($_POST['version'] ?? null),
                trim((string) ($_POST['action'] ?? '')),
                (string) ($_POST['feedback'] ?? '')
            );
            $this->session->flash('success', 'Haftalık rapor durumu güncellendi.');
            $this->redirect('/internships/' . $id . '#weekly');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/weekly/archive$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->archiveWeekly(
                $actor,
                $id,
                Validate::id($_POST['id'] ?? null),
                Validate::id($_POST['version'] ?? null),
                ($_POST['archived'] ?? '1') === '1'
            );
            $this->session->flash('success', 'Haftalık rapor arşiv durumu güncellendi.');
            $this->redirect('/internships/' . $id . '#weekly');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/visits$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->saveVisit($actor, $id, $_POST);
            $this->session->flash('success', 'İşletme ziyaret gözlemi kaydedildi.');
            $this->redirect('/internships/' . $id . '#visits');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/evaluations$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->saveEvaluation($actor, $id, $_POST);
            $this->session->flash('success', 'Değerlendirme puanı ve notu kaydedildi.');
            $this->redirect('/internships/' . $id . '#evaluations');
            return;
        }

        if ($method === 'POST' && preg_match('#^/internships/(\d+)/risk$#', $path, $m) === 1) {
            $id = (int) $m[1];
            $this->app->tracking->reviewRisk($actor, $id, (string) ($_POST['note'] ?? ''));
            $this->session->flash('success', 'İnsan inceleme notu kaydedildi.');
            $this->redirect('/internships/' . $id . '#risk');
            return;
        }

        // ─── Reports & CSV Export ────────────────────────────────────────────
        if ($method === 'GET' && $path === '/reports') {
            $filters = $_GET;
            if (($filters['term_id'] ?? '') !== '' && !isset($filters['archived'])) {
                $filters['archived'] = 'all';
            }
            $options = $this->app->reports->filterOptions($actor);
            $rows = $this->app->reports->rows($actor, $filters);

            $this->html($this->renderer->render('reports', [
                'title' => 'Raporlar ve Dışa Aktarım',
                'activeNav' => 'reports',
                'breadcrumbs' => [
                    ['label' => $actor['role'] === 'admin' ? 'Okullar' : 'Ana Sayfa', 'href' => $actor['role'] === 'admin' ? '/schools' : '/'],
                    ['label' => 'Raporlar', 'href' => null],
                ],
                'filters' => $filters,
                'options' => $options,
                'rows' => $rows,
                'showIllustrative' => $this->app->config->showIllustrativeGrade,
            ], $actor));
            return;
        }

        if ($method === 'GET' && $path === '/reports.csv') {
            $filters = $_GET;
            if (($filters['term_id'] ?? '') !== '' && !isset($filters['archived'])) {
                $filters['archived'] = 'all';
            }
            $csv = $this->app->reports->csv($actor, $filters);
            $this->app->audit->record((int) $actor['id'], 'report_exported', 'report', 0, [], [
                'role' => (string) $actor['role'],
                'school_id' => (string) ($filters['school_id'] ?? ''),
                'department_id' => (string) ($filters['department_id'] ?? ''),
                'term_id' => (string) ($filters['term_id'] ?? ''),
            ]);
            http_response_code(200);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="staj-raporu.csv"');
            echo $csv;
            return;
        }

        // ─── Notifications ───────────────────────────────────────────────────
        if ($method === 'GET' && $path === '/notifications') {
            $items = $this->app->notifications->list($actor);
            $this->html($this->renderer->render('notifications', [
                'title' => 'Bildirimler',
                'activeNav' => 'notifications',
                'breadcrumbs' => [
                    ['label' => $actor['role'] === 'admin' ? 'Okullar' : 'Ana Sayfa', 'href' => $actor['role'] === 'admin' ? '/schools' : '/'],
                    ['label' => 'Bildirimler', 'href' => null],
                ],
                'items' => $items,
            ], $actor));
            return;
        }

        if ($method === 'POST' && $path === '/notifications/read') {
            $id = Validate::id($_POST['id'] ?? null);
            $this->app->notifications->markRead($actor, $id);
            $this->session->flash('success', 'Bildirim okundu olarak işaretlendi.');
            $this->redirect('/notifications');
            return;
        }

        throw new Problem('Aradığınız sayfa bulunamadı.', 404);
    }

    private function renderDashboard(array $actor): void
    {
        $internships = $this->app->access->list($actor, ['archived' => '0']);
        $guardianChildren = [];
        $studentProfile = null;
        $teacherProfile = null;

        if ($actor['role'] === 'guardian' && !empty($actor['phone_login'])) {
            $guardianRecord = $this->app->schoolRepository->findGuardianByPhone((string) $actor['phone_login']);
            $guardianChildren = $guardianRecord['children'] ?? [];
        } elseif ($actor['role'] === 'student') {
            $studentProfile = $this->app->schoolRepository->studentByUserId((int) $actor['id']);
        } elseif ($actor['role'] === 'teacher') {
            $teacherProfile = $this->app->schoolRepository->teacherByUserId((int) $actor['id']);
        }

        $this->html($this->renderer->render('dashboard', [
            'title' => 'Gösterge Paneli',
            'activeNav' => 'dashboard',
            'breadcrumbs' => [
                ['label' => 'Ana Sayfa', 'href' => null],
            ],
            'internships' => $internships,
            'guardianChildren' => $guardianChildren,
            'studentProfile' => $studentProfile,
            'teacherProfile' => $teacherProfile,
        ], $actor));
    }

    private function handleStudentCreate(array $actor, int $targetClassId, string $redirectUrl): void
    {
        $res = $this->app->school->createStudentWithGuardian($actor, array_merge($_POST, [
            'class_id' => $targetClassId,
        ]));

        $mailRes = null;
        if (($_POST['send_mail'] ?? '0') === '1') {
            $mailRes = $this->app->accountMail->trySendAccountMail(
                $actor,
                (int) $res['student_user_id'],
                'account_created',
                $res['student_password'],
                true
            );
        }

        $items = [[
            'role_label' => 'Öğrenci',
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'login_label' => 'Kullanıcı Adı',
            'login_value' => $res['student_username'],
            'password' => $res['student_password'],
            'note' => null,
        ]];

        if (!empty($res['guardian_created'])) {
            $items[] = [
                'role_label' => 'Veli (Yeni Hesap)',
                'full_name' => $res['guardian_name'],
                'login_label' => 'Giriş Telefonu',
                'login_value' => $res['guardian_phone'],
                'password' => $res['guardian_password'],
                'note' => 'Veli yalnızca başında 0 olmadan 10 haneli telefon numarası ile giriş yapar.',
            ];
        } else {
            $items[] = [
                'role_label' => 'Veli (Mevcut Hesap Bağlandı)',
                'full_name' => $res['guardian_name'],
                'login_label' => 'Giriş Telefonu',
                'login_value' => $res['guardian_phone'],
                'password' => null,
                'note' => 'Sistemde kayıtlı veli bulundu ve öğrenci mevcut veli hesabına otomatik bağlandı (parola değişmedi).',
            ];
        }

        $this->session->flashCredentials([
            'title' => 'Yeni Kayıt Giriş Bilgileri (Tek Seferlik Gösterim)',
            'items' => $items,
        ]);
        if ($mailRes !== null) {
            $this->session->flash(
                $mailRes['ok'] ? 'success' : 'warning',
                $mailRes['ok']
                    ? 'Öğrenci ve veli kaydı oluşturuldu, öğrenciye bilgilendirme e-postası gönderildi.'
                    : 'Öğrenci ve veli kaydı oluşturuldu ancak öğrenci e-postası gönderilemedi: ' . $mailRes['error']
            );
        } else {
            $this->session->flash('success', 'Öğrenci ve veli kaydı başarıyla oluşturuldu.');
        }
        $this->redirect($redirectUrl);
    }

    private function sendSecurityHeaders(): void
    {
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }

    private function html(string $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $body;
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function redirect(string $location): void
    {
        http_response_code(303);
        header('Location: ' . $location);
    }

    private function methodNotAllowed(): void
    {
        http_response_code(405);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'İzin verilmeyen HTTP yöntemi.';
    }

    private function safeRedirect(mixed $candidate, string $fallback): string
    {
        if (!is_string($candidate)) {
            return $fallback;
        }
        $trimmed = trim($candidate);
        if ($trimmed === '' || !str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//') || str_contains($trimmed, "\r") || str_contains($trimmed, "\n")) {
            return $fallback;
        }
        return $trimmed;
    }

    private function formErrorLocation(string $path): string
    {
        if (preg_match('#^(/students/[1-9][0-9]*)/photo$#D', $path, $match) === 1) {
            return $match[1] . '#student-photo';
        }
        if (preg_match('#^(/classes/[0-9]+)/students/create$#D', $path, $match) === 1
            || preg_match('#^(/students/[0-9]+)/update$#D', $path, $match) === 1) {
            return $match[1];
        }

        if (preg_match('#^(/departments/[0-9]+)/(students|classes|teachers|workplaces|officials)/create$#D', $path, $match) === 1) {
            $tab = match ($match[2]) {
                'teachers' => 'teachers',
                'workplaces', 'officials' => 'workplaces',
                default => 'classes',
            };
            return $match[1] . '?tab=' . $tab;
        }

        return $this->safeBackUrl();
    }

    private function safeBackUrl(): string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($referer !== '') {
            $parsed = parse_url($referer);
            $path = (string) ($parsed['path'] ?? '');
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
            $candidate = $path . $query;
            if ($path !== '' && str_starts_with($path, '/') && !str_starts_with($path, '//')) {
                return $candidate;
            }
        }
        return '/';
    }

    private function roleLabelTr(string $role): string
    {
        return match ($role) {
            'admin' => 'Okul Yöneticisi',
            'teacher' => 'Koordinatör Öğretmen',
            'workplace' => 'İşletme Yetkilisi',
            'student' => 'Öğrenci',
            'guardian' => 'Veli',
            default => $role,
        };
    }
}
