# Estimasi Function Point (FP) — Perkiraan Awal

> Estimasi ini bersifat awal untuk kebutuhan tugas. Bobot IFPUG sederhana dipakai dan tingkat kompleksitas perlu divalidasi bersama dosen/tim.

## 1. Daftar fungsi

| Jenis | Fungsi | Kompleksitas asumsi | Bobot | Jumlah FP |
|---|---|---:|---:|---:|
| EI | Mulai/jeda/reset simulasi | Average | 4 | 4 |
| EI | Ubah kecepatan simulasi | Low | 3 | 3 |
| EI | Pencarian dan filter data | Average | 4 | 4 |
| EI | Aksi uji manual pada slot | Average | 4 | 4 |
| EO | Ekspor laporan CSV | Average | 5 | 5 |
| EO | Ringkasan statistik dan okupansi | Average | 5 | 5 |
| EO | Grafik distribusi dan aktivitas | Average | 5 | 5 |
| EQ | Detail slot | Low | 3 | 3 |
| EQ | Lihat daftar kendaraan | Average | 4 | 4 |
| EQ | Filter riwayat masuk/keluar | Average | 4 | 4 |
| ILF | Data slot dan status slot | Low | 7 | 7 |
| ILF | Riwayat peristiwa simulasi | Average | 10 | 10 |
| EIF | Data eksternal | Tidak ada | 0 | 0 |
| | **Total UFP perkiraan** | | | **58 FP** |

## 2. Catatan
- EI = External Input, EO = External Output, EQ = External Inquiry, ILF = Internal Logical File, EIF = External Interface File.
- Karena versi ini tanpa backend dan data hanya di memori browser, ILF di tabel dimaknai sebagai kelompok data logis internal aplikasi, bukan tabel database persisten.
- Jika metode perkuliahan meminta faktor penyesuaian (VAF), nilai tersebut harus ditentukan berdasarkan 14 karakteristik sistem dan disetujui tim/dosen.
