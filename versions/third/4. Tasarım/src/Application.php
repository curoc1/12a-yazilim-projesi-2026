<?php
declare(strict_types=1);

namespace STS;

use STS\Automation\Automation;
use STS\Identity\{AccountMailService, AdminService, AuthService, UserRepository};
use STS\Infrastructure\{Audit, Config, Database, MailLogRepository, Notifications};
use STS\Reporting\ReportService;
use STS\School\{AccessPolicy, SchoolRepository, SchoolService, StudentPhotos};
use STS\Shared\{Clock, SystemClock};
use STS\Tracking\{TrackingRepository, TrackingService};

final class Application
{
    public readonly Database $db;
    public readonly Audit $audit;
    public readonly Automation $automation;
    public readonly Notifications $notifications;
    public readonly MailLogRepository $mailLogs;
    public readonly UserRepository $userRepository;
    public readonly SchoolRepository $schoolRepository;
    public readonly AccessPolicy $access;
    public readonly AuthService $auth;
    public readonly AdminService $admin;
    public readonly AccountMailService $accountMail;
    public readonly SchoolService $school;
    public readonly StudentPhotos $studentPhotos;
    public readonly TrackingService $tracking;
    public readonly ReportService $reports;

    private function __construct(
        public readonly Config $config,
        public readonly Clock $clock,
        ?callable $mailSender = null,
    ) {
        umask(0077);
        $this->db = new Database($config->dbPath);
        $this->db->migrate($config->root . '/migrations', $clock);
        $this->automation = new Automation($this->db, $clock);
        $this->audit = new Audit($this->db, $clock, $this->automation);
        $this->studentPhotos = new StudentPhotos($this->db, $this->audit, $config);
        $this->schoolRepository = new SchoolRepository($this->db);
        $this->userRepository = new UserRepository($this->db);
        $this->mailLogs = new MailLogRepository($this->db);
        $this->access = new AccessPolicy($this->schoolRepository);
        $this->notifications = new Notifications($this->db, $this->access, $clock);
        $this->auth = new AuthService($this->userRepository, $this->db, $config, $clock, $this->audit);
        $this->admin = new AdminService($this->userRepository, $this->access, $this->db, $this->audit, $clock);
        $this->accountMail = new AccountMailService(
            $this->db,
            $this->userRepository,
            $this->schoolRepository,
            $this->mailLogs,
            $this->access,
            $this->audit,
            $config,
            $clock,
            $mailSender
        );
        $this->school = new SchoolService(
            $this->schoolRepository,
            $this->userRepository,
            $this->access,
            $this->db,
            $this->audit,
            $this->notifications,
            $clock
        );
        $this->tracking = new TrackingService(
            new TrackingRepository($this->db),
            $this->access,
            $this->db,
            $this->audit,
            $this->notifications,
            $clock
        );
        $this->reports = new ReportService($this->db, $this->access, $config);
    }

    public static function boot(?Config $config = null, ?Clock $clock = null, ?callable $mailSender = null): self
    {
        return new self($config ?? Config::load(dirname(__DIR__)), $clock ?? new SystemClock(), $mailSender);
    }
}
