# Project Charter — Smart Parking Digital Twin Kampus

## 1. Latar Belakang
Pengguna parkir di lingkungan kampus membutuhkan informasi ketersediaan slot yang mudah dipahami. Proyek ini membuat representasi digital area parkir kampus dan memperlihatkan perubahan status slot melalui simulasi perangkat lunak.

## 2. Tujuan
- Menyediakan denah parkir 2D yang menunjukkan status slot secara visual.
- Menyimulasikan kendaraan masuk dan keluar secara otomatis tanpa sensor fisik.
- Menampilkan jumlah slot kosong/terisi, okupansi, riwayat, dan statistik penggunaan.
- Menjadi prototipe pembelajaran RPL yang dapat diuji dan didemonstrasikan.

## 3. Ruang Lingkup
**Termasuk:** 10 slot motor, 10 slot mobil; dashboard; denah; simulasi otomatis; data kendaraan; laporan; pencarian dan filter tabel; ekspor CSV.

**Tidak termasuk:** sensor, kamera, IoT, pembayaran, integrasi gerbang fisik, peta GIS akurat, akun dan otorisasi nyata, backend/database produksi, prediksi berbasis AI.

## 4. Pengguna
- Admin/demo: menjalankan, menjeda, mengatur kecepatan, dan mereset simulasi.
- Pengamat/pengguna: melihat status slot dan laporan.

## 5. Kriteria Keberhasilan
1. Jumlah kapasitas selalu 20 slot: 10 motor dan 10 mobil.
2. Hijau berarti kosong; merah berarti terisi.
3. Simulasi tidak mengisi slot yang sudah terisi dan tidak mengeluarkan kendaraan dari slot kosong.
4. Statistik sesuai status slot dan riwayat simulasi.
5. Filter kendaraan menampilkan kategori data yang tepat.
6. Aplikasi dapat dibuka di browser desktop tanpa instalasi server.

## 6. Risiko dan Mitigasi
- Data hilang saat refresh: dijelaskan sebagai batasan prototipe; penyimpanan lokal/database dapat menjadi iterasi berikutnya.
- Simulasi disalahartikan sebagai kondisi nyata: beri label “simulasi”, tanpa sensor.
- Tampilan kecil di layar ponsel: CSS responsif disediakan, tetapi denah lebih nyaman di desktop.

## 7. Teknologi
HTML5, CSS3, JavaScript vanilla. Tidak membutuhkan backend atau paket tambahan untuk demo awal.

## 8. Asumsi
Data kendaraan dan waktu kejadian merupakan data dummy yang dibuat oleh simulasi. Denah merupakan ilustrasi, bukan hasil survei teknik lokasi.
