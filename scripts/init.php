<?php
require __DIR__.'/../vendor/autoload.php';
$file=__DIR__.'/../storage/lost-found.sqlite';
if(file_exists($file)){exit("Base existante : aucune modification.\n");}
$db=App\Models\Database::connect();
try {$db->beginTransaction(); foreach(['schema','seed'] as $name) $db->exec(file_get_contents(__DIR__.'/../database/'.$name.'.sql')); $db->commit(); echo "Base initialisée.\n";} catch(Throwable $e){if($db->inTransaction())$db->rollBack(); unset($db); unlink($file); throw $e;}
