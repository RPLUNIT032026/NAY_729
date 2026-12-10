# Product Backlog dan Sprint 1

## Product Backlog

| ID | User Story | Prioritas | Kriteria penerimaan |
|---|---|---|---|
| US-01 | Sebagai pengguna, saya ingin melihat denah parkir 2D agar memahami tata letak area. | Tinggi | Denah menampilkan area motor dan mobil beserta kode slot. |
| US-02 | Sebagai pengguna, saya ingin melihat slot kosong/terisi melalui warna. | Tinggi | Hijau = kosong; merah = terisi; status dan ringkasan konsisten. |
| US-03 | Sebagai admin demo, saya ingin memulai dan menjeda simulasi. | Tinggi | Kendaraan berubah otomatis saat berjalan dan berhenti saat dijeda. |
| US-04 | Sebagai admin demo, saya ingin mereset simulasi. | Tinggi | Setelah konfirmasi, slot kosong dan riwayat sesi dibersihkan. |
| US-05 | Sebagai pengguna, saya ingin melihat daftar kendaraan aktif. | Tinggi | Daftar berisi kendaraan yang sedang menempati slot. |
| US-06 | Sebagai pengguna, saya ingin memfilter riwayat masuk/keluar. | Tinggi | Tab menampilkan peristiwa yang sesuai. |
| US-07 | Sebagai pengguna, saya ingin melihat statistik penggunaan parkir. | Sedang | Okupansi, jumlah masuk/keluar, distribusi, dan slot populer ditampilkan. |
| US-08 | Sebagai pengguna, saya ingin mengekspor laporan. | Sedang | Tombol mengunduh file CSV dari riwayat simulasi. |
| US-09 | Sebagai pengguna, saya ingin mencari plat atau kode slot. | Sedang | Hasil tabel berubah sesuai kata kunci. |

## Sprint 1 Goal
Membangun kerangka aplikasi yang dapat dibuka di browser, menampilkan denah 20 slot, dan menjalankan simulasi dasar.

## Sprint 1 Backlog

| Tugas | Hasil | Status dalam paket |
|---|---|---|
| Buat struktur folder dan halaman | `index.html`, `style.css`, `app.js` | Disediakan |
| Buat navigasi empat halaman | Beranda, Denah Parkir, Data Kendaraan, Laporan | Disediakan |
| Buat data slot | 10 motor + 10 mobil | Disediakan |
| Buat kontrol simulasi | Mulai, jeda, reset, kecepatan | Disediakan |
| Buat tabel riwayat | Semua, masuk, keluar | Disediakan |
| Buat laporan awal | Statistik, grafik ilustratif, ekspor CSV | Disediakan |
| Tulis dokumen proyek | Charter, FP, backlog, desain sistem | Disediakan |

## Definition of Done
- Semua halaman utama dapat dibuka lewat sidebar.
- Tidak ada menu Pengaturan.
- Denah hanya memakai satu label filter “Semua Area”; tidak ada filter Mobil/Motor di toolbar denah.
- Tombol utama memberikan respons yang sesuai.
- Kapasitas tetap 20 slot dan indikator warna konsisten.
- Batasan simulasi tanpa sensor dijelaskan dalam README.
