> [⬅️ 1. Panduan Proyek](./panduan-proyek.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [3. Rancangan UI/UX ➡️](./rancangan-ui-ux.md)

# ⚙️ Rancangan Sistem — Smart Parking Digital Twin Kampus

## 1. Alur Arsitektur Simulasi (4 Lapisan Logis)

```mermaid
flowchart TD
  UI["Browser · index.html dan app.js"]
  API["Antarmuka HTTP · api.php dan pasang.php"]
  CORE["Logika parkir · core.php"]
  DB[("Data · MySQL 8")]
  W["Worker Windows opsional · PHP CLI"]
  UI -->|HTTP dan sesi| API
  API -->|perintah atau tick| CORE
  W -->|tick berkala| CORE
  CORE -->|PDO dan transaksi| DB
  API -->|akun, pemasangan dan laporan| DB
```

> [!TIP]
> `GET api.php?action=state` dan worker latar sama-sama memanggil `tick()`. Transaksi mengunci baris pengendali simulasi dengan `FOR UPDATE` sebelum memeriksa jadwal, sehingga permintaan dari beberapa browser diproses secara berurutan.

## 2. Alur Proses Utama

### A. Kendaraan masuk, keluar dan perbaikan

1. Admin memulai simulasi dan memilih kecepatan. Setelah suatu kelompok kejadian diproses, rentang ke kelompok berikutnya adalah 3–7 detik (Lambat), 2–4 detik (Normal), atau 1–2 detik (Cepat).
2. Pada saat jatuh tempo, `tick()` mencoba 1–3 kejadian. Untuk Masuk, mesin memilih petak kosong dan menghasilkan pelat simulasi. Untuk Keluar, mesin memilih petak terisi.
3. Saat simulasi dijeda, admin bisa memilih **Isi slot** atau **Keluarkan kendaraan**. Saat petak kosong dan seluruh area bebas dari perbaikan lain, admin juga dapat memilih **Mulai perbaikan**. Perbaikan otomatis dijadwalkan pada rentang 20–30 menit selama simulasi aktif.
4. Perbaikan berlangsung 5–7 menit. Pada pemanggilan `tick()` setelah tenggat, petak kembali kosong dan kejadian **Selesai** tercatat, termasuk saat simulasi dijeda. **Reset** menghentikan simulasi dan mencatat **Reset** untuk setiap slot yang sebelumnya terisi atau dalam perbaikan.

### B. Pemantauan denah dan laporan

1. Browser mengambil `state` sekitar dua detik sekali. Respons publik memuat kode slot, status dan tenggat perbaikan. Pelat dan waktu masuk dikirim ke sesi admin.
2. Data Kendaraan menampilkan kendaraan yang sedang parkir dan memfilter riwayat dari maksimal 200 kejadian terbaru. Angka okupansi dihitung dari slot terisi dibagi 20.
3. Laporan memakai rentang dari 00.00 WIB tanggal pilihan hingga sebelum 00.00 WIB hari berikutnya. Tabel menampilkan hingga 50 kendaraan masuk per halaman. Ekspor CSV mencakup seluruh kendaraan masuk atau seluruh kejadian pada tanggal pilihan.

### C. Register Perdana dan persetujuan anggota

1. Dialog Login Admin memeriksa `registration_mode`. Instalasi tanpa pemilik menawarkan Register Perdana bila permintaan berasal dari loopback dan nama host lokal yang diizinkan, termasuk `smart-parking.test` dan `smart-parkir.test`.
2. `pasang.php` menerima data akun dari formulir, menerapkan skema dan mengaktifkan satu pemilik. Instalasi dengan pemilik yang sudah terdaftar menawarkan Register biasa.
3. Pemohon anggota mendapat status `pending`. Hanya pemilik dapat menekan **Setujui** atau **Tolak**. Persetujuan mengaktifkan akses. Penolakan menghapus baris akses dan akun dalam satu transaksi. Sesi pemohon yang masih terhubung membaca hasil penolakan ketika data aksesnya sudah dihapus.

## 3. Skema Database (7 Tabel)

| Tabel | Kolom Utama | Fungsi |
| --- | --- | --- |
| `admins` | `id` (PK), `username` dan `email` unik, `password_hash` | Identitas dan hash password akun. |
| `admin_access` | `admin_id` (PK dan FK), `status` | Status permohonan dan hak akses. Skema juga mengenal status lama `rejected`. |
| `project_owner` | `singleton` (PK), `admin_id` (FK unik) | Baris dengan singleton 1 menunjuk admin utama instalasi. |
| `simulation` | `id` (PK), `running`, `speed`, `next_event`, `next_repair` | Menentukan apakah mesin berjalan dan kapan kejadian berikutnya diproses. |
| `slots` | `id` (PK), `status`, `plate`, `since`, `repair_until` | Keadaan terkini per petak. Setiap pelat aktif bersifat unik. |
| `events` | `id` (PK), `slot` (FK), `action`, `plate`, `time` | Riwayat Masuk, Keluar, Perbaikan, Selesai dan Reset. |
| `daily_reports` | `entries, exits, repairs` dengan PK gabungan `report_date, vehicle_code` | Total per tanggal WIB dan jenis kendaraan. Awalan C = mobil, M = motor. |

## 4. Spesifikasi REST API

Semua aksi berikut memakai `public/api.php?action=…`. Permintaan POST dari aplikasi membawa JSON, cookie sesi dan header `X-CSRF-Token`. Pendaftaran perdana memakai formulir POST HTML ke `public/pasang.php` dengan token pemasangan tersendiri.

| Method & Endpoint | Autentikasi | Payload Request | Respons Sukses (200 OK) |
| --- | --- | --- | --- |
| GET · `registration_mode` | Publik | — | `mode` berisi `first`, `regular` atau `unavailable`. |
| GET · `state` | Sesuai sesi | — | `slots`, `running`, `speed` dan `csrf`. Admin memperoleh `events`, `daily`, `hourly`. Pemilik juga menerima `requests`. |
| POST · `register` | Sesi publik + token | `username, email, password, confirm` | `ok`. Permohonan tersimpan dengan status `pending`. |
| POST · `login` / `check_registration` | Sesi + token | `email, password` | Login membuat sesi admin aktif. Pengecekan mengaitkan sesi pemohon untuk membaca status melalui `state`. |
| POST · `approve` / `reject` | Pemilik + token | `id` pemohon | `ok`. Persetujuan mengaktifkan akses. Penolakan menghapus akun pemohon. |
| POST · `start` / `pause` / `reset` | Admin + token | `{}` | `ok` setelah perintah simulasi diterapkan. |
| POST · `speed` | Admin + token | `speed` bernilai `slow`, `normal` atau `fast` | `ok` setelah jadwal berikutnya disesuaikan. |
| POST · `enter` / `exit` / `repair` | Admin + token | Contoh `{"slot":"C-01"}` | `ok` setelah perubahan slot tercatat dalam riwayat. |
| GET · `report` | Admin aktif | Query `date=YYYY-MM-DD&page=1` | `entries`, `pagination`, `daily`, `popular`, `hours`. |
| GET · `csv` | Admin aktif | Query `date`, opsional `scope=entries` | File CSV untuk hari yang dipilih, dengan kolom waktu WIB, kejadian, jenis, slot dan pelat. |
| POST · `logout` | Admin + token | `{}` | `ok` dan token sesi baru. |

Sebagai contoh, `GET api.php?action=report&date=2026-11-26&page=2` meminta halaman kedua laporan 26 November. Server membatasi ke halaman terakhir jika jumlah baris lebih sedikit. Konflik perubahan slot mengembalikan HTTP 409 sehingga antarmuka dapat membaca ulang kondisi terkini.

---

> [⬅️ 1. Panduan Proyek](./panduan-proyek.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [3. Rancangan UI/UX ➡️](./rancangan-ui-ux.md)
