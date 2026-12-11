> [⬅️ Kembali ke README Utama](../README.md) &nbsp;|&nbsp; [2. Rancangan Sistem ➡️](./rancangan-sistem.md) &nbsp;|&nbsp; [🖼️ Galeri Sprint 2](../sprint-2/README.md)

# 📘 Panduan Proyek — Smart Parking Digital Twin Kampus

![Smart Parking Digital Twin Kampus — dokumentasi analisis dan pemodelan Sprint 1–2](../assets/banner.png)

> [!IMPORTANT]
> Proyek RPL ini menyimulasikan area parkir kampus di Laragon. Mesin simulasi PHP menghasilkan perubahan keadaan, MySQL menyimpannya, dan denah memperlihatkan hasilnya kepada setiap pengguna.

## 1. Latar Belakang & Tujuan

Pengendara yang datang ke kampus perlu mengetahui area motor atau mobil yang masih tersedia. Di sisi pengelola, jumlah petak kosong saat ini menjawab pertanyaan yang berbeda dari jumlah kendaraan yang masuk sepanjang hari. Karena itu aplikasi menyediakan denah untuk keadaan terkini dan laporan kejadian per tanggal.

1. Menampilkan kapasitas, okupansi dan identitas petak sehingga pengunjung dapat memilih area parkir.
2. Memungkinkan admin mendemonstrasikan kendaraan masuk, keluar dan perbaikan, secara otomatis maupun melalui detail petak.
3. Menelusuri riwayat harian langsung di website dan mengunduh data untuk tanggal yang sama.

## 2. Ruang Lingkup Proyek

| Kategori | Cakupan |
| --- | --- |
| ✅ Dalam lingkup | 20 petak, denah responsif, status perbaikan, simulasi dan kontrol admin. Akun perdana lokal, pendaftaran anggota, persetujuan dan pemberitahuan melalui website. Data kendaraan, laporan WIB dan dua pilihan ekspor CSV. |
| Di luar lingkup versi ini | Pembacaan perangkat fisik, simulasi mikrokontroler Wokwi, pengenalan pelat dari kamera, pembayaran parkir dan kendali palang. Pelat yang tampil dibuat oleh mesin simulasi. |

## 3. Aktor & Hak Akses

| Aktor | Login? | Hak Akses Utama |
| --- | --- | --- |
| Pengunjung | Tidak | Membaca denah, jenis dan status petak, jumlah kendaraan, serta okupansi. |
| Pemohon admin | Sesi pemohon | Mengirim username, email, password dan konfirmasi. Melihat status permohonan miliknya. |
| Pengelola instalasi lokal | Sebelum akun pertama | Memilih Register Perdana pada Login Admin dan membuat satu admin utama di laptop Laragon. |
| Admin aktif | Ya | Mengoperasikan simulasi, melihat data kendaraan, memilih tanggal laporan dan mengunduh CSV. |
| Admin utama | Ya | Seluruh hak admin aktif serta menu Permintaan Admin untuk menyetujui atau menolak pemohon. |

## 4. Roadmap Sprint & Pembagian Tugas

| Sprint | Fokus Utama | Status |
| --- | --- | --- |
| Sprint 1 | Kebutuhan, arsitektur, UI/UX, estimasi ukuran fungsional dan kerangka implementasi. | Dokumen tersedia |
| Sprint 2 | Delapan diagram untuk memeriksa kesesuaian alur, data dan pemasangan. | Galeri tersedia |
| Sprint 3 | Implementasi, demonstrasi alur pengguna dan pembuktian hasil uji. | [Kode dan petunjuk demo tersedia](../sprint-3/README.md). Hasil uji integrasi dicatat saat demo dijalankan. |

| Anggota | NIM | Fokus Kontribusi |
| --- | --- | --- |
| Muhammad Nabil | 240504087 | Backend PHP, akun dan penyimpanan MySQL |
| Ariel Rizky Ardiansyah | 240504082 | Antarmuka web, denah dan dokumentasi diagram |
| Yana Putra Hamdalah | 240504079 | Simulasi kendaraan dan skenario pengujian |

Pembagian ini menjadi acuan tim untuk meninjau dokumentasi setiap modul.

---

> [⬅️ Kembali ke README Utama](../README.md) &nbsp;|&nbsp; [2. Rancangan Sistem ➡️](./rancangan-sistem.md) &nbsp;|&nbsp; [🖼️ Galeri Sprint 2](../sprint-2/README.md)
