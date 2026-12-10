<?php
declare(strict_types=1);
require __DIR__.'/../server/core.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function output(array $payload): never {
    echo json_encode($payload,JSON_THROW_ON_ERROR);
    exit;
}
function dayRange(string $day): array {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
    if (!$dt || $dt->format('Y-m-d')!==$day) reject('Tanggal tidak valid.');
    return [$day,$dt->modify('+1 day')->format('Y-m-d')];
}
// Run inside a transaction; removing access first respects the MySQL foreign key.
function deleteApplication(int $id, string $status): bool {
    $changed=query('DELETE FROM admin_access WHERE admin_id=? AND status=?
        AND NOT EXISTS (SELECT 1 FROM project_owner WHERE admin_id=?)',[$id,$status,$id]);
    if (!$changed->rowCount()) return false;
    query('DELETE FROM admins WHERE id=?',[$id]);
    return true;
}
try {
    $action=$_GET['action']??'state';
    if ($action==='registration_mode' && $_SERVER['REQUEST_METHOD']==='GET') {
        $canInstall=localInstaller();
        $hasOwner=false;
        if (is_file(__DIR__.'/../server/config.php') && query("SHOW TABLES LIKE 'project_owner'")->fetchColumn()) {
            $hasOwner=(bool)query('SELECT 1 FROM project_owner WHERE singleton=1')->fetchColumn();
        }
        output(['mode'=>$hasOwner ? 'regular' : ($canInstall ? 'first' : 'unavailable')]);
    }
    $account=isset($_SESSION['admin']) ? query("SELECT a.admin_id,o.admin_id AS owner_id FROM admin_access a
        LEFT JOIN project_owner o ON o.admin_id=a.admin_id AND o.singleton=1
        WHERE a.admin_id=? AND a.status='active'",[$_SESSION['admin']])->fetch() : false;
    $admin=(bool)$account;
    $owner=$admin && $account['owner_id']!==null;
    $write=$_SERVER['REQUEST_METHOD']==='POST';
    if ($write) {
        if (!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??'')) reject('Sesi berubah. Muat ulang halaman.',403);
        $data=json_decode(file_get_contents('php://input'),true) ?: [];
        if (!is_array($data)) reject('Formulir tidak valid.');
        if ($action==='login' || $action==='check_registration') {
            $row=query('SELECT u.*,a.status FROM admins u LEFT JOIN admin_access a ON a.admin_id=u.id WHERE u.email=?',[trim($data['email']??'')])->fetch();
            if (!$row || !password_verify($data['password']??'',$row['password_hash'])) reject('Email atau password salah.',401);
            if ($action==='check_registration' || $row['status']!=='active') {
                $_SESSION['applicant']=(int)$row['id'];
                if ($action==='check_registration') output(['ok'=>true]);
            }
            if ($row['status']!=='active') reject($row['status']==='rejected'?'Pendaftaran ditolak.':'Akun menunggu persetujuan admin utama.',403);
            session_regenerate_id(true);
            unset($_SESSION['applicant']);
            $_SESSION['admin']=$row['id'];
            $_SESSION['csrf']=bin2hex(random_bytes(32));
        } elseif ($action==='register') {
            $email=trim($data['email']??'');
            $name=trim($data['username']??'');
            $pass=$data['password']??'';
            if (!$name || strlen($name)>60 || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) reject('Periksa username dan alamat email.');
            if (strlen($pass)<8 || strlen($pass)>72 || $pass!==($data['confirm']??'')) reject('Password harus 8–72 byte dan konfirmasi harus cocok.');
            $applicant=tx(function () use ($email,$name,$pass) {
                if (!query('SELECT 1 FROM project_owner WHERE singleton=1')->fetchColumn()) reject('Pemasangan admin utama belum selesai.',503);
                try {
                    query('INSERT INTO admins(username,email,password_hash) VALUES(?,?,?)',[$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
                } catch (PDOException $e) {
                    if ($e->getCode()==='23000') reject('Email atau username sudah digunakan.',409);
                    throw $e;
                }
                $id=(int)db()->lastInsertId();
                query("INSERT INTO admin_access(admin_id,status) VALUES(?,'pending')",[$id]);
                return $id;
            });
            $_SESSION['applicant']=$applicant;
        } else {
            if (!$admin) reject('Silakan login sebagai admin.',401);
            if ($action==='logout') {
                $_SESSION=[];
                session_regenerate_id(true);
                $_SESSION['csrf']=bin2hex(random_bytes(32));
            } elseif ($action==='approve' || $action==='reject') {
                if (!$owner) reject('Hanya admin utama yang dapat meninjau pendaftaran.',403);
                $id=(int)($data['id']??0);
                if ($action==='reject') {
                    $changed=tx(fn()=>deleteApplication($id,'pending'));
                } else {
                    $changed=query("UPDATE admin_access SET status='active' WHERE admin_id=? AND status='pending'",[$id])->rowCount();
                }
                if (!$changed) reject('Permintaan sudah diproses.',409);
            } else command($action,$data);
        }
        output(['ok'=>true,'csrf'=>$_SESSION['csrf']]);
    }
    if ($_SERVER['REQUEST_METHOD']!=='GET') reject('Metode tidak didukung.',405);
    $today=date('Y-m-d');
    if ($action==='state') {
        if ($owner && empty($_SESSION['rejected_cleaned'])) {
            tx(function () {
                $rows=query("SELECT admin_id FROM admin_access WHERE status='rejected' ORDER BY admin_id")->fetchAll();
                foreach ($rows as $row) deleteApplication((int)$row['admin_id'],'rejected');
            });
            $_SESSION['rejected_cleaned']=true;
        }
        tick();
        $payload=tx(function () use ($admin,$owner,$today) {
            $s=sim();
            $fields=$admin?'*':'id,status,repair_until';
            $out=['admin'=>$admin,'owner'=>$owner,'running'=>(bool)$s['running'],'speed'=>$s['speed'],'today'=>$today,
                'registrationReady'=>(bool)query('SELECT 1 FROM project_owner WHERE singleton=1')->fetchColumn(),
                'csrf'=>$_SESSION['csrf'],'slots'=>query("SELECT $fields FROM slots ORDER BY id")->fetchAll()];
            if (!$admin && isset($_SESSION['applicant'])) {
                $status=query('SELECT status FROM admin_access WHERE admin_id=?',[$_SESSION['applicant']])->fetchColumn();
                $out['registrationStatus']=$status ?: 'rejected';
            }
            if ($owner) $out['requests']=query("SELECT u.id,u.username,u.email FROM admins u JOIN admin_access a ON a.admin_id=u.id WHERE a.status='pending' ORDER BY u.id")->fetchAll();
            if ($admin) {
                $out['events']=array_reverse(query('SELECT slot,action,plate,time FROM events ORDER BY id DESC LIMIT 200')->fetchAll());
                $out['daily']=query('SELECT * FROM daily_reports WHERE report_date=?',[$today])->fetchAll();
                $out["hourly"]=query("SELECT HOUR(time) AS h,COUNT(*) AS n FROM events WHERE time>=? AND time<? AND action IN ('Masuk','Keluar') GROUP BY HOUR(time)",dayRange($today))->fetchAll();
            }
            return $out;
        });
        output($payload);
    }
    if (!$admin) reject('Silakan login sebagai admin.',401);
    $range=dayRange($_GET['date']??$today);
    $entryFilter = "time>=? AND time<? AND action='Masuk'";
    $entrySelect = "SELECT time,action,slot,plate FROM events WHERE $entryFilter ORDER BY time,id";
    if ($action==='report') {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($page === false) reject('Halaman laporan tidak valid.');
        output(tx(function () use ($range, $entryFilter, $entrySelect, $page) {
            $size = 50;
            $count = (int)query("SELECT COUNT(*) FROM events WHERE $entryFilter", $range)->fetchColumn();
            $pages = max(1, (int)ceil($count / $size));
            $page = min($page, $pages);
            $offset = ($page - 1) * $size;
            return [
                'entries'=>query("$entrySelect LIMIT $size OFFSET $offset", $range)->fetchAll(),
                'pagination'=>compact('page','pages','offset','count'),
                'daily'=>query('SELECT * FROM daily_reports WHERE report_date=?',[$range[0]])->fetchAll(),
                'popular'=>query("SELECT slot,COUNT(*) AS n FROM events WHERE time>=? AND time<? AND action='Masuk' GROUP BY slot ORDER BY n DESC,slot LIMIT 5",$range)->fetchAll(),
                'hours'=>query("SELECT HOUR(time) AS h, SUM(action='Masuk') AS entries,SUM(action='Keluar') AS exits FROM events WHERE time>=? AND time<? GROUP BY HOUR(time)",$range)->fetchAll()
            ];
        }));
    }
    if ($action==='csv') {
        $entriesOnly = ($_GET['scope'] ?? '') === 'entries';
        $rows=query($entriesOnly ? $entrySelect : 'SELECT time,action,slot,plate FROM events WHERE time>=? AND time<? ORDER BY time,id',$range);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="parkir-'.($entriesOnly ? 'masuk-' : '').$range[0].'.csv"');
        $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF");
        fputcsv($f,['Waktu WIB','Kejadian','Jenis','Slot','Pelat'],',','"','');
        foreach ($rows as $r) fputcsv($f,[$r['time'],$r['action'],$r['slot'][0]==='C'?'Mobil':'Motor',$r['slot'],$r['plate']],',','"','');
        exit;
    }
    reject('Halaman tidak ditemukan.',404);
} catch (InputError $e) {
    http_response_code($e->getCode()); echo json_encode(['error'=>$e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage()); http_response_code(500);
    echo json_encode(['error'=>'Layanan belum tersedia. Periksa konfigurasi MySQL dan skema database.']);
}
