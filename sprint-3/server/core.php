<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
class InputError extends RuntimeException {}
function reject(string $message, int $code = 422): never {
    throw new InputError($message, $code);
}
function localInstaller(): bool {
    $host=parse_url('http://'.($_SERVER['HTTP_HOST']??''),PHP_URL_HOST);
    return in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'], true)
        && in_array(strtolower((string)$host), ['localhost','127.0.0.1','[::1]','smart-parking.test','smart-parkir.test'], true);
}
function config(): array {
    static $config;
    if (!is_file(__DIR__.'/config.php')) throw new RuntimeException('Konfigurasi lokal belum tersedia.');
    return $config ??= require __DIR__.'/config.php';
}
function db(bool $disconnect = false): ?PDO {
    static $db;
    if ($disconnect) { $db=null; return null; }
    if (!$db) {
        $c = config();
        $db = new PDO($c['dsn'], $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        $db->exec("SET time_zone = '+07:00'");
    }
    return $db;
}
function query(string $sql, array $args = []): PDOStatement {
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s;
}
function tx(callable $fn): mixed {
    db()->beginTransaction();
    try {
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
function sim(bool $lock = false): array {
    return query('SELECT * FROM simulation WHERE id=1'.($lock ? ' FOR UPDATE' : ''))->fetch();
}
function slots(): array {
    return query('SELECT * FROM slots ORDER BY id')->fetchAll();
}
function logEvent(array $s, string $action, ?string $plate): void {
    $time = date('Y-m-d H:i:s');
    query('INSERT INTO events(slot,action,plate,time) VALUES(?,?,?,?)', [$s['id'],$action,$plate,$time]);
    $counts = [(int)($action==='Masuk'),(int)($action==='Keluar'),(int)($action==='Perbaikan')];
    query('INSERT INTO daily_reports(report_date,vehicle_code,entries,exits,repairs) VALUES(?,?,?,?,?)
        ON DUPLICATE KEY UPDATE entries=entries+?,exits=exits+?,repairs=repairs+?',
        [substr($time,0,10),$s['id'][0],...$counts,...$counts]);
}
function changeSlot(array $s, string $action): void {
    $plate = $s['plate'];
    if ($action === 'Masuk') {
        do {
            $plate = sprintf('BL %04d %s%s',random_int(1,9999),chr(random_int(65,90)),chr(random_int(65,90)));
        } while (query('SELECT 1 FROM slots WHERE plate=?',[$plate])->fetchColumn());
        query("UPDATE slots SET status='occupied',plate=?,since=NOW() WHERE id=?",[$plate,$s['id']]);
    } elseif ($action === 'Perbaikan') {
        $end = date('Y-m-d H:i:s',time()+random_int(300,420));
        query("UPDATE slots SET status='maintenance',repair_until=? WHERE id=?",[$end,$s['id']]);
    } else {
        query("UPDATE slots SET status='empty',plate=NULL,since=NULL,repair_until=NULL WHERE id=?",[$s['id']]);
    }
    logEvent($s,$action,$plate);
}
function scheduleRepair(): void {
    query('UPDATE simulation SET next_repair=? WHERE id=1',[date('Y-m-d H:i:s',time()+random_int(1200,1800))]);
}
function tick(): void {
    tx(function () {
        $sim = sim(true);
        foreach (query("SELECT * FROM slots WHERE status='maintenance' AND repair_until<=NOW()")->fetchAll() as $s)
            changeSlot($s,'Selesai');
        if (!$sim['running']) return;
        if (strtotime($sim['next_repair']) <= time()) {
            $free = query("SELECT * FROM slots WHERE status='empty' ORDER BY RAND() LIMIT 1")->fetch();
            if ($free && !query("SELECT 1 FROM slots WHERE status='maintenance' LIMIT 1")->fetchColumn())
                changeSlot($free,'Perbaikan');
            scheduleRepair();
        }
        if (strtotime($sim['next_event']) > time()) return;
        for ($i=0,$n=random_int(1,3);$i<$n;$i++) {
            $all = slots();
            $free = array_values(array_filter($all,fn($s)=>$s['status']==='empty'));
            $used = array_values(array_filter($all,fn($s)=>$s['status']==='occupied'));
            if (!$free && !$used) break;
            $enter = $free && (!$used || random_int(1,100)<=56);
            $pool = $enter ? $free : $used;
            changeSlot($pool[array_rand($pool)],$enter?'Masuk':'Keluar');
        }
        $ranges=['slow'=>[3,7],'normal'=>[2,4],'fast'=>[1,2]];
        $delay=random_int(...$ranges[$sim['speed']]);
        query('UPDATE simulation SET next_event=? WHERE id=1',[date('Y-m-d H:i:s',time()+$delay)]);
    });
}
function command(string $cmd, array $data): void {
    tx(function () use ($cmd,$data) {
        $sim=sim(true);
        switch ($cmd) {
        case 'start':
            if (!$sim['running']) {
                query('UPDATE simulation SET running=1,next_event=NOW() WHERE id=1');
                scheduleRepair();
            }
            break;
        case 'pause':
            query('UPDATE simulation SET running=0 WHERE id=1'); break;
        case 'speed':
            $speed=$data['speed']??'';
            if (!in_array($speed,['slow','normal','fast'],true)) reject('Kecepatan tidak valid.');
            query('UPDATE simulation SET speed=?,next_event=NOW() WHERE id=1',[$speed]); break;
        case 'reset':
            query('UPDATE simulation SET running=0 WHERE id=1');
            foreach (slots() as $s) if ($s['status']!=='empty') changeSlot($s,'Reset');
            break;
        case 'enter': case 'exit': case 'repair':
            $s=query('SELECT * FROM slots WHERE id=?',[$data['slot']??''])->fetch();
            if (!$s) reject('Slot tidak ditemukan.',404);
            if ($cmd!=='repair' && $sim['running']) reject('Jeda simulasi untuk mengubah kendaraan.',409);
            if ($s['status']!==($cmd==='exit'?'occupied':'empty')) reject('Status slot sudah berubah.',409);
            if ($cmd==='repair' && query("SELECT 1 FROM slots WHERE status='maintenance' LIMIT 1")->fetchColumn())
                reject('Satu slot sudah dalam perbaikan.',409);
            changeSlot($s,['enter'=>'Masuk','exit'=>'Keluar','repair'=>'Perbaikan'][$cmd]); break;
        default: reject('Perintah tidak dikenal.');
        }
    });
}
