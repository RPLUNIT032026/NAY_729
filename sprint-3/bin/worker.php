<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../server/core.php';
// One process per installation. A closed database connection is reopened on the next tick.
$lock = fopen(sys_get_temp_dir().'/smart-parking-'.sha1(__DIR__).'.lock','c');
if (!$lock || !flock($lock, LOCK_EX|LOCK_NB)) exit;
while (true) {
    try { tick(); }
    catch (Throwable $e) { error_log($e->getMessage()); db(true); sleep(5); }
    sleep(1);
}
