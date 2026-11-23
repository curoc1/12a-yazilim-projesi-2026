<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

try {
    $command=$argv[1]??'help';
    $root=dirname(__DIR__);
    if (isset($argv[2])) {
        $relative=$argv[2];
        if (!str_starts_with($relative,'runtime/') || str_contains($relative,'..')) {throw new InvalidArgumentException('Use an application-relative runtime directory');}
        putenv('STS_DATA_DIR='.$root.'/'.$relative);
    }
    if ($command==='help') {echo "Commands: migrate|bootstrap|seed-demo|backup|restore|check [runtime/directory] [backup/source] [restore-target]\n";exit;}
    $app=STS\Application::boot();
    switch($command) {
        case 'migrate': echo "Migrations applied.\n";break;
        case 'bootstrap':
            $input=json_decode(stream_get_contents(STDIN),true,16,JSON_THROW_ON_ERROR);
            $app->admin->bootstrapAdmin((string)$input['username'],(string)$input['email'],(string)$input['password']);
            echo "Administrator created; password was not logged.\n";break;
        case 'seed-demo':
            if (!str_starts_with($app->config->runtime,$root.'/runtime/demo')) {throw new RuntimeException('Synthetic demo requires runtime/demo directory');}
            require $root.'/tests/fixtures.php';
            $fx=sts_fixture($app);$credentials=[];
            foreach($fx['passwords'] as $name=>$password) {$credentials[$name]=['username'=>$fx[$name]['username'],'password'=>$password];}
            $handle=fopen($app->config->runtime.'/access.json','x');
            if (!$handle) {throw new RuntimeException('Demo access file already exists');}
            chmod($app->config->runtime.'/access.json',0600);fwrite($handle,json_encode($credentials,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));fclose($handle);
            $app->tracking->saveAttendance($fx['workplace_user1'],$fx['internship1_id'],['date'=>'2026-10-05','status'=>'absent','note'=>'Sentetik demo kaydı']);
            $report=$app->tracking->saveWeekly($fx['student1'],$fx['internship1_id'],['week_start'=>'2026-10-05','body'=>'Sentetik demo: ağ bağlantıları ve bilgisayar bakımı çalışmaları.']);
            $app->tracking->transitionWeekly($fx['student1'],$fx['internship1_id'],$report,1,'submit');
            echo "Synthetic demo created. Access details saved privately in runtime directory/access.json; no credentials printed.\n";break;
        case 'backup':
            (new STS\Infrastructure\Backup($app->db,$app->config))->create($root.'/'.($argv[3]??''));echo "Consistent backup verified.\n";break;
        case 'restore':
            STS\Infrastructure\Backup::restore($root.'/'.($argv[3]??''),$root.'/'.($argv[4]??''),$app->config);echo "Isolated restore verified.\n";break;
        case 'check':
            if ($app->db->one('PRAGMA integrity_check')['integrity_check']!=='ok' || $app->db->all('PRAGMA foreign_key_check')!==[]) {throw new RuntimeException('Database integrity failed');}
            echo "SQLite integrity and foreign keys: OK.\n";break;
        default: throw new InvalidArgumentException('Unknown command');
    }
}catch(Throwable $e){fwrite(STDERR,'Command failed: '.get_class($e).'. Check arguments and configuration; existing files are never overwritten.'.PHP_EOL);exit(1);}
