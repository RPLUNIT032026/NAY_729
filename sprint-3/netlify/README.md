# Membuka Smart Parking dari GitHub melalui Netlify

Pengunjung membuka satu alamat Netlify di HP atau laptop. Netlify menampilkan denah dan meneruskan permintaan data serta login ke `api.php` di hosting PHP. MySQL di hosting menyimpan akun, slot dan laporan. Setelah keduanya online, pengunjung bisa membuka website saat laptop Laragon dimatikan.

## 1. Pindahkan database dari Laragon

1. Di Laragon klik **Start All**. Buka phpMyAdmin dan klik database **smart_parking** yang berisi akun dan riwayat parkirmu.
2. Klik tab **Ekspor**, pilih **Cepat** dan format **SQL**, lalu klik tombol **Ekspor** di bagian bawah. Simpan file SQL di laptop.
3. Gunakan hosting dengan **HTTPS, PHP 8.1 atau lebih baru, PDO MySQL, dan MySQL**. Pilih layanan yang menerima permintaan HTTPS dari server Netlify. Buka panel hosting dan buat database kosong beserta pengguna yang bisa mengaksesnya. Catat nama database, host, pengguna dan password yang diberikan hosting.
4. Di phpMyAdmin **milik hosting**, klik database kosong itu, pilih **Impor**, pilih file SQL tadi, lalu klik **Impor**. Tabel `project_owner` yang ikut tersalin berisi penanda akun admin utama. Kamu bisa login dengan akun yang sama setelah pemasangan.

## 2. Pasang API di hosting PHP

Di **File Manager** hosting, cari folder publik domainmu. Contoh berikut memakai nama `public_html`. Gunakan nama yang diberikan panel hosting jika berbeda.

| File dari proyek GitHub | Tempatkan di hosting |
| --- | --- |
| `sprint-3/public/api.php` | Di dalam folder publik, menjadi `public_html/api.php` |
| `sprint-3/server/core.php` | Buat folder `server` **sejajar dengan** `public_html`. Simpan sebagai `server/core.php` |
| `sprint-3/server/config.example.php` | Di folder `server` yang sama, simpan salinannya dengan nama `config.php` |

Jika hosting mendukung pengaturan *document root*, kamu juga bisa menaruh folder `sprint-3` di hosting, menjadikan `sprint-3/public` sebagai folder publik domain, dan membuat `sprint-3/server/config.php` di sana.

Edit `config.php` **di hosting**. Pada `dsn`, isi `host` dan `dbname` dengan nilai dari panel hosting dan pertahankan `charset=utf8mb4`. Isi `user` dan `password` dengan akun MySQL hosting. Bila hosting menentukan port khusus, tambahkan `port=nomor_port` pada DSN. Simpan file ini dan hasil ekspor SQL secara privat. API memakai sesi PHP dengan nama cookie bawaan `PHPSESSID`.

**Cek sebelum lanjut.** Pada domain HTTPS hosting, buka `/api.php?action=state`. Jika berhasil akan terlihat data dengan `slots` berisi `C-01` sampai `C-10` dan `M-01` sampai `M-10`. Catat alamatnya sampai `/api.php`. Alamat inilah yang akan dipakai Netlify. Jika muncul pesan untuk memeriksa MySQL, periksa isian `server/config.php` dan hasil impor di hosting.

## 3. Tambahkan paket ke GitHub

1. Ekstrak ZIP tambahan ini di laptop.
2. Buka repositori **ABIEL050/NAY-CLUB**, lalu masuk ke folder **sprint-3** di GitHub.
3. Klik **Add file → Upload files**. Dari folder `sprint-3` hasil ekstrak, seret folder **netlify** beserta isinya ke halaman unggah. Klik **Commit changes**.
4. Di GitHub pastikan ada `sprint-3/netlify/netlify.toml`. Folder `netlify` berada sejajar dengan folder `public` dan `server` yang sudah ada.

## 4. Hubungkan GitHub ke Netlify

Buka dasbor Netlify dan pilih **Add new project → Import an existing project → GitHub**. Pilih repositori **ABIEL050/NAY-CLUB**. [Buka Netlify](https://app.netlify.com/)

| Pengaturan Netlify | Isi |
| --- | --- |
| Branch | `main` |
| Base directory | `sprint-3/netlify` |
| Build command | `node build.mjs` |
| Publish directory | `dist` |
| Functions directory | `functions` |

Folder dan perintah dihitung dari **Base directory**. Perintah build, publish directory, dan functions directory juga sudah tercantum di `netlify.toml`.

Di bagian **Environment variables**, tambahkan **SMART_PARKING_API_URL**. Nilainya adalah alamat HTTPS `api.php` yang berhasil kamu cek pada langkah 2, lengkap dengan nama domain hostingmu. Jika muncul pilihan cakupan, sertakan **Functions** dan konteks **Production**. Klik **Deploy**. Jika situs sudah dibuat, pengaturan tersedia di **Project configuration → Environment variables**. Setelah mengubah nilainya, jalankan deploy baru agar fungsi menggunakan nilai terbaru.

## 5. Cek hasil dan pasang link

1. Buka alamat `.netlify.app` yang muncul setelah deploy. Pada jendela privat, pastikan tampil **Sistem Online** dan 20 slot di denah.
2. Di jendela biasa, klik **Login Admin** dan masuk dengan akun lama. Saat simulasi dijeda, perubahan satu slot dari akun admin akan terlihat di jendela privat pada pembaruan berikutnya. Kamu juga bisa memilih tanggal pada **Laporan** dan mencobanya dengan tombol CSV.
3. Di halaman depan GitHub **NAY-CLUB**, klik ikon **⚙️ di samping About**. Pada kolom **Website**, ganti alamat Vercel dengan alamat Netlify yang baru diuji. Klik **Save changes**.

Saat simulasi aktif, permintaan pembaruan dari halaman memajukan simulasi. Untuk menghasilkan kejadian sepanjang waktu saat semua tab ditutup, versi proyek ini memakai proses PHP `sprint-3/bin/worker.php` di server yang mendukung proses latar yang terus berjalan.
