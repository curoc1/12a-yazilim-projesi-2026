<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use STS\Application;
use STS\Domain\PasswordGenerator;
use STS\Infrastructure\{Database, GmailSmtp};

try {
    $command = $argv[1] ?? 'help';
    if ($command === 'help' || $command === '--help' || $command === '-h') {
        echo "Kullanım:\n";
        echo "  bin/console.php migrate\n";
        echo "  bin/console.php bootstrap-admin <kullanici_adi> <eposta> <parola>\n";
        echo "  bin/console.php seed-demo\n";
        echo "  bin/console.php backup <hedef_dosya>\n";
        echo "  bin/console.php restore <kaynak_dosya> [hedef_dosya]\n";
        echo "  bin/console.php check\n";
        echo "  bin/console.php automation-dispatch\n";
        exit(0);
    }

    $app = Application::boot();

    switch ($command) {
        case 'migrate':
            echo "Migrasyonlar uygulandı: " . $app->config->dbPath . "\n";
            break;

        case 'bootstrap-admin':
            if ($argc < 5) {
                throw new InvalidArgumentException('Kullanım: bootstrap-admin <kullanici_adi> <eposta> <parola>');
            }
            $id = $app->admin->bootstrapAdmin((string) $argv[2], (string) $argv[3], (string) $argv[4]);
            echo "Yönetici hesabı oluşturuldu (ID={$id}); parola günlüğe yazılmadı.\n";
            break;

        case 'seed-demo':
            if ($app->userRepository->count() > 0) {
                throw new RuntimeException('Veritabanı boş değil; seed-demo yalnızca temiz bir veritabanında çalıştırılabilir.');
            }

            $adminPassword = PasswordGenerator::generate(12);
            $adminId = $app->admin->bootstrapAdmin('admin', 'admin@sbist-mtal.example.tr', $adminPassword);
            $admin = $app->auth->user($adminId);
            if ($admin === null) {
                throw new RuntimeException('Yönetici hesabı yüklenemedi.');
            }

            // 1. Okul: SBİST MTAL
            $schoolId = $app->school->createSchool($admin, [
                'name' => 'SBİST MTAL',
                'code' => '340120',
                'city' => 'İstanbul',
                'district' => 'Sancaktepe',
                'address' => 'Sancaktepe / İstanbul',
            ]);

            // 2. 3 Dinamik Alan / Bölüm
            $deptBilisim = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim Teknolojileri', 'code' => 'BIL']);
            $deptElektrik = $app->school->createDepartment($admin, $schoolId, ['name' => 'Elektrik-Elektronik', 'code' => 'ELK']);
            $app->school->createDepartment($admin, $schoolId, ['name' => 'Makine ve Tasarım Teknolojisi', 'code' => 'MAK']);

            // 3. Dinamik Sınıf Kategorileri (sıfır sabit kodlama)
            $catAtp = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
            $catAmp = $app->school->createCategory($admin, $schoolId, ['name' => 'AMP']);

            // 4. Sınıflar
            $class12AAtp = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAtp, 'name' => '12/A ATP']);
            $class12BAmp = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAmp, 'name' => '12/B AMP']);
            $app->school->createClass($admin, $deptElektrik, ['category_id' => $catAmp, 'name' => '12/A AMP']);

            // 5. Dönem: 2026–2027
            $termId = $app->school->createTerm($admin, $schoolId, [
                'name' => '2026–2027',
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
                'is_current' => true,
            ]);

            // 6. İşletmeler ve Yetkililer
            $wpSalih = $app->school->createWorkplace($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'name' => 'Salih Bilişim',
                'sector' => 'Yazılım ve Sistem Destek',
                'phone' => '2165550101',
                'address' => 'Ümraniye / İstanbul',
                'quota' => 5,
            ]);
            $offSalih = $app->school->createOfficialAndLink($admin, $wpSalih, [
                'full_name' => 'Salih Karahan',
                'email' => 'salih@salihbilisim.example.tr',
                'phone' => '5321112233',
                'username' => 'yetkili.salih',
            ]);

            $wpKuzey = $app->school->createWorkplace($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'name' => 'Kuzey Yazılım',
                'sector' => 'Web ve Bulut Çözümleri',
                'phone' => '2165550202',
                'address' => 'Ataşehir / İstanbul',
                'quota' => 4,
            ]);
            $offKuzey = $app->school->createOfficialAndLink($admin, $wpKuzey, [
                'full_name' => 'Merve Aydın',
                'email' => 'merve@kuzeyyazilim.example.tr',
                'phone' => '5334445566',
                'username' => 'yetkili.kuzey',
            ]);

            // 7. Koordinatör Öğretmenler
            $teacher1 = $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'full_name' => 'Oğuzhan Yıldız',
                'email' => 'oguzhan.yildiz@sbist-mtal.example.tr',
                'phone' => '5051112233',
                'username' => 'ogrt.oguzhan',
            ]);
            $teacher2 = $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptElektrik,
                'full_name' => 'Selin Arslan',
                'email' => 'selin.arslan@sbist-mtal.example.tr',
                'phone' => '5052223344',
                'username' => 'ogrt.selin',
            ]);

            // 8. Öğrenciler (1 kardeş çifti tek benzersiz telefonlu veliyi paylaşır, 1 nakil geçmişli, 1 boşta)
            $st1 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $class12AAtp,
                'full_name' => 'Efe Yılmaz',
                'student_no' => '101',
                'email' => 'efe.yilmaz@sbist-mtal.example.tr',
                'phone' => '5511011010',
                'guardian_phone' => '05061234567',
                'guardian_full_name' => 'Ahmet Yılmaz',
            ]);

            // Kardeş 2: Aynı veli telefonu (5061234567) — mevcut veli otomatik bağlanır
            $st2 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $class12BAmp,
                'full_name' => 'Elif Yılmaz',
                'student_no' => '102',
                'email' => 'elif.yilmaz@sbist-mtal.example.tr',
                'phone' => '5511021020',
                'guardian_phone' => '506 123 45 67',
            ]);

            $st3 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $class12AAtp,
                'full_name' => 'Kerem Demir',
                'student_no' => '103',
                'email' => 'kerem.demir@sbist-mtal.example.tr',
                'phone' => '5511031030',
                'guardian_phone' => '5329876543',
                'guardian_full_name' => 'Fatma Demir',
            ]);

            // 4. Öğrenci: Kasıtlı olarak staja yerleştirilmemiş (Boşta = 1)
            $st4 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $class12BAmp,
                'full_name' => 'Zeynep Kaya',
                'student_no' => '104',
                'email' => 'zeynep.kaya@sbist-mtal.example.tr',
                'phone' => '5511041040',
                'guardian_phone' => '5445556677',
                'guardian_full_name' => 'Hasan Kaya',
            ]);

            // 9. Staj Yerleştirmeleri ve Dönem İçi İşletme Nakli (History)
            $app->school->assignInternship($admin, [
                'student_id' => $st1['student_id'],
                'teacher_id' => $teacher1['teacher_id'],
                'workplace_id' => $wpSalih,
                'term_id' => $termId,
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);
            // Efe Yılmaz: Salih Bilişim -> Kuzey Yazılım dönem içi nakil
            $efeActiveInternshipId = $app->school->transferInternship($admin, $st1['student_id'], [
                'workplace_id' => $wpKuzey,
                'teacher_id' => $teacher1['teacher_id'],
                'ended_at' => '2026-10-16',
                'end_reason' => 'Öğrenci yazılım geliştirme biriminde devam etmek üzere nakledildi.',
                'start_date' => '2026-10-19',
                'end_date' => '2027-06-18',
            ]);

            $elifInternshipId = $app->school->assignInternship($admin, [
                'student_id' => $st2['student_id'],
                'teacher_id' => $teacher1['teacher_id'],
                'workplace_id' => $wpSalih,
                'term_id' => $termId,
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);

            $app->school->assignInternship($admin, [
                'student_id' => $st3['student_id'],
                'teacher_id' => $teacher1['teacher_id'],
                'workplace_id' => $wpSalih,
                'term_id' => $termId,
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);

            // 10. Örnek Takip Verileri (Devam, Haftalık Rapor, Ziyaret, 3'lü Değerlendirme)
            $kuzeyActor = $app->auth->user($offKuzey['user_id']);
            $salihActor = $app->auth->user($offSalih['user_id']);
            $teacherActor = $app->auth->user($teacher1['user_id']);
            $efeActor = $app->auth->user($st1['student_user_id']);

            if ($kuzeyActor && $salihActor && $teacherActor && $efeActor) {
                $app->tracking->saveAttendance($kuzeyActor, $efeActiveInternshipId, [
                    'date' => '2026-10-26',
                    'status' => 'present',
                    'note' => 'API geliştirme görevleri tamamlandı.',
                ]);
                $app->tracking->saveAttendance($kuzeyActor, $efeActiveInternshipId, [
                    'date' => '2026-10-27',
                    'status' => 'absent',
                    'note' => 'Mazeretsiz devamsızlık kaydı (örnek).',
                ]);
                $app->tracking->saveAttendance($salihActor, $elifInternshipId, [
                    'date' => '2026-10-26',
                    'status' => 'present',
                    'note' => 'Ağ kablolama ve destek çalışmaları.',
                ]);

                $reportId = $app->tracking->saveWeekly($efeActor, $efeActiveInternshipId, [
                    'week_start' => '2026-10-26',
                    'body' => 'PHP 8.4 ile SQLite veritabanı migrasyonları ve birim testleri üzerinde çalışıldı.',
                ]);
                $app->tracking->transitionWeekly($efeActor, $efeActiveInternshipId, $reportId, 1, 'submit');
                $app->tracking->transitionWeekly($teacherActor, $efeActiveInternshipId, $reportId, 2, 'approve', 'Çalışma kapsamı ve açıklamalar yeterli.');

                $app->tracking->saveVisit($teacherActor, $efeActiveInternshipId, [
                    'date' => '2026-11-02',
                    'note' => 'İşletme çalışma ortamı ve rehberlik süreci yerinde incelendi.',
                ]);

                $app->tracking->saveEvaluation($efeActor, $efeActiveInternshipId, [
                    'kind' => 'student',
                    'score' => 90,
                    'note' => 'Ekip desteği ve teknik kazanımlar olumlu.',
                ]);
                $app->tracking->saveEvaluation($kuzeyActor, $efeActiveInternshipId, [
                    'kind' => 'workplace',
                    'score' => 88,
                    'note' => 'Görev bilinci yüksek ve düzenli çalışma gösteriyor.',
                ]);
                $app->tracking->saveEvaluation($teacherActor, $efeActiveInternshipId, [
                    'kind' => 'teacher',
                    'score' => 92,
                    'note' => 'Haftalık raporlar ve ziyaret gözlemleri başarılı.',
                ]);
            }

            // Demo giriş bilgilerini yalnızca 0600 izinli özel dosyaya kaydet (stdout'a yazma!)
            $credentials = [
                'admin' => ['username' => 'admin', 'password' => $adminPassword],
                'teacher_bilisim' => ['username' => $teacher1['username'], 'password' => $teacher1['password']],
                'teacher_elektrik' => ['username' => $teacher2['username'], 'password' => $teacher2['password']],
                'official_salih' => ['username' => $offSalih['username'], 'password' => $offSalih['password']],
                'official_kuzey' => ['username' => $offKuzey['username'], 'password' => $offKuzey['password']],
                'student_efe' => ['username' => $st1['student_username'], 'password' => $st1['student_password']],
                'student_elif' => ['username' => $st2['student_username'], 'password' => $st2['student_password']],
                'student_kerem' => ['username' => $st3['student_username'], 'password' => $st3['student_password']],
                'student_zeynep' => ['username' => $st4['student_username'], 'password' => $st4['student_password']],
                'guardian_yilmaz_siblings' => ['phone_login' => $st1['guardian_phone'], 'password' => $st1['guardian_password']],
                'guardian_demir' => ['phone_login' => $st3['guardian_phone'], 'password' => $st3['guardian_password']],
                'guardian_kaya' => ['phone_login' => $st4['guardian_phone'], 'password' => $st4['guardian_password']],
            ];

            $credPath = $app->config->runtime . '/demo-credentials.json';
            $fh = fopen($credPath, 'wb');
            if ($fh === false) {
                throw new RuntimeException('Demo kimlik dosyası oluşturulamadı.');
            }
            fwrite($fh, json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
            fclose($fh);
            chmod($credPath, 0600);

            $stats = $app->schoolRepository->globalStats();
            echo sprintf(
                "Sentetik demo verileri oluşturuldu (SBİST MTAL). KPI: Okul %d | Alan %d | Toplam %d | Stajda %d | Boşta %d | İşletme %d. Giriş bilgileri gizli dosyaya kaydedildi (%s).\n",
                $stats['schools'],
                $stats['departments'],
                $stats['total_students'],
                $stats['placed_students'],
                $stats['unplaced_students'],
                $stats['active_workplaces'],
                $credPath
            );
            break;

        case 'backup':
            if ($argc < 3) {
                throw new InvalidArgumentException('Kullanım: backup <hedef_dosya>');
            }
            $app->db->backup((string) $argv[2]);
            echo "Yedek oluşturuldu ve doğrulandı: " . $argv[2] . "\n";
            break;

        case 'restore':
            if ($argc < 3) {
                throw new InvalidArgumentException('Kullanım: restore <kaynak_dosya> [hedef_dosya]');
            }
            $dest = $argv[3] ?? ($app->config->runtime . '/restored-' . $app->clock->now() . '.sqlite');
            Database::restore((string) $argv[2], (string) $dest);
            echo "Yedek izole hedefe geri yüklendi ve doğrulandı: " . $dest . "\n";
            break;

        case 'automation-dispatch':
            if ($app->db->one("SELECT id FROM automation_mail_queue WHERE state IN ('queued','sending') LIMIT 1") !== null) {
                $smtp = GmailSmtp::fromPasswordFile((string) getenv('STS_SMTP_APP_PASSWORD_FILE', true), $app->config->root . '/public');
                $totals = $app->automation->dispatch($smtp->sendFormattedMessage(...));
                echo 'Otomasyon gönderim sonucu: ' . json_encode($totals, JSON_THROW_ON_ERROR) . "\n";
            }
            break;

        case 'check':
            Database::verifySqlite($app->config->dbPath);
            echo "SQLite bütünlük ve yabancı anahtar kontrolü: TAMAM.\n";
            break;

        default:
            throw new InvalidArgumentException('Bilinmeyen komut: ' . $command);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Hata [' . get_class($e) . ']: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
