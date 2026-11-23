<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap.php';
$path=$argv[1];
if (!str_starts_with($path,dirname(__DIR__).'/runtime/tests/')) { exit(2); }
$db=new STS\Infrastructure\Database($path);
try {
    $db->execute("INSERT INTO attendance(internship_id,date,status,note,recorded_by,updated_at) VALUES(?,'2026-10-20','present','race fixture',?,?)",[(int)$argv[2],(int)$argv[3],time()]);
    echo 'inserted';
}catch(PDOException $e){if($e->getCode()!=='23000'){throw $e;}echo 'duplicate';}
