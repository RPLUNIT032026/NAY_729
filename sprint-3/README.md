[Kembali ke ringkasan proyek](../README.md) · [Galeri Sprint 2](../sprint-2/README.md)

# Sprint 3 — Website Smart Parking Digital Twin Kampus

![Simulasi petak parkir Universitas Samudra](./public/assets/smart-parking.gif)

Website PHP/MySQL ini menampilkan 10 petak motor dan 10 petak mobil. Pengunjung langsung melihat denah. Admin mengelola simulasi, kendaraan dan laporan harian.

## Menjalankan di Laragon

1. Buat atau gunakan folder `C:\laragon\www\smart-parking`. Letakkan empat folder hasil ekstrak dan `README.md` di dalamnya. Cek apakah file `C:\laragon\www\smart-parking\sprint-3\public\index.html` sudah ada. Jika Laragon ada di drive lain, gunakan lokasi `www` pada drive tersebut.
2. Buka Laragon dan klik **Start All** untuk menjalankan Apache dan MySQL. Website memerlukan PHP 8.1 atau lebih baru dengan ekstensi PDO MySQL.
3. Pilih langkah sesuai instalasi di laptopmu.

| Kondisi | Langkah |
| --- | --- |
| Sudah pernah memakai Smart Parking | Salin file `server\config.php` dari salinan proyek lama ke `sprint-3\server\config.php`. Gunakan database MySQL yang sama agar akun, slot dan riwayat lama terbaca. |
| Pertama kali memakai Smart Parking | Di phpMyAdmin, buat database `smart_parking`. Dari laptop yang menjalankan Laragon, buka website dan pilih **Login Admin → Register Perdana**. Isi pengguna dan password MySQL lokal, lalu ketik username, email, password dan konfirmasi untuk akun utama. Jika akun MySQL lokal memakai password kosong, biarkan kolom **Password MySQL lokal** kosong. Klik **Aktifkan admin utama**, lalu **Kembali ke Login Admin**. |

Gunakan alamat ini di Chrome pada laptop Laragon. [Buka Smart Parking](http://localhost/smart-parking/sprint-3/public/index.html)

Konfigurasi koneksi disimpan di `sprint-3/server/config.php` pada laptop pengelola. Pemasang membuat file itu untuk instalasi baru. Format konfigurasinya tersedia di [config.example.php](./server/config.example.php).

## Pemakaian sehari-hari

- **Melihat denah.** Pengunjung dapat langsung membuka halaman publik. Hijau berarti kosong, merah terisi dan oranye dalam perbaikan. Denah mengambil data terbaru sekitar dua detik sekali.
- **Menjalankan simulasi.** Klik **Login Admin**, masuk, lalu klik **Mulai Simulasi**. Admin dapat menjeda simulasi untuk mengisi atau mengosongkan petak secara manual.
- **Menjalankan simulasi saat semua tab ditutup.** Klik dua kali `Aktifkan-Simulasi-Latar.vbs` di folder `sprint-3` pada laptop Laragon. Peluncur membuat atau memperbarui pintasan **Smart Parking Worker** di Startup Windows. Jika worker versi lama masih berjalan, hentikan worker lama sebelum mengaktifkan yang baru. Apache dan MySQL perlu tetap berjalan. Untuk menghentikan mulai otomatis, hapus pintasan tersebut melalui **Win + R** dan `shell:startup`.
- **Membuka denah dari HP.** Pada Wi-Fi yang sama, ganti `localhost` pada alamat website dengan alamat IPv4 laptop Laragon. Akses ini memerlukan koneksi ke Apache dari jaringan lokal.

## Akun dan persetujuan

**Register Perdana** tersedia pada instalasi lokal yang belum mempunyai admin utama. Pengelola menentukan identitas akun lewat formulir. Setelah akun utama aktif, pilihan di **Login Admin** menjadi **Register**.

Pendaftar berikutnya mengisi username, email, password dan konfirmasi. Admin utama membuka **Permintaan Admin** untuk menyetujui atau menolak. Persetujuan memberi akses login admin. Penolakan menghapus akun pemohon dan browser yang masih memakai sesi pemohon menampilkan hasilnya.

## Denah dan laporan

Admin dapat menjadikan satu petak kosong sebagai petak perbaikan selama 5–7 menit. Saat simulasi aktif, pemeriksaan perbaikan otomatis dijadwalkan setiap 20–30 menit. **Reset** menghentikan simulasi dan mengosongkan petak sambil mempertahankan riwayat.

Di **Laporan**, pilih tanggal WIB untuk melihat seluruh kendaraan masuk, 50 baris per halaman. Grafik merangkum kendaraan masuk dan keluar per jam. Tombol CSV mengunduh seluruh kejadian atau khusus kendaraan masuk untuk tanggal yang dipilih.

## Uji demo

1. Buka beranda publik di jendela privat dan masuk sebagai admin di jendela biasa.
2. Jeda simulasi, pilih satu petak kosong seperti **C-01**, lalu klik **Isi slot**. Pada pembaruan berikutnya, jendela publik menampilkan petak itu sebagai terisi.
3. Buka **Laporan** pada tanggal hari ini dan cocokkan kode petak dengan kejadian **Masuk**. Di beranda admin, pilih petak yang sama lalu **Keluarkan kendaraan** untuk melihatnya kembali kosong.
4. Untuk menguji persetujuan, daftarkan akun anggota dari jendela privat dan buka **Permintaan Admin** di jendela pemilik. Periksa pemberitahuan pada sesi pemohon setelah keputusan dibuat.

Skrip pengujian tersedia di [tests](./tests/). Untuk uji integrasi gunakan database uji terpisah `smart_parking_test`. Skrip uji akun mengirim keempat kolom Register Perdana dan memeriksa bahwa akun yang dihapus setelah penolakan menerima respons 401 saat mencoba login.

Konfigurasi GitHub Actions disimpan bersama kode di `sprint-3/.github/workflows/test.yml`. Jika tim ingin mengaktifkannya, salin file itu ke `.github/workflows/test.yml` pada akar repositori. Contoh workflow memakai `sprint-3` sebagai direktori kerja.

## Tim

| Nama | NIM | GitHub |
| --- | --- | --- |
| Muhammad Nabil | 240504087 | [@ABIEL050](https://github.com/ABIEL050) |
| Yana Putra Hamdalah | 240504079 | [@yanpha30](https://github.com/yanpha30) |
| Ariel Rizky Ardiansyah | 240504082 | [@arielrizky](https://github.com/arielrizky) |
