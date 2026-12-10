<p align="center"><img src="./sprint-3/public/assets/smart-parking.gif" width="100%" alt="Smart Parking Digital Twin Kampus, Universitas Samudra. Simulasi 10 slot mobil dan 10 slot motor."></p>

<p align="center">
  <img src="https://img.shields.io/badge/Mode-Simulasi%20web-0e765d?style=flat-square" alt="Simulasi web">
  <img src="https://img.shields.io/badge/Backend-PHP%208.1%2B-626bb0?style=flat-square" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/Database-MySQL%20%E2%80%A2%207%20tabel-28677e?style=flat-square" alt="MySQL, 7 tabel">
  <img src="https://img.shields.io/badge/Frontend-HTML%20%7C%20CSS%20%7C%20JS-405e67?style=flat-square" alt="HTML, CSS dan JavaScript">
  <img src="https://img.shields.io/badge/Kapasitas-20%20slot-098357?style=flat-square" alt="20 slot">
</p>

<p align="center"><a href="./sprint-1/panduan-proyek.md">Panduan Proyek</a> · <a href="./sprint-1/rancangan-sistem.md">Rancangan Sistem</a> · <a href="./sprint-1/rancangan-ui-ux.md">Rancangan UI/UX</a> · <a href="./sprint-1/function-point.md">Function Point</a> · <a href="./sprint-1/kerangka-dasar.md">Kerangka Dasar</a> · <a href="./sprint-2/README.md">Galeri Sprint 2</a> · <a href="./sprint-3/README.md">Jalankan Website (Sprint 3)</a></p>

---

> [!NOTE]
> **Smart Parking Digital Twin Kampus** menampilkan keadaan 20 petak di Universitas Samudra, Langsa. Kendaraan dan pelat nomor berasal dari simulasi perangkat lunak. Pengunjung dapat membuka denah tanpa akun. Browser mengambil status dari MySQL melalui PHP kira-kira setiap dua detik.

## ✨ Fitur & Prinsip Arsitektur

- **Satu denah untuk publik dan admin.** Sepuluh petak motor berada di kiri dan sepuluh petak mobil di kanan. Akun admin membuka detail pelat, waktu masuk, serta kontrol petak.
- **Kejadian tercatat dalam transaksi.** Perubahan slot, log kejadian dan rekap harian disimpan bersama. Perintah Reset menjeda simulasi, mengosongkan petak dan mempertahankan riwayat.
- **Register Perdana melalui Login Admin.** Saat instalasi lokal belum memiliki pemilik, pengelola mengisi username, email, password dan konfirmasi. Pendaftar berikutnya menunggu keputusan admin utama. Hasil diterima atau ditolak tampil pada sesi pemohon.
- **Laporan harian WIB.** Pilih tanggal untuk melihat semua kendaraan masuk dalam halaman berisi hingga 50 baris, grafik masuk/keluar per jam, rekap jenis dan lima slot terpopuler. CSV dapat memuat seluruh kejadian atau khusus kendaraan masuk.
- **Menjalankan aplikasi di Laragon.** Jika isi repositori berada di `C:\laragon\www\smart-parking`, jalankan Apache dan MySQL melalui **Start All**, lalu buka halaman publik. [Buka denah di laptop](http://localhost/smart-parking/sprint-3/public/index.html) · [Panduan instalasi dan akun](./sprint-3/README.md)

## 🚦 Indikator Status Slot (`M-01`–`M-10` dan `C-01`–`C-10`)

| Status | Warna Denah | Sumber Perubahan | Keterangan |
| --- | --- | --- | --- |
| Kosong · `empty` | Hijau | Awal instalasi, Keluar, Selesai atau Reset | Slot dapat menerima kendaraan. |
| Terisi · `occupied` | Merah | Masuk melalui simulasi atau perintah Isi slot | Ikon kendaraan tampil sesuai jenis slot. |
| Dalam perbaikan · `maintenance` | Oranye | Penjadwalan otomatis atau perintah Mulai perbaikan | Satu slot sekaligus selama 5–7 menit. Slot tersedia lagi saat perbaikan selesai atau admin menekan Reset. |

## 👥 Tim Pengembang (Universitas Samudra)

| No | Nama Lengkap | NIM | Fokus Peran |
| --- | --- | --- | --- |
| 1 | Muhammad Nabil | 240504087 | Backend PHP, akun dan penyimpanan MySQL |
| 2 | Ariel Rizky Ardiansyah | 240504082 | Antarmuka web, denah dan dokumentasi diagram |
| 3 | Yana Putra Hamdalah | 240504079 | Simulasi kendaraan dan skenario pengujian |

## 📂 Struktur Repositori

| Isi repositori | Kegunaan |
| --- | --- |
| [assets](./assets/) | Banner dokumentasi Sprint 1 dan 2. |
| [sprint-1](./sprint-1/) | Lima dokumen tentang kebutuhan, rancangan sistem, UI/UX, Function Point dan kerangka kode. |
| [sprint-2](./sprint-2/) | Galeri delapan diagram sistem. |
| [sprint-3](./sprint-3/) | Website lengkap, skema MySQL, simulasi, pengujian, serta petunjuk Laragon. |
| `README.md` | Ringkasan proyek dan navigasi antar-sprint. |

Jalur seperti `public/api.php` dan `server/core.php` pada dokumen dan diagram dihitung dari folder `sprint-3/`.

## 🖼️ Cuplikan Arsitektur (Sprint 2)

<details open>
<summary>Context Diagram dan Component Diagram</summary>
<p align="center"><img src="./sprint-2/context-diagram.png" alt="Context Diagram Smart Parking" width="96%"></p>
<p align="center"><img src="./sprint-2/component-diagram.png" alt="Component Diagram Smart Parking" width="96%"></p>
</details>

Lihat urutan dan penjelasan lengkap pada [galeri Sprint 2](./sprint-2/README.md).

## 🚀 Roadmap & Progres Sprint

- [x] **Sprint 1 — Analisis dan fondasi sistem.** Lima dokumen mencakup kebutuhan, rancangan sistem, UI/UX, estimasi Function Point dan contoh kode.
- [x] **Sprint 2 — Pemodelan sistem.** Delapan diagram mendokumentasikan perilaku, data dan penempatan komponen.
- [x] **Sprint 3 — Kode website dan panduan demo.** Folder ini berisi implementasi PHP/MySQL, aset antarmuka, peluncur simulasi latar dan skrip uji. [Buka Sprint 3](./sprint-3/README.md)
