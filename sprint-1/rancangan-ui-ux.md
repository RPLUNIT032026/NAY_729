> [⬅️ 2. Rancangan Sistem](./rancangan-sistem.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [4. Function Point ➡️](./function-point.md)

# 🎨 Rancangan UI/UX — Smart Parking Digital Twin Kampus

## 1. Prinsip Antarmuka

- **Denah sebagai halaman awal.** Pengunjung melihat empat kartu ringkasan dan petak parkir dengan tombol Login Admin di header. Pada layar admin, kontrol simulasi serta aktivitas terbaru melengkapi denah yang sama.
- **Kode dan simbol mendampingi warna.** Setiap petak memiliki kode. Petak terisi memiliki ikon kendaraan dan petak perbaikan menampilkan kunci pas. Mengetuk petak membuka detail. Informasi pelat dan waktu masuk ditampilkan pada sesi admin.
- **Responsif untuk ponsel.** Petak ditambatkan ke koordinat persentase pada gambar kampus. Teks Terisi, Kosong dan Perbaikan dapat turun baris di dalam kartu. Pengguna dapat menggeser tabel lebar atau grafik secara horizontal. Label jam 00–23 berada di bawah pasangan batang masuk dan keluar.

## 2. Daftar Halaman Aplikasi

Aplikasi memakai satu halaman utama, `public/index.html`. Navigasi menukar panel pada halaman tersebut. Login dan Register dibuka lewat dialog. Formulir pemasangan perdana memiliki alamat PHP tersendiri.

| Halaman | Akses | Fungsi Utama |
| --- | --- | --- |
| Beranda publik | Pengunjung | Menampilkan total slot mobil dan motor, total kendaraan, tingkat okupansi, denah, legenda, detail publik dan pemberitahuan untuk pemohon. |
| Login Admin / Register | Pengunjung dan pemohon | Login dengan email dan password. Anggota mendaftar dengan username, email, password serta konfirmasi. Cek status mengaitkan kembali sesi dengan akun yang masih ada. |
| Register Perdana · `pasang.php` | Pengelola instalasi lokal | Membuat admin utama pertama melalui formulir. Setelah berhasil, tautan pada halaman pemasangan membawa pengelola kembali ke Login Admin. |
| Beranda admin | Admin aktif dan utama | Mulai, Jeda, Reset dan tiga pilihan kecepatan. Tampilkan aktivitas terbaru serta kendalikan petak melalui detail denah. |
| Data Kendaraan | Admin aktif dan utama | Tab Semua Kendaraan berisi kendaraan aktif. Tab Kendaraan Masuk dan Kendaraan Keluar menyaring kejadian terbaru. Pengguna dapat mencari pelat atau kode slot serta memilih jenis kendaraan. |
| Laporan | Admin aktif dan utama | Pilih tanggal WIB, telusuri tabel kendaraan masuk per halaman, lihat grafik per jam dan rekap, atau unduh CSV tanggal terpilih. |
| Permintaan Admin | Admin utama | Menampilkan username dan email pemohon yang menunggu, dengan tombol Setujui dan Tolak beserta konfirmasi. |

## 3. Palet Warna & Indikator Status

| Elemen | Warna Utama | Latar Kartu | Keterangan |
| --- | --- | --- | --- |
| Kosong | Hijau | Gradasi `#9CF2BD` → `#39C987` | Kode petak terlihat dan slot tersedia. |
| Terisi | Merah | Gradasi `#FF9DA2` → `#F15E68` | Kode disertai ikon mobil atau motor. |
| Dalam perbaikan | Oranye | `#FFC56D` | Ikon kunci pas. Detail slot memuat waktu selesai perbaikan. |
| Identitas kampus | Hijau tua | Header `#075747` → `#004B40` | Logo Universitas Samudra pada header, sidebar dan ikon tab browser. |
| Grafik Kendaraan per Jam | Biru / hijau | Panel putih | Biru `#1D7AF0` menunjukkan kendaraan masuk dan hijau `#16A875` menunjukkan kendaraan keluar. Dua batang berbagi satu label jam WIB. |

## 4. Tata Letak Denah Parkir (2 Area × 2 Baris × 5 Petak)

Gambar kampus menempatkan area motor di kiri dan mobil di kanan. Setiap baris dalam tabel berikut dibaca dari kiri ke kanan di area masing-masing.

| Area | Baris | Petak 1 | Petak 2 | Petak 3 | Petak 4 | Petak 5 |
| --- | --- | --- | --- | --- | --- | --- |
| Motor · kiri | Atas | M-01 | M-02 | M-03 | M-04 | M-05 |
| Motor · kiri | Bawah | M-06 | M-07 | M-08 | M-09 | M-10 |
| Mobil · kanan | Atas | C-01 | C-02 | C-03 | C-04 | C-05 |
| Mobil · kanan | Bawah | C-06 | C-07 | C-08 | C-09 | C-10 |

> [!NOTE]
> Misalnya, setelah admin menjeda simulasi dan memilih Isi slot pada C-01, petak akan menampilkan ikon mobil. Pengunjung lain melihat status tersebut saat denah diperbarui. Admin dapat melihat pelat simulasi dari petak yang sama.

---

> [⬅️ 2. Rancangan Sistem](./rancangan-sistem.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [4. Function Point ➡️](./function-point.md)
