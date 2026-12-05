# 07 — Glossary

## Glosarium & Definisi Istilah

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Istilah Bisnis

| Istilah | Definisi |
|---------|----------|
| **Warga Pekanbaru** | Penduduk yang berdomisili di wilayah Kota Pekanbaru, Provinsi Riau |
| **KK (Kartu Keluarga)** | Dokumen resmi yang memuat data kepala keluarga dan anggota keluarga |
| **NIK** | Nomor Induk Kependudukan — identitas unik 16 digit untuk setiap warga negara Indonesia |
| **No KK** | Nomor Kartu Keluarga — identitas unik 16 digit untuk setiap keluarga |
| **Pendataan Kewilayahan** | Proses pengumpulan data warga berdasarkan wilayah administratif |
| **Survey Door-to-Door** | Metode pendataan dengan mengunjungi rumah warga secara langsung |
| **Persil** | Bidang/unit tanah/bangunan dalam konteks pemetaan wilayah |
| **Blok Persil** | Kelompok persil yang membentuk satu blok dalam wilayah tertentu |
| **Verifikasi Berjenjang** | Proses validasi data yang melewati beberapa tingkat approval (Kelurahan → Kecamatan) |
| **Anomali Data** | Data yang terdeteksi tidak logis atau tidak valid oleh sistem |
| **Status Survey** | Tingkatan status data survey: Diajukan (1) → Terverifikasi Kelurahan (2) → Terverifikasi Kecamatan (3) |
| **Status Penolakan** | Flag yang menandai data survey telah ditolak oleh verifikator |

---

## 2. Istilah Wilayah

| Istilah | Definisi |
|---------|----------|
| **Provinsi** | Tingkat wilayah administratif tertinggi (Riau) |
| **Kabupaten/Kota** | Tingkat wilayah di bawah provinsi (Kota Pekanbaru) |
| **Kecamatan** | Tingkat wilayah di bawah kota. Pekanbaru memiliki 15 kecamatan |
| **Kelurahan** | Tingkat wilayah di bawah kecamatan. Pekanbaru memiliki 83 kelurahan |
| **RW (Rukun Warga)** | Organisasi kemasyarakatan di bawah kelurahan |
| **RT (Rukun Tetangga)** | Organisasi kemasyarakatan terkecil di bawah RW |
| **PD Asal** | Perangkat Daerah asal — instansi pemerintah tempat user bertugas |

---

## 3. Istilah Role & Permission

| Istilah | Definisi |
|---------|----------|
| **SUPER-ADMIN** | Role tertinggi (Level 8) — akses penuh ke seluruh sistem termasuk system management |
| **ADMIN** | Role administrator (Level 7) — manajemen data dan user tanpa akses infrastructure |
| **ADMIN-KECAMATAN** | Role admin kecamatan (Level 5) — verifikasi dan pengawasan data per kecamatan |
| **ADMIN-KELURAHAN** | Role admin kelurahan (Level 4) — verifikasi data per kelurahan |
| **ADMIN-RW** | Role admin RW (Level 3) — koordinasi dan monitoring per RW |
| **ADMIN-RT** | Role admin RT (Level 2) — koordinasi pendataan per RT |
| **USER (PETUGAS)** | Role petugas survey (Level 1) — input data survey lapangan |
| **Role Level** | Angka hierarkis (1-8) yang menentukan tingkat akses; semakin tinggi = semakin banyak akses |
| **min_role_level** | Level minimum yang diperlukan untuk mengakses menu/fitur tertentu |
| **max_role_level** | Level maksimum (opsional) yang membatasi akses menu hanya untuk role tertentu |
| **Permission** | Izin spesifik (e.g., `user.view`, `user.create`) yang dikaitkan ke role |
| **Spatie Permission** | Package Laravel untuk manajemen role dan permission |

---

## 4. Istilah Teknis

### 4.1 Framework & Architecture

| Istilah | Definisi |
|---------|----------|
| **Laravel** | PHP web framework yang digunakan sebagai foundation SURVEYOR (versi 12) |
| **Livewire** | Full-stack framework untuk Laravel yang membuat interface dinamis tanpa JavaScript (versi 4) |
| **Livewire Component** | Class PHP + Blade template yang berfungsi sebagai unit interaktif |
| **Trait** | Mekanisme PHP untuk code reuse lintas class tanpa inheritance |
| **Service Layer** | Lapisan kode yang memisahkan business logic dari controller/component |
| **Repository Pattern** | Pola desain yang memisahkan logika akses data dari business logic |
| **Eloquent ORM** | Object-Relational Mapper bawaan Laravel untuk interaksi database |
| **Migration** | File PHP yang mendefinisikan perubahan skema database secara versioned |
| **Seeder** | File PHP untuk mengisi database dengan data awal |
| **Policy** | Class Laravel yang mendefinisikan aturan autorisasi per model |
| **Middleware** | Filter yang dieksekusi sebelum/sesudah HTTP request |
| **Observer** | Class yang menangani event lifecycle pada Eloquent model |
| **Job** | Class yang merepresentasikan task yang dijalankan di background queue |
| **Event** | Mekanisme pub/sub untuk komunikasi loose-coupled antar komponen |

### 4.2 Traits & Components SURVEYOR

| Istilah | Definisi |
|---------|----------|
| **WithCustomPagination** | Trait reusable untuk table list — menyediakan pagination, sorting, search, bulk action, job tracking |
| **WithTableFilter** | Trait reusable untuk filter panel — menyediakan filter definitions, state management, dependent filters |
| **WithSweetAlert** | Trait untuk SweetAlert2 notification dialog |
| **WithJobProgress** | Trait untuk tracking progress background job secara real-time |
| **WithFormDynamic** | Trait untuk form survey dinamis berdasarkan konfigurasi |
| **FilterPanel** | Blade component reusable yang merender filter UI berdasarkan `filterFields()` config |
| **TableUserList** | Contoh implementasi tabel list yang menggunakan `WithCustomPagination` + `WithTableFilter` |
| **SidebarService** | Service class yang membangun menu sidebar berdasarkan config dan role user |
| **TableFilterService** | Service class yang menerapkan filter ke Eloquent query berdasarkan definisi |

### 4.3 Database

| Istilah | Definisi |
|---------|----------|
| **PostgreSQL** | RDBMS open-source yang digunakan sebagai database utama |
| **PostGIS** | Extension PostgreSQL untuk data geospasial |
| **JSONB** | Tipe data PostgreSQL untuk menyimpan JSON secara binary (performant) |
| **Materialized View (MV)** | View yang hasilnya disimpan secara fisik di disk untuk performa |
| **Index** | Struktur data untuk mempercepat pencarian (B-tree, GiST, GIN, BRIN) |
| **Partition** | Pembagian tabel besar menjadi bagian-bagian lebih kecil |
| **VACUUM** | Proses PostgreSQL untuk reclaim storage dari dead tuples |
| **Dead Tuples** | Row yang sudah dihapus/diupdate tapi belum di-vacuum |
| **ILIKE** | Operator PostgreSQL untuk pencarian case-insensitive |
| **PITR** | Point-in-Time Recovery — kemampuan restore database ke titik waktu tertentu |
| **WAL** | Write-Ahead Log — log transaksi PostgreSQL untuk durability dan recovery |

### 4.4 Infrastructure

| Istilah | Definisi |
|---------|----------|
| **Redis** | In-memory data store untuk cache, session, dan queue |
| **Nginx** | Web server dan reverse proxy yang digunakan di production |
| **Supervisor** | Process manager untuk mengelola queue workers |
| **Cron** | Scheduler OS-level untuk menjalankan tugas terjadwal |
| **SSL/TLS** | Protokol enkripsi untuk komunikasi HTTPS |
| **WAF** | Web Application Firewall — lapisan keamanan jaringan |
| **Fail2ban** | Tool untuk memblokir IP yang melakukan brute-force |
| **Rate Limiting** | Pembatasan jumlah request per waktu tertentu |

### 4.5 API & Authentication

| Istilah | Definisi |
|---------|----------|
| **Sanctum** | Package Laravel untuk API token authentication |
| **Fortify** | Package Laravel untuk authentication features (login, register, 2FA) |
| **Jetstream** | Package Laravel untuk scaffolding authentication UI |
| **2FA** | Two-Factor Authentication — lapisan keamanan tambahan saat login |
| **SSO** | Single Sign-On — mekanisme login terpusat Pemerintah Kota Pekanbaru |
| **OAuth 2.0** | Protokol autorisasi yang digunakan untuk SSO |
| **API Token** | Token yang digunakan untuk otentikasi API tanpa session |
| **CSRF** | Cross-Site Request Forgery — jenis serangan yang dilindungi oleh Laravel |
| **XSS** | Cross-Site Scripting — jenis serangan injeksi script |

---

## 5. Istilah Monitoring & Operations

| Istilah | Definisi |
|---------|----------|
| **Uptime** | Persentase waktu sistem tersedia dan berfungsi |
| **RTO** | Recovery Time Objective — target waktu maksimal pemulihan setelah kegagalan |
| **RPO** | Recovery Point Objective — target data loss maksimal yang diterima |
| **MTBF** | Mean Time Between Failures — rata-rata waktu antar kegagalan |
| **MTTR** | Mean Time To Recovery — rata-rata waktu pemulihan |
| **SLA** | Service Level Agreement — perjanjian tingkat layanan |
| **KPI** | Key Performance Indicator — indikator kinerja utama |
| **OKR** | Objectives & Key Results — framework pengukuran tujuan |
| **P50/P95/P99** | Persentil latensi (50%, 95%, 99%) — ukuran response time |
| **Queue Backlog** | Jumlah job yang menunggu diproses dalam antrian |
| **Failed Job** | Job di queue yang gagal dieksekusi setelah max attempts |
| **Health Check** | Pemeriksaan otomatis status kesehatan komponen sistem |
| **Alert Threshold** | Batas nilai metrik yang memicu notifikasi peringatan |
| **Audit Trail** | Rekaman kronologis semua aktivitas dalam sistem |
| **Data Breach** | Insiden kebocoran data ke pihak tidak berwenang |
| **Incident Response** | Prosedur penanganan saat terjadi insiden keamanan/operasional |
| **DR Drill** | Latihan simulasi disaster recovery |
| **Maintenance Window** | Jendela waktu terjadwal untuk pemeliharaan sistem |

---

## 6. Istilah UI/UX

| Istilah | Definisi |
|---------|----------|
| **NioIcon** | Icon library yang digunakan di SURVEYOR (prefix: `ni ni-*`) |
| **Bootstrap** | CSS framework yang digunakan untuk layout dan komponen UI |
| **Select2** | jQuery plugin untuk enhanced select dropdown |
| **SweetAlert2** | Library JavaScript untuk dialog/notification cantik |
| **Modal** | Dialog overlay yang muncul di atas konten utama |
| **Filter Panel** | Komponen UI yang menampilkan filter untuk tabel data |
| **Pagination** | Pembagian data ke halaman-halaman kecil |
| **Breadcrumb** | Navigasi hierarkis yang menunjukkan posisi halaman saat ini |
| **Sidebar** | Menu navigasi vertikal di sisi kiri halaman |
| **Counter Badge** | Indikator angka pada menu sidebar yang menunjukkan jumlah data |

---

## 7. Singkatan Umum

| Singkatan | Kepanjangan |
|-----------|-------------|
| API | Application Programming Interface |
| CRUD | Create, Read, Update, Delete |
| DB | Database |
| DDoS | Distributed Denial of Service |
| FK | Foreign Key |
| GUI | Graphical User Interface |
| HTTPS | Hypertext Transfer Protocol Secure |
| JSON | JavaScript Object Notation |
| MV | Materialized View |
| ORM | Object-Relational Mapping |
| PII | Personally Identifiable Information |
| PK | Primary Key |
| REST | Representational State Transfer |
| RBAC | Role-Based Access Control |
| SEO | Search Engine Optimization |
| SPA | Single Page Application |
| SQL | Structured Query Language |
| UI | User Interface |
| UX | User Experience |
| UU PDP | Undang-Undang Perlindungan Data Pribadi |
| VPS | Virtual Private Server |

---

> 📌 **Glosarium ini diperbarui setiap kali ada istilah baru yang diperkenalkan dalam sistem.**
