<?php
declare(strict_types=1);
use STS\Application;
use STS\Infrastructure\{Backup,Config,Database};

return static function(TestSuite $t,Application $app,array $fx): void {
    $t->test('CSV columns align with headers and their values',function() use($t,$app,$fx): void {
        $stream=fopen('php://temp','w+');fwrite($stream,$app->reports->csv($fx['teacher1']));rewind($stream);
        $headers=fgetcsv($stream,0,',','"','');$values=fgetcsv($stream,0,',','"','');fclose($stream);
        $mapped=array_combine($headers,$values);
        $t->same("'=1+1 Synthetic Workplace",$mapped['İşletme']);
        $t->same('12/A',$mapped['Sınıf']);
    });
    $t->test('online backup and isolated restore preserve all tables and scoped application results',function() use($t,$app,$fx): void {
        $path=$app->config->runtime.'/backup.sqlite';
        (new Backup($app->db,$app->config))->create($path);
        $dir=$app->config->runtime.'/restored';mkdir($dir,0700);
        Backup::restore($path,$dir.'/sts.sqlite',$app->config);
        $restored=Application::boot(new Config($app->config->root,$dir),$app->clock);
        foreach (['users','attendance','weekly_reports','evaluations','audit_logs','notifications','teacher_visits','risk_reviews'] as $table) {
            $t->same($app->db->all("SELECT * FROM {$table} ORDER BY id"),$restored->db->all("SELECT * FROM {$table} ORDER BY id"));
        }
        $t->same($app->reports->rows($fx['teacher1']),$restored->reports->rows($fx['teacher1']));
        $t->same('ok',$restored->db->one('PRAGMA integrity_check')['integrity_check']);
        $t->same([],$restored->db->all('PRAGMA foreign_key_check'));
        foreach ([$dir.'/sts.sqlite',$app->config->database] as $target) {
            try { Backup::restore($path,$target,$app->config); throw new LogicException('Overwrite accepted'); }
            catch (RuntimeException $e) { $t->true(str_contains($e->getMessage(),'exists')); }
        }
        try { (new Backup($app->db,$app->config))->create($app->config->root.'/public/forbidden.sqlite');throw new LogicException('Unsafe backup accepted'); }
        catch (InvalidArgumentException) { $t->true(true); }
    });
    $t->test('competing independent PHP processes enforce attendance uniqueness',function() use($t,$app,$fx): void {
        $jobs=[];
        for($n=0;$n<2;$n++) {
            $command=[PHP_BINARY,__DIR__.'/race_worker.php',$app->config->database,(string)$fx['internship1_id'],(string)$fx['admin']['id']];
            $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            $t->true(is_resource($process));fclose($pipes[0]);$jobs[]=[$process,$pipes];
        }
        $results=[];
        foreach($jobs as [$process,$pipes]) {
            $results[]=trim(stream_get_contents($pipes[1]));$error=stream_get_contents($pipes[2]);
            fclose($pipes[1]);fclose($pipes[2]);$t->same(0,proc_close($process));$t->same('',$error);
        }
        sort($results);$t->same(['duplicate','inserted'],$results);
        $t->same(1,(int)$app->db->one("SELECT COUNT(*) AS n FROM attendance WHERE internship_id=? AND date='2026-10-20'",[$fx['internship1_id']])['n']);
    });
    $t->test('audit history is append only even for direct accidental SQL mutations',function() use($t,$app): void {
        foreach(['UPDATE audit_logs SET action=\'changed\' WHERE id=1','DELETE FROM audit_logs WHERE id=1'] as $sql) {
            $blocked=false;
            try {$app->db->execute($sql);}catch(PDOException){$blocked=true;}
            $t->true($blocked,'Audit history mutation accepted');
        }
    });
    $t->test('failed operational transaction rolls back data audit and notification together',function() use($t,$app,$fx): void {
        $before=[];foreach(['attendance','audit_logs','notifications'] as $table) {$before[$table]=$app->db->one("SELECT COUNT(*) AS n FROM {$table}")['n'];}
        try {
            $app->db->transaction(function() use($app,$fx): void {
                $app->tracking->saveAttendance($fx['workplace_user1'],$fx['internship1_id'],['date'=>'2026-10-21','status'=>'absent']);
                throw new RuntimeException('rollback fixture');
            });
        }catch(RuntimeException $e){$t->same('rollback fixture',$e->getMessage());}
        foreach($before as $table=>$n){$t->same($n,$app->db->one("SELECT COUNT(*) AS n FROM {$table}")['n']);}
    });
    $t->test('audit accepts only documented non-secret fields',function() use($t,$app,$fx): void {
        $app->audit->record((int)$fx['admin']['id'],'redaction_fixture','internship',$fx['internship1_id'],[],['status'=>'present','api_credential'=>'synthetic-sensitive','password'=>'synthetic-password']);
        $row=$app->db->one('SELECT after_json FROM audit_logs ORDER BY id DESC LIMIT 1');
        $t->same(['status'=>'present'],json_decode($row['after_json'],true));
    });
    $t->test('notification failure rolls back business row and audit before returning error',function() use($t,$app,$fx): void {
        $before=[];foreach(['attendance','audit_logs','notifications'] as $table){$before[$table]=$app->db->one("SELECT COUNT(*) AS n FROM {$table}")['n'];}
        $app->db->execute("CREATE TEMP TRIGGER fixture_fail_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT,'synthetic injected fault'); END");
        try {
            $t->problem(fn()=>$app->tracking->saveAttendance($fx['workplace_user1'],$fx['internship1_id'],['date'=>'2026-10-22','status'=>'absent']),409);
        }finally{$app->db->execute('DROP TRIGGER fixture_fail_notification');}
        foreach($before as $table=>$n){$t->same($n,$app->db->one("SELECT COUNT(*) AS n FROM {$table}")['n']);}
    });
    $t->test('detail indicators include score-based risk signals and migration records use injected clock',function() use($t,$app,$fx): void {
        $detail=$app->tracking->detail($fx['teacher1'],$fx['internship1_id']);
        $t->true(isset($detail['indicators']['risk_signal']),'Detail indicators missing ScorePolicy risk_signal');
        $t->true(array_key_exists('requires_human_review',$detail['indicators']),'Detail indicators missing requires_human_review');
        $applied=(int)$app->db->one("SELECT applied_at FROM schema_migrations WHERE name='001_initial.sql'")['applied_at'];
        $t->same($app->clock->now(),$applied);
    });
    $t->test('notifications and report risk signals use localized Turkish labels consistently',function() use($t,$app,$fx): void {
        $app->tracking->saveAttendance($fx['workplace_user1'],$fx['internship1_id'],['date'=>'2026-10-23','status'=>'excused','note'=>'İzinli gün']);
        $latestNotif=$app->db->one('SELECT message FROM notifications WHERE internship_id=? AND kind=? ORDER BY id DESC LIMIT 1',[$fx['internship1_id'],'attendance']);
        $t->true(str_contains($latestNotif['message']??'','İzinli') && !str_contains($latestNotif['message']??'','excused'),'Attendance notification leaked raw English status code');
        $evalRow=$app->db->one("SELECT id,version FROM evaluations WHERE internship_id=? AND kind='workplace'",[$fx['internship1_id']]);
        $app->tracking->saveEvaluation($fx['workplace_user1'],$fx['internship1_id'],['id'=>$evalRow['id'],'version'=>$evalRow['version'],'kind'=>'workplace','score'=>45,'note'=>'Düşük puan testi']);
        $reportRows=$app->reports->rows($fx['teacher1']);
        $t->true(str_contains($reportRows[0]['risk_signal'],'İşletme puanı') && !str_contains($reportRows[0]['risk_signal'],'workplace_score'),'Report risk_signal leaked raw column key');
        $app->tracking->saveEvaluation($fx['workplace_user1'],$fx['internship1_id'],['id'=>$evalRow['id'],'version'=>(int)$evalRow['version']+1,'kind'=>'workplace','score'=>80,'note'=>'Normal puan']);
    });
};
