> [⬅️ 4. Function Point](./function-point.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [🖼️ Galeri Sprint 2 ➡️](../sprint-2/README.md)

# 💻 Kerangka Dasar Implementasi — Smart Parking Digital Twin Kampus

Dokumen ini memperlihatkan lokasi file dan petikan implementasi website final. Kode dan aset website berada di `sprint-3/`. Semua jalur file pada contoh di bawah berawal dari folder tersebut. [Buka panduan menjalankan website](../sprint-3/README.md)

## 1. Struktur Folder Implementasi (Sprint 3)

```text
sprint-3/
  index.php                          mengarahkan ke public/
  public/
    index.html                       denah, dialog akun dan panel admin
    app.js                           render, kontrol dan pemanggilan API
    style.css                        tata letak desktop dan ponsel
    api.php                          aksi HTTP dan sesi
    pasang.php                       pemasangan lokal pemilik pertama
    assets/                          denah kampus, logo dan ikon kendaraan
  server/
    core.php                         koneksi, transaksi dan mesin simulasi
    config.example.php               format konfigurasi koneksi
  database/schema.sql                tabel dan 20 petak awal
  bin/worker.php                     pemrosesan latar opsional
  Aktifkan-Simulasi-Latar.vbs         peluncur worker pada Windows
  tests/accounts.py                  skenario integrasi akun
  tests/parking.php                  skenario transisi parkir
```

Instalasi memerlukan PHP 8.1+, ekstensi PDO MySQL, dan MySQL. Kredensial lokal dibaca dari `server/config.php` atau disiapkan melalui pemasang saat file tersebut belum tersedia. Untuk register pertama, siapkan database kosong, buka Login Admin pada laptop Laragon dan pilih Register Perdana. Pengguna mengetik sendiri identitas admin utamanya.

## 2. Boilerplate Kode Siap Pakai

<details open>
<summary>1. Skema dan data awal · database/schema.sql</summary>

Skema berikut diambil dari paket final. Pasangan kunci pada rekap memungkinkan total masuk, keluar dan perbaikan diperbarui per tanggal dan jenis.

```sql
CREATE TABLE IF NOT EXISTS admins (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(60) NOT NULL UNIQUE,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_access (
 admin_id INT UNSIGNED PRIMARY KEY,
 status ENUM('pending','active','rejected') NOT NULL DEFAULT 'pending',
 FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS project_owner (
 singleton TINYINT PRIMARY KEY,
 admin_id INT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS simulation (
 id TINYINT PRIMARY KEY,
 running TINYINT NOT NULL DEFAULT 0,
 speed ENUM('slow','normal','fast') NOT NULL DEFAULT 'slow',
 next_event DATETIME NULL,
 next_repair DATETIME NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO simulation(id) VALUES (1);
CREATE TABLE IF NOT EXISTS slots (
 id CHAR(4) PRIMARY KEY,
 status ENUM('empty','occupied','maintenance') NOT NULL DEFAULT 'empty',
 plate VARCHAR(20) NULL UNIQUE,
 since DATETIME NULL,
 repair_until DATETIME NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO slots(id) VALUES
('M-01'),('M-02'),('M-03'),('M-04'),('M-05'),('M-06'),('M-07'),('M-08'),('M-09'),('M-10'),
('C-01'),('C-02'),('C-03'),('C-04'),('C-05'),('C-06'),('C-07'),('C-08'),('C-09'),('C-10');
CREATE TABLE IF NOT EXISTS events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slot CHAR(4) NOT NULL,
 action ENUM('Masuk','Keluar','Perbaikan','Selesai','Reset') NOT NULL,
 plate VARCHAR(20) NULL,
 time DATETIME NOT NULL,
 FOREIGN KEY(slot) REFERENCES slots(id),
 INDEX(time,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS daily_reports (
 report_date DATE NOT NULL,
 vehicle_code CHAR(1) NOT NULL,
 entries INT UNSIGNED NOT NULL DEFAULT 0,
 exits INT UNSIGNED NOT NULL DEFAULT 0,
 repairs INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(report_date,vehicle_code)
) ENGINE=InnoDB;
```

</details>

<details>
<summary>2. Konfigurasi dan koneksi · server/core.php</summary>

Fungsi memakai konfigurasi instalasi dan menyetel zona waktu sesi MySQL ke WIB. Worker dapat melepas koneksi yang sudah terputus sebelum mencoba lagi.

```php
function config(): array {
    static $config;
    if (!is_file(__DIR__.'/config.php')) throw new RuntimeException('Konfigurasi lokal belum tersedia.');
    return $config ??= require __DIR__.'/config.php';
}
```

```php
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
```

</details>

<details>
<summary>3. Mesin simulasi, peristiwa dan rekap · server/core.php</summary>

Setiap `tick()` memeriksa tenggat perbaikan dan jadwal kendaraan. Pemanggil menjalankan perubahan slot dan `logEvent()` dalam transaksi yang sama. Kejadian Reset mendapat entri tersendiri. Hanya aksi Keluar yang menambah hitungan kendaraan keluar.

```php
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
```

</details>

<details>
<summary>4. Pemanggilan API dan pembaruan denah · public/app.js</summary>

```javascript
async function api(action,data,params={}) {
  const url='api.php?'+new URLSearchParams({action,...params});
  const opts=data ? {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':state.csrf},body:JSON.stringify(data)} : {};
  const res=await fetch(url,{cache:'no-store',...opts});
  const result=await res.json();
  if(!res.ok) throw Error(result.error||'Permintaan gagal.');
  return result;
}
```

Di akhir `app.js`, aplikasi mengambil keadaan awal dan menjadwalkan pembacaan berikutnya.

```javascript
refresh();
setInterval(()=>refresh(),2000);
```

`api('state')` membaca data sesuai sesi. Perintah seperti `send('enter', {slot:'C-01'})` dipicu dari detail petak saat petak kosong dan simulasi dijeda. Untuk mengunduh CSV, browser membuka aksi `csv` secara langsung karena responsnya berupa file.

</details>

Untuk demo, buka satu jendela sebagai pengunjung dan satu sebagai admin. Saat simulasi dijeda, isi petak kosong lalu periksa warna, satu kejadian Masuk, dan baris tanggal yang sama pada Laporan. Skrip [uji akun](../sprint-3/tests/accounts.py) memakai identitas uji untuk formulir perdana dan memeriksa alur persetujuan serta penolakan pada database uji.

---

> [⬅️ 4. Function Point](./function-point.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [🖼️ Galeri Sprint 2 ➡️](../sprint-2/README.md)
