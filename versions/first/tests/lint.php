<?php
declare(strict_types=1);
$root=dirname(__DIR__);$count=0;
$paths=[$root.'/bootstrap.php'];
foreach(['src','templates','public','tests','bin'] as $dir){
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir,FilesystemIterator::SKIP_DOTS)) as $file){
        if($file->getExtension()==='php'){$paths[]=$file->getPathname();}
    }
}
foreach($paths as $path){
    $process=proc_open([PHP_BINARY,'-l',$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
    $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
    if(proc_close($process)!==0){echo $out.$err;exit(1);}++$count;
}
echo "PASS PHP syntax: {$count} files\n";
