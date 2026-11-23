<?php
declare(strict_types=1);
namespace STS;
use STS\Infrastructure\{Config,Database,Audit,Notifications};
use STS\Identity\{UserRepository,AuthService,AdminService};
use STS\School\{SchoolRepository,AccessPolicy,SchoolService};
use STS\Tracking\{TrackingRepository,TrackingService};
use STS\Reporting\ReportService;
use STS\Shared\{Clock,SystemClock};

final class Application
{
    public readonly Database $db;
    public readonly Audit $audit;
    public readonly Notifications $notifications;
    public readonly AccessPolicy $access;
    public readonly AuthService $auth;
    public readonly AdminService $admin;
    public readonly SchoolService $school;
    public readonly TrackingService $tracking;
    public readonly ReportService $reports;
    private function __construct(public readonly Config $config,public readonly Clock $clock)
    {
        umask(0077);
        $this->db=new Database($config->database);
        $this->db->migrate($config->root.'/migrations',$clock->now());
        $this->audit=new Audit($this->db,$clock);
        $school=new SchoolRepository($this->db);
        $this->access=new AccessPolicy($school);
        $this->notifications=new Notifications($this->db,$this->access,$clock);
        $users=new UserRepository($this->db);
        $this->auth=new AuthService($users,$this->db,$config,$clock,$this->audit);
        $this->admin=new AdminService($users,$this->access,$this->db,$this->audit,$clock);
        $this->school=new SchoolService($school,$this->access,$this->db,$this->audit,$this->notifications,$clock);
        $this->tracking=new TrackingService(new TrackingRepository($this->db),$this->access,$this->db,$this->audit,$this->notifications,$clock);
        $this->reports=new ReportService($this->db,$this->access,$config);
    }
    public static function boot(?Config $config=null,?Clock $clock=null): self
    {
        return new self($config??Config::load(dirname(__DIR__)),$clock??new SystemClock());
    }
}
