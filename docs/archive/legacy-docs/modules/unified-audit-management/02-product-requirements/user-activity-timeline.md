# PRD — User Activity Timeline 360° (Jejak Kronologis Pengguna)

> **Modul**: Unified Audit & User Activity Management  
> **Komponen Target**: `App\Livewire\System\User\UserActivityTimeline`  
> **Tampilan Blade**: `resources/views/livewire/system/user/user-activity-timeline.blade.php`  
> **Integrasi**: Tab Utama pada Halaman Detail Pengguna (`/system/users/detail/{id}`) dan Drawer Global  

---

## 1. Konsep & Nilai Produk

Saat ini, pada halaman detail pengguna (`PageUserDetail`), administrator harus membuka dua tab terpisah: Tab "Riwayat Login" dan Tab "Audit Trail". Pemisahan ini menyulitkan rekonstruksi alur kejadian (*incident investigation*).

**User Activity Timeline 360°** menyatukan seluruh jejak digital seorang pengguna ke dalam **satu arus kronologis visual yang berkesinambungan** (*single unified timeline*).

Ketika administrator membuka profil seorang pegawai, admin dapat langsung melihat:
1. Kapan ia login pagi hari (beserta perangkat dan IP).
2. Modul layanan mana yang pertama kali dibukanya.
3. Permohonan surat apa saja yang ia verifikasi, tolak, atau tanda tangani.
4. Data master atau profil apa yang ia ubah di database (beserta diff sebelum/sesudah).
5. Apakah ada insiden gagal login atau peringatan keamanan yang melibatkan akunnya.
6. Kapan ia logout atau mengakhiri sesi kerja.

---

## 2. Diagram Alur Agregasi Timeline (Federated Aggregation)

```mermaid
flowchart LR
    subgraph DataSources["Sumber Data Terpadu (Single User Context)"]
        D1["iam_login_history<br>(Sesi Masuk & Keluar)"]
        D2["user_activity_logs<br>(Navigasi, Operasional, Ekspor)"]
        D3["advanced_audit_logs<br>(Mutasi Record Database)"]
        D4["iam_audit_logs<br>(Pemberian Izin / Override)"]
        D5["security_events<br>(Insiden Keamanan)"]
    end

    subgraph TimelineAggregator["Engine Agregasi Kronologis (UserActivityTimeline)"]
        Filter["Query WHERE user_id = :id"]
        Union["Normalisasi Payload ke DTO TimelineItem"]
        Sort["ORDER BY timestamp DESC"]
        Paginate["Cursor / Infinite Scroll Pagination"]
    end

    subgraph UIStream["Tampilan Arus Visual (Blade)"]
        Timeline["Vertical Interactive Timeline<br>• Node Berwarna per Kategori<br>• Relasi Waktu '15 Menit Lalu'<br>• Detail Accordion Expander"]
    end

    D1 --> Filter
    D2 --> Filter
    D3 --> Filter
    D4 --> Filter
    D5 --> Filter

    Filter --> Union
    Union --> Sort
    Sort --> Paginate
    Paginate --> Timeline
```

---

## 3. Spesifikasi Tampilan & Elemen Interaktif

### 3.1 Struktur Node Garis Waktu (Timeline Node Structure)
Setiap node pada garis waktu memiliki penanda visual yang jelas:
- **Node Icon & Warna**:
  - `Login / Logout`: Icon `ni-signin` / `ni-signout` dengan lingkaran biru (`bg-primary`).
  - `Aktivitas Operasional (e-Surat)`: Icon `ni-file-check` dengan lingkaran hijau (`bg-success`).
  - `Mutasi Data (CRUD)`: Icon `ni-edit-alt` dengan lingkaran kuning/oranye (`bg-warning`).
  - `Perubahan Hak Akses / IAM`: Icon `ni-shield-check` dengan lingkaran ungu (`bg-indigo`).
  - `Insiden Keamanan / Gagal Login`: Icon `ni-alert-circle` dengan lingkaran merah (`bg-danger`).
- **Header Node**:
  - Judul aktivitas (bold, e.g. *"Menyetujui Verifikasi Permohonan SKU #104"*).
  - Waktu relatif (*"10 menit yang lalu"*) + Waktu absolut (*"15 Nov 2026, 09:14 WIB"*).
- **Body Node**:
  - Deskripsi tindakan singkat.
  - Badge kategori modul (e.g. `e-Surat`, `Kecamatan Bukit Raya`).
  - Informasi perangkat & IP (e.g. `180.252.164.22 • Chrome on Windows`).
- **Footer Node (Expander / Smart Link)**:
  - Tombol *"Lihat Rincian"* yang dapat di-expand secara lokal tanpa reload.
  - Jika merupakan mutasi data model: Menyajikan ringkasan kolom yang diedit dan tombol membuka Diff Modal.

---

### 3.2 Filter Interaktif Garis Waktu
Di bagian atas timeline, disediakan filter cepat berupa pill buttons:
1. `Semua Jejak` (Menampilkan seluruh aktivitas teragregasi).
2. `Autentikasi` (Hanya login, logout, dan tantangan 2FA).
3. `Operasional Pelayanan` (Hanya aksi bisnis e-Surat dan verifikasi berkas).
4. `Mutasi Basis Data` (Hanya Create, Update, Delete record).
5. `Tata Kelola Izin` (Hanya perubahan role dan override hak akses).
6. `Insiden Keamanan` (Hanya gagal login, blokir IP, atau peringatan).

---

## 4. Keuntungan Teknis & Penyelarasan Kode

1. **Konsolidasi Komponen**:
   - Menghapus komponen terpisah `TableUserLoginHistory` dan `TableUserAuditTrail`.
   - Menggantikannya dengan `UserActivityTimeline` tunggal yang jauh lebih informatif dan berdaya guna tinggi.
2. **Efisiensi Database**:
   - Query dijalankan menggunakan index komposit `[user_id, created_at DESC]` yang sudah tersedia pada seluruh tabel sumber, menjamin eksekusi query sub-5ms bahkan pada volume data jutaan baris.
