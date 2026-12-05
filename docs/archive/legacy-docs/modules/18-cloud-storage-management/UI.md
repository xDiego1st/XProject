# User Interface (UI) Design
**Module**: 18 — Cloud Storage Management Center

---

## 1. UI Standards & Guidelines
Seluruh antarmuka di Modul 18 **WAJIB** mengikuti standar Enterprise Starter Project yang telah ada:
1. **List / Datatable**: 
   - Wajib menggunakan trait `WithCustomPagination` dari arsitektur Livewire untuk menghindari _hard reload_.
   - Wajib menyertakan *Reusable Component* `<x-custom.table.filter-panel>` untuk pencarian dan pemfilteran dinamis.
   - Tabel dirender menggunakan struktur standar Dashlite (template `TableUserList` style dengan class `nk-tb-list`).
2. **Navigation**: Menu sidebar di-load menggunakan **Sidebar Configuration Dynamic** (`config/sidebar.php`).
3. **Authorization**: Pembatasan akses UI memanfaatkan **Spatie Permission** secara granular (`@can('cloud-storage.view')`).

---

## 2. Struktur Halaman & Navigasi

### 2.1. Cloud Storage Dashboard
**Tujuan**: Memberikan metrik *high-level* dan status sistem.
- **Top Metrics**: Widget menampilkan *Total Active Providers*, *Total Used Storage*, *Pending Uploads*, dan *Failed Uploads*.
- **Charts**: Grafik garis (*Line Chart*) untuk *Upload Speed / Traffic* per hari, dan *Doughnut Chart* untuk penggunaan storage (Used vs Free).
- **Recent Activity**: Tabel mini untuk log aktivitas unggahan (Upload Queue) 5 terakhir.

### 2.2. Provider Management List
**Tujuan**: Menampilkan daftar koneksi cloud yang tersedia/terhubung.
- **Tampilan**: *Grid Card* (untuk setiap Provider) atau *Table List*.
- **Elemen Card**: Logo Provider (e.g. Google Drive), Account Alias, Status Badge (Connected/Error), Tombol Aksi (Connect, Test Connection, Settings, Disconnect).

### 2.3. Google Drive Connect / Settings Form
**Tujuan**: Input *Credentials* dan konfigurasi.
- **Layout**: 2-Kolom (Kiri: Info Akun & Status, Kanan: OAuth Form / Pengaturan Lanjutan).
- **Tab 1: Credentials**: Drag & Drop Zone untuk file `client_secret.json`, Auto-fill *Client ID* dan *Secret*, lalu tombol "Save & Connect".
- **Tab 2: Naming Convention**: Input field dengan *Live Preview* format nama. Contoh: `{strategy}-{date}.zip`.
- **Tab 3: Folder Mapping**: Toggle "ON/OFF" untuk YYYY, MM, DD, dan pengaturan nama Root Folder.
- **Tab 4: Upload Policy**: Form untuk *Bandwidth limit, Retry policy*, dan *Encryption toggles*.

### 2.4. Upload Queue Monitor
**Tujuan**: Halaman *monitoring* antrean unggahan secara detail.
- **Standar**: Wajib menggunakan `WithCustomPagination` dan `FilterPanel`.
- **Kolom Tabel**: ID, File Name, Provider/Destination, Size, Status (Badge), Progress Bar, Start Time, Action (Pause/Cancel/Retry).
- **Auto-Refresh**: Tabel menggunakan *polling* `wire:poll.10s` agar status *uploading* terlihat bergerak secara real-time.

### 2.5. Folder Browser (Cloud Explorer)
**Tujuan**: File explorer sederhana di dalam aplikasi untuk navigasi Google Drive.
- **UI Mirip File Manager**: 
  - Panel Kiri: *Tree view* direktori.
  - Panel Kanan: Daftar file (Icon folder/zip, Nama, Ukuran, Tanggal Modifikasi).
- **Fitur Khusus**: Breadcrumb navigasi interaktif, tombol "New Folder", *context-menu* (titik tiga) untuk hapus folder, serta tombol *floating* "Select this folder as root backup".

---

## 3. Modifikasi UI Eksternal (Backup Center)
**Tujuan**: Mengintegrasikan Modul Cloud Storage ke Modul Backup yang sudah ada.
- **Backup List Actions**: Menambahkan tombol/opsi `Upload ke Cloud` (Manual Upload) pada dropdown tiap item backup yang berstatus *Success*.
- **Restore Source Select**: Saat menekan tombol "Restore", memunculkan *Modal* opsi sumber data (Local Storage vs Cloud Storage).
