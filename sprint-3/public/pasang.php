<?php
declare(strict_types=1);
require_once __DIR__.'/../server/core.php';
if (!localInstaller()) {
    http_response_code(403);exit('Buka pemasangan dari laptop Laragon melalui localhost, smart-parking.test, atau smart-parkir.test.');
}
session_start();
header('Cache-Control: no-store');
$_SESSION['setup_csrf']??=bin2hex(random_bytes(32));
$message='';
$done=false;
$configFile=__DIR__.'/../server/config.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $db=null;
    $locked=false;
    try {
        if (!hash_equals($_SESSION['setup_csrf'],$_POST['csrf']??'')) throw new RuntimeException('Muat ulang formulir.');
        $username=trim($_POST['username']??'');
        $email=trim($_POST['email']??'');
        if (!preg_match('/^.{1,60}$/usD',$username)) throw new RuntimeException('Isi username admin utama, maksimal 60 karakter.');
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Masukkan alamat email yang valid.');
        $pass=$_POST['password']??'';
        if(strlen($pass)<8 || strlen($pass)>72 || $pass!==($_POST['confirm']??'')) throw new RuntimeException('Periksa password admin dan konfirmasinya (8–72 byte).');
        $config=is_file($configFile)?require $configFile:[
            'dsn'=>'mysql:host=127.0.0.1;port=3306;dbname=smart_parking;charset=utf8mb4',
            'user'=>trim($_POST['dbuser']??'root'),'password'=>$_POST['dbpass']??''
        ];
        $db=new PDO($config['dsn'],$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
        $locked=(int)$db->query("SELECT GET_LOCK('smart_parking_install',5)")->fetchColumn()===1;
        if(!$locked)throw new RuntimeException('Pemasangan lain sedang berjalan.');
        if ($db->query("SHOW TABLES LIKE 'project_owner'")->fetchColumn() && $db->query('SELECT 1 FROM project_owner WHERE singleton=1')->fetchColumn())
            throw new RuntimeException('Admin utama sudah disiapkan. Gunakan Login Admin.');
        foreach(explode(';',file_get_contents(__DIR__.'/../database/schema.sql')) as $sql)
            if(trim($sql)!=='')$db->exec($sql);
        $db->beginTransaction();
        $hash=password_hash($pass,PASSWORD_DEFAULT);
        $stmt=$db->prepare('INSERT INTO admins(username,email,password_hash) VALUES(?,?,?)');
        $stmt->execute([$username,$email,$hash]);
        $id=$db->lastInsertId();
        $db->exec("INSERT INTO admin_access(admin_id,status) SELECT u.id,'pending' FROM admins u LEFT JOIN admin_access a ON a.admin_id=u.id WHERE a.admin_id IS NULL");
        $db->prepare("UPDATE admin_access SET status='active' WHERE admin_id=?")->execute([$id]);
        $db->prepare('INSERT INTO project_owner(singleton,admin_id) VALUES(1,?)')->execute([$id]);
        if(!is_file($configFile)){
            $tmp=tempnam(dirname($configFile),'setup-');
            if(!$tmp || file_put_contents($tmp,"<?php\nreturn ".var_export($config,true).";\n")===false || !rename($tmp,$configFile)){
                if($tmp && is_file($tmp))unlink($tmp);
                throw new RuntimeException('Gagal menyimpan konfigurasi di folder server.');
            }
        }
        $db->commit();$message=$username.' sudah aktif sebagai admin utama. Login dengan '.$email.'.';$done=true;
    }catch(Throwable $e){
        if($db && $db->inTransaction())$db->rollBack();
        if($e instanceof PDOException){
            $message=match((int)($e->errorInfo[1]??0)){
                1049=>'Buat database smart_parking di phpMyAdmin terlebih dahulu.',
                1045=>'Username atau password MySQL belum cocok.',
                1062=>'Nama atau email sudah dipakai akun lain. Periksa tabel admins di phpMyAdmin.',
                default=>'Periksa layanan MySQL, ekstensi PDO MySQL, dan izin membuat tabel.'
            };
            error_log($e->getMessage());
        }else{$message=$e->getMessage();}
    }finally{if($locked)$db->query("SELECT RELEASE_LOCK('smart_parking_install')");}
}
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pemasangan Smart Parking</title><style>body{font:16px system-ui;background:#edf6f2;color:#153a33}main{max-width:430px;margin:6vh auto;background:white;padding:2rem;border-radius:14px}label{display:grid;gap:4px;margin:12px 0}input,button{font:inherit;padding:9px}button{background:#075947;color:white;border:0;border-radius:6px}</style>
<main><h1>Register Perdana</h1>
<p role="status"><?=htmlspecialchars($message)?></p>
<?php if(!$done): ?><form method="post">
<input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['setup_csrf'])?>">
<?php if(!is_file($configFile)): ?><label>Pengguna MySQL <input name="dbuser" value="root" required></label><label>Password MySQL lokal <input type="password" name="dbpass"></label><?php endif; ?>
<label>Username admin utama <input name="username" maxlength="60" required autocomplete="username"></label>
<label>Alamat email admin utama <input type="email" name="email" maxlength="254" required autocomplete="email"></label>
<label>Password login admin utama <input type="password" minlength="8" name="password" required autocomplete="new-password"></label>
<label>Konfirmasi password admin <input type="password" name="confirm" required autocomplete="new-password"></label>
<button>Aktifkan admin utama</button></form><?php endif; ?><p><a href="./index.html#login">Kembali ke Login Admin</a></p></main></html>
