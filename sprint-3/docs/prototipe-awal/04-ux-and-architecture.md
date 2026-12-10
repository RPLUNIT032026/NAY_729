# Dokumen Desain UX/UI dan Arsitektur

## 1. Prinsip UX
- Warna utama hijau tua dan putih agar konsisten dengan identitas smart campus.
- Hijau pada slot berarti kosong; merah berarti terisi.
- Sidebar hanya memuat Beranda, Denah Parkir, Data Kendaraan, dan Laporan.
- Toolbar Denah Parkir tidak memiliki filter Mobil/Motor; seluruh 20 slot ditampilkan bersama.
- Data Kendaraan memiliki tab Semua Kendaraan, Kendaraan Masuk, dan Kendaraan Keluar.
- Tombol reset memerlukan konfirmasi untuk mencegah penghapusan data secara tidak sengaja.

## 2. Struktur Halaman
1. **Beranda:** KPI kapasitas, okupansi, peta ringkas, aktivitas terbaru, statistik sesi.
2. **Denah Parkir:** kontrol simulasi, pilihan kecepatan, denah lengkap, detail slot melalui klik.
3. **Data Kendaraan:** tabel sesuai tab, pencarian, filter jenis, refresh.
4. **Laporan:** ringkasan masuk/keluar, okupansi, distribusi kendaraan, slot populer, ekspor CSV.

## 3. Arsitektur
```text
Browser
├── index.html (struktur halaman)
├── style.css (komponen visual dan responsif)
└── app.js
    ├── State simulasi
    ├── Model Slot (20 slot)
    ├── Mesin simulasi (masuk/keluar)
    ├── Riwayat peristiwa
    ├── Renderer denah/tabel/statistik
    └── Ekspor CSV
```

Tidak ada komunikasi jaringan, sensor, server, atau database dalam prototipe awal.

## 4. Alur Simulasi
```mermaid
flowchart TD
    A[Mulai simulasi] --> B{Ada slot kosong?}
    B -- Ya --> C[Pilih aksi masuk atau keluar]
    B -- Tidak --> D[Pilih slot terisi untuk keluar]
    C --> E{Aksi masuk?}
    E -- Masuk --> F[Pilih slot kosong]
    E -- Keluar --> G[Pilih slot terisi]
    F --> H[Perbarui status slot dan catat peristiwa]
    G --> H
    D --> H
    H --> I[Perbarui denah, tabel, dan statistik]
    I --> J{Simulasi berjalan?}
    J -- Ya --> B
    J -- Tidak --> K[Jeda]
```

## 5. Model Data Logis
- **Slot:** `id`, `type`, `occupied`, `plate`, `since`.
- **Event:** `action`, `type`, `slot`, `plate`, `time`.
- **UseCount:** jumlah penggunaan tiap slot dalam sesi.
- Hubungan logis: satu slot dapat memiliki banyak event sepanjang sesi; setiap event merujuk satu slot.

## 6. ERD Logis untuk pengembangan lanjutan
```mermaid
erDiagram
    SLOT ||--o{ PARKING_EVENT : memiliki
    SLOT {
      string slot_id PK
      string vehicle_type
      boolean occupied
    }
    PARKING_EVENT {
      int event_id PK
      string slot_id FK
      string action
      string plate_number
      datetime event_time
    }
```
Catatan: ERD ini rancangan untuk pengembangan dengan database; versi demo saat ini menyimpan data di memori browser.
