> [⬅️ 3. Rancangan UI/UX](./rancangan-ui-ux.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [5. Kerangka Dasar ➡️](./kerangka-dasar.md)

# 📊 Estimasi Function Point — Smart Parking Digital Twin Kampus

> [!TIP]
> Estimasi akademik ini menggunakan batas aplikasi web Smart Parking, dengan pengunjung, pemohon dan pengelola sebagai pengguna. Tingkat kompleksitas dan skor karakteristik merupakan asumsi analisis yang dapat ditinjau tim. Perhitungan formal membutuhkan verifikasi jumlah elemen data dan berkas logis yang dirujuk setiap fungsi.

## 1. Identifikasi 23 Komponen Fungsional

| Kode | Nama Fungsi | Tipe | Kompleksitas | Bobot |
| --- | --- | --- | --- | --- |
| F01 | Aktivasi admin utama pada pemasangan perdana | EI | Average | 4 |
| F02 | Kirim pendaftaran anggota | EI | Average | 4 |
| F03 | Login admin dan pembentukan sesi | EI | Low | 3 |
| F04 | Setujui permintaan admin | EI | Low | 3 |
| F05 | Tolak permintaan dan hapus akun pemohon | EI | Average | 4 |
| F06 | Atur keadaan berjalan / jeda | EI | Low | 3 |
| F07 | Ubah kecepatan simulasi | EI | Low | 3 |
| F08 | Reset simulasi dan kosongkan slot | EI | Average | 4 |
| F09 | Isi slot secara manual saat dijeda | EI | Average | 4 |
| F10 | Keluarkan kendaraan secara manual saat dijeda | EI | Average | 4 |
| F11 | Mulai perbaikan pada satu slot kosong | EI | Average | 4 |
| F12 | Tampilkan denah beserta total dan persentase okupansi | EO | Average | 5 |
| F13 | Sajikan aktivitas dan statistik penggunaan pada beranda admin | EO | Average | 5 |
| F14 | Susun laporan harian, grafik per jam, rekap jenis dan slot terpopuler | EO | Average | 5 |
| F15 | Ekspor kejadian dalam CSV dengan jenis diturunkan dari kode slot | EO | Low | 4 |
| F16 | Lihat detail petak terpilih | EQ | Low | 3 |
| F17 | Telusuri data kendaraan dan riwayat terkini dengan filter | EQ | Average | 4 |
| F18 | Lihat daftar permintaan admin yang menunggu | EQ | Low | 3 |
| F19 | Periksa status permohonan sendiri | EQ | Low | 3 |
| F20 | Identitas dan hak akses admin, termasuk pemilik | ILF | Low | 7 |
| F21 | Keadaan dan jadwal simulasi | ILF | Low | 7 |
| F22 | Petak beserta kendaraan aktif | ILF | Low | 7 |
| F23 | Kejadian parkir beserta rekap hariannya | ILF | Low | 7 |

Satu fungsi mewakili tujuan pengguna. Mulai dan Jeda dikelompokkan sebagai pengaturan keadaan berjalan. Kedua varian CSV memakai susunan keluaran yang sama. Ekspor dihitung sebagai EO karena menurunkan jenis kendaraan dari kode slot. Paginasi menjadi bagian dari laporan. Keluar dari sesi dan pemrosesan terjadwal oleh `tick()` diperlakukan sebagai operasi pendukung.

Tujuh tabel fisik dikelompokkan menjadi empat berkas logis. `admins`, `admin_access` dan `project_owner` membentuk satu kelompok akun. `daily_reports` menyimpan agregat turunan dari `events`. Dua kelompok lain adalah `simulation` dan `slots`. Seluruh data bisnis dikelola di dalam aplikasi, sehingga jumlah EIF adalah nol.

## 2. Rekapitulasi Unadjusted Function Point (UFP)

| Kategori | Jumlah Fungsi | Total Bobot |
| --- | --- | --- |
| External Input (EI) | 11 | 40 |
| External Output (EO) | 4 | 19 |
| External Inquiry (EQ) | 4 | 13 |
| Internal Logical File (ILF) | 4 | 28 |
| External Interface File (EIF) | 0 | 0 |
| **Total UFP** | **23** | **100** |

## 3. Perhitungan Value Adjustment Factor (VAF) & AFP

<details>
<summary>Rincian 14 karakteristik sistem dan skor pengaruh</summary>

| No | Karakteristik Sistem | Skor (0–5) |
| --- | --- | --- |
| 1 | Komunikasi data · pertukaran HTTP/JSON dan koneksi MySQL | 3 |
| 2 | Pemrosesan terdistribusi · browser dan server berbagi pekerjaan | 2 |
| 3 | Performa · denah dibaca sekitar dua detik sekali | 3 |
| 4 | Konfigurasi berbeban tinggi · sasaran awal satu instalasi kampus | 1 |
| 5 | Tingkat transaksi · perubahan petak berkala | 2 |
| 6 | Entri data daring · form akun dan perintah petak | 3 |
| 7 | Efisiensi pengguna akhir · denah langsung, pencarian dan filter | 4 |
| 8 | Pembaruan daring · status petak, akun dan keputusan | 4 |
| 9 | Pemrosesan kompleks · transaksi, perbaikan dan aturan status | 3 |
| 10 | Penggunaan ulang · mesin yang sama untuk API dan worker | 2 |
| 11 | Kemudahan instalasi · formulir perdana dan skema terpusat | 3 |
| 12 | Kemudahan operasional · kontrol dashboard dan worker opsional | 3 |
| 13 | Banyak lokasi · sasaran satu kampus | 1 |
| 14 | Kemudahan perubahan · pemisahan UI, API dan logika inti | 3 |
|  | **Total TDI** | **37** |

</details>

| Metrik | Rumus | Hasil |
| --- | --- | --- |
| UFP | Jumlah seluruh bobot fungsi | 100 |
| TDI | Jumlah skor 14 karakteristik | 37 |
| VAF | 0,65 + (0,01 × 37) | 1,02 |
| AFP | 100 × 1,02 | **102,00 FP** |

---

> [⬅️ 3. Rancangan UI/UX](./rancangan-ui-ux.md) &nbsp;|&nbsp; [🏠 README](../README.md) &nbsp;|&nbsp; [5. Kerangka Dasar ➡️](./kerangka-dasar.md)
