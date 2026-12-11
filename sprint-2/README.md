> [⬅️ Kembali ke README Utama](../README.md) &nbsp;|&nbsp; [📘 Dokumen Sprint 1](../sprint-1/panduan-proyek.md) &nbsp;|&nbsp; [💻 Implementasi Sprint 3](../sprint-3/README.md)

# 🖼️ Sprint 2 — Galeri 8 Diagram Pemodelan Sistem

> [!NOTE]
> Diagram mendokumentasikan Smart Parking Digital Twin Kampus versi PHP/MySQL. Contoh alur manual menggunakan petak mobil C-01. Hasil pembacaan denah dan laporan mengikuti transaksi pada basis data yang sama.

## 📑 Daftar Isi Cepat

| No | Diagram | File PNG | Ringkasan |
| --- | --- | --- | --- |
| 1 | [Context Diagram](#1-context-diagram) | [context-diagram.png](./context-diagram.png) | Batas aplikasi dan pertukaran data dengan pengunjung, pemohon, admin dan admin utama. |
| 2 | [Use Case Diagram](#2-use-case-diagram) | [use-case-diagram.png](./use-case-diagram.png) | Tujuan pengguna dan tindakan khusus admin utama. |
| 3 | [Activity Diagram](#3-activity-diagram) | [activity-diagram.png](./activity-diagram.png) | Alur pembacaan denah, jadwal perbaikan, serta pemilihan kejadian masuk atau keluar. |
| 4 | [Sequence Diagram](#4-sequence-diagram) | [sequence-diagram.png](./sequence-diagram.png) | Urutan pesan saat admin mengisi satu slot dan denah publik diperbarui. |
| 5 | [Class Diagram](#5-class-diagram) | [class-diagram.png](./class-diagram.png) | Model data logis dari tujuh tabel dan hubungan antarentitas. |
| 6 | [State Diagram](#6-state-diagram) | [state-diagram.png](./state-diagram.png) | Siklus satu petak dari kosong ke terisi atau perbaikan. |
| 7 | [Deployment Diagram](#7-deployment-diagram) | [deployment-diagram.png](./deployment-diagram.png) | Browser, Apache/PHP dan MySQL pada instalasi Laragon, beserta worker opsional. |
| 8 | [Component Diagram](#8-component-diagram) | [component-diagram.png](./component-diagram.png) | Hubungan antarmuka web, API, pemasang, mesin simulasi, worker dan penyimpanan. |

---

### 1. Context Diagram

Denah publik hanya menampilkan informasi slot. Data kendaraan dan laporan dikirim ke admin aktif. Pemohon menerima hasil pendaftaran pada sesinya, sedangkan admin utama menerima daftar permintaan.

![Context Diagram — Batas aplikasi dan pertukaran data dengan pengunjung, pemohon, admin dan admin utama.](./context-diagram.png)

### 2. Use Case Diagram

Pengunjung dapat memantau slot. Pemohon mendaftar dan memeriksa hasil. Pada instalasi lokal tanpa pemilik, Login Admin menawarkan Register Perdana. Pendaftar berikutnya memilih Register dan menunggu keputusan pemilik. Admin aktif mengelola simulasi dan membaca laporan. Admin utama mewarisi kemampuan admin dan meninjau pendaftaran. Pemasangan akun perdana merupakan tindakan lokal sekali per basis data.

![Use Case Diagram — Tujuan pengguna dan tindakan khusus admin utama.](./use-case-diagram.png)

### 3. Activity Diagram

Pada permintaan keadaan denah, mesin memeriksa perbaikan yang telah jatuh tempo. Saat simulasi berjalan dan jadwal kendaraan tiba, setiap kelompok memuat satu sampai tiga kejadian. Kendaraan masuk memakai petak kosong, sedangkan kendaraan keluar melepaskan petak terisi. Riwayat dan rekap harian mengikuti perubahan tersebut.

![Activity Diagram — Alur pembacaan denah, jadwal perbaikan, serta pemilihan kejadian masuk atau keluar.](./activity-diagram.png)

### 4. Sequence Diagram

Contoh memakai C-01 saat simulasi dijeda. API memeriksa sesi dan token, lalu mesin simulasi mengunci baris pengendali. Satu transaksi memperbarui slot, mencatat kejadian dan memperbarui rekap. Browser publik menerima status baru pada pembacaan berikutnya.

![Sequence Diagram — Urutan pesan saat admin mengisi satu slot dan denah publik diperbarui.](./sequence-diagram.png)

### 5. Class Diagram

Kompartemen menunjukkan atribut utama serta kunci. Relasi akun dan relasi slot–kejadian memiliki foreign key. Rekap harian terbentuk dari waktu dan awalan kode slot saat `logEvent()` berjalan. Kode PHP mengelola entitas ini melalui fungsi dan PDO.

![Class Diagram — Model data logis dari tujuh tabel dan hubungan antarentitas.](./class-diagram.png)

### 6. State Diagram

Masuk dan keluar mengubah okupansi. Perbaikan dimulai pada petak kosong dan berakhir saat tenggat tercapai lalu `tick()` dijalankan. Reset menjeda simulasi dan mengosongkan petak yang terisi atau dalam perbaikan.

![State Diagram — Siklus satu petak dari kosong ke terisi atau perbaikan.](./state-diagram.png)

### 7. Deployment Diagram

Browser membuka web melalui HTTP. Apache melayani aset dan menjalankan PHP, yang mengakses MySQL lewat PDO. Di Windows, worker opsional menjalankan `tick()` melalui PHP CLI ketika semua tab ditutup.

![Deployment Diagram — Browser, Apache/PHP dan MySQL pada instalasi Laragon, beserta worker opsional.](./deployment-diagram.png)

### 8. Component Diagram

`app.js` memakai `api.php` untuk membaca status dan mengirim perintah. Pemasang `pasang.php` menyiapkan skema dan admin utama. API dan worker menggunakan logika simulasi yang sama dalam `core.php`.

![Component Diagram — Hubungan antarmuka web, API, pemasang, mesin simulasi, worker dan penyimpanan.](./component-diagram.png)

---

> [⬅️ Kembali ke README Utama](../README.md) &nbsp;|&nbsp; [📘 Dokumen Sprint 1](../sprint-1/panduan-proyek.md) &nbsp;|&nbsp; [💻 Implementasi Sprint 3](../sprint-3/README.md)
