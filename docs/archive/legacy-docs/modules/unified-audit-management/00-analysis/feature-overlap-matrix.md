# Feature Overlap Matrix & Ownership Analysis

> **Modul**: Unified Audit & User Activity Management  
> **Tujuan**: Memetakan kapabilitas audit lintas subsistem existing vs fitur baru, serta menetapkan single source of truth dan ownership setiap kapabilitas.

---

## 1. Matriks Komparasi Kapabilitas Lintas Modul

Keterangan Simbol:
- $\checkmark$ **Primary Owner** (Sumber data utama & pengelola kapabilitas).
- $\odot$ **Consumer / Mirror** (Hanya menampilkan / membaca data dari sumber lain).
- $\times$ **Duplicate / Redundant** (Pencatatan ganda atau tumpang tindih yang tidak efisien).
- $-$ **Not Applicable** (Tidak ada kapabilitas tersebut).
- $\bigstar$ **Target Baru (Proposed Ownership)**.

| Kapabilitas Sistem | Security Center (`security_events` / `ip_blacklists`) | Audit Trail Sistem (`advanced_audit_logs`) | IAM Audit (`iam_audit_logs`) | PATEN Audit (`paten_audit_logs`) | User Activity Log *(Proposed)* | Rekomendasi Ownership Final |
|---|:---:|:---:|:---:|:---:|:---:|---|
| **Login History (Success)** | $\times$ (duplikat event) | $-$ | $\checkmark$ (`iam_login_history`) | $-$ | $\odot$ (Stream) | **IAM / Auth Pipeline** (Disimpan sekali di `iam_login_history` / unified auth, diproyeksikan ke Security & User Activity) |
| **Logout History** | $\checkmark$ (`security_events`) | $-$ | $-$ | $-$ | $\odot$ (Stream) | **IAM / Auth Pipeline** |
| **Failed Login Attempts** | $\times$ (`security_events`) | $-$ | $\checkmark$ (`iam_login_history`) | $-$ | $\odot$ (Security tab) | **Security Center & IAM** (Tercatat 1 kali, pemicu auto-block IP) |
| **CRUD Activity (Model Data)** | $-$ | $\checkmark$ (`advanced_audit_logs`) | $-$ | $\odot$ (PATEN entities) | $\odot$ (Terkait User) | **Audit Trail Sistem (Advanced Audit)** |
| **Data Modification (Diff Before/After)** | $-$ | $\checkmark$ (Smart JSON Diff + GIN) | $\odot$ (JSON Payload) | $\odot$ (Old/New values) | $\odot$ (Link detail) | **Audit Trail Sistem (Advanced Audit)** |
| **Role & Permission Changes** | $-$ | $\odot$ (jika role di-update) | $\checkmark$ (`iam_audit_logs`) | $-$ | $\odot$ (Stream) | **IAM Audit Center** |
| **User Override / Deny Policies** | $-$ | $-$ | $\checkmark$ (`iam_audit_logs`) | $-$ | $\odot$ (Stream) | **IAM Audit Center** |
| **IP & User Agent Tracing** | $\checkmark$ | $\checkmark$ | $\checkmark$ | $\checkmark$ | $\bigstar$ | **Unified Request Context** (Standar wajib seluruh log) |
| **Device / OS / Geo-Location Tracing** | $-$ | $-$ | $\checkmark$ (`iam_login_history`) | $-$ | $\bigstar$ | **Unified Auth & Activity Engine** |
| **Session Tracking & Revocation** | $\checkmark$ (`sessions`) | $-$ | $\odot$ (revoked event) | $-$ | $\odot$ (status) | **Security Center & Sessions** |
| **Security Threats (Brute Force / Strike)** | $\checkmark$ (`ip_blacklists`) | $-$ | $-$ | $\odot$ (`SECURITY_DENIED`) | $\odot$ (Peringatan) | **Security Center & Threat Defense** |
| **Anomalous / Suspicious Activity** | $\checkmark$ (`security_events`) | $-$ | $-$ | $-$ | $\odot$ (Flag risiko) | **Security Center & Threat Defense** |
| **Sensitive Data Access (PII)** | $-$ | $-$ | $-$ | $\checkmark$ (`paten_audit_logs`) | $\odot$ (Audit akses) | **PATEN Governance / Unified Audit** |
| **Export / Download Events** | $-$ | $-$ | $-$ | $-$ | $\bigstar$ $\checkmark$ | **User Activity Log** (Kapabilitas baru) |
| **Page / Module Navigation (Audit Trail)** | $-$ | $-$ | $-$ | $-$ | $\bigstar$ $\checkmark$ | **User Activity Log** (Kapabilitas baru) |
| **Operational Workflow Actions (Verify, Sign, Approve)** | $-$ | $\odot$ (hanya status model) | $-$ | $\checkmark$ (bidang e-Surat) | $\bigstar$ $\checkmark$ (general) | **User Activity Log & PATEN Service** |
| **Cryptographic Hash Chaining** | $-$ | $\checkmark$ (SHA-256 chain) | $-$ | $\odot$ (App-level immutable) | $\odot$ (Integritas) | **Audit Trail Sistem (Advanced Audit)** |

---

## 2. Analisis Titik Temu (Overlap Points)

### 2.1 Overlap A: Jejak Autentikasi (Login, Failed, Logout)
- **Kondisi Saat Ini**:
  - `SecurityEvent::create(['event_type' => 'login_success'])` dipanggil oleh listener `LogSuccessfulLogin`.
  - `IamLoginHistory::create(['status' => 'success'])` dipanggil DUA KALI oleh listener di `AppServiceProvider.php`.
  - `SecurityEvent::create(['event_type' => 'login_failed'])` dipanggil oleh listener `LogFailedLogin`.
  - `IamLoginHistory::create(['status' => 'failed'])` dipanggil DUA KALI oleh listener di `AppServiceProvider.php`.
- **Dampak Negatif**:
  - 1 aktivitas login menghasilkan 3 baris database di 2 tabel berbeda.
  - Redundansi data sebesar 200%.
  - Administrator bingung saat menganalisis log login di tab `events` vs tab `login_logs` pada `SecurityCenter`.
- **Keputusan Arsitektur**:
  - **MERGE & CONSOLIDATE**: Hapus pendaftaran listener ganda di `AppServiceProvider.php`.
  - Tetapkan `iam_login_history` sebagai **tabel master untuk riwayat sesi autentikasi** karena memiliki metadata terlengkap (perangkat, browser, OS, session_id, failure_reason, location).
  - Biarkan `security_events` hanya mencatat **insiden keamanan murni** (misalnya `brute_force_blocked`, `rate_limit_exceeded`, `unauthorized_admin_access`, `suspicious_ip_detected`).
  - Hapus event `login_success` dan `login_failed` biasa dari `security_events` untuk mencegah duplicate write.

---

### 2.2 Overlap B: Mutasi Data Database vs Aktivitas Operasional
- **Kondisi Saat Ini**:
  - `AdvancedAuditLog` mencatat perubahan database yang dipicu oleh trait `Auditable`.
  - Contoh: Saat user memperbarui profil, trait mencatat `event_type = 'updated'`, `auditable_type = 'App\Models\User'`.
  - Namun, ketika user mengunduh laporan PDF permohonan, tidak ada data database yang berubah, sehingga aksi unduh tersebut **tidak tercatat sama sekali**.
- **Keputusan Arsitektur**:
  - **DIFFERENTIATE & INTEGRATE**:
    - `AdvancedAuditLog` (Pusat Audit Trail) tetap memegang tanggung jawab **Data Mutation Audit (CRUD level)** dengan verifikasi hash SHA-256 dan JSON diff.
    - `UserActivityLog` (Fitur Baru) memegang tanggung jawab **Operational & Behavioral User Journey (Action level)**: pencarian, ekspor data, unduhan file, akses dokumen sensitif, login, dan aksi operasional form.
    - Keduanya dihubungkan melalui `correlation_id` dan `user_id` sehingga administrator dapat melihat konteks utuh: *"User Budi membuka permohonan #123 (User Activity), lalu menyetujui dan mengubah statusnya (Advanced Audit Trail)"*.

---

### 2.3 Overlap C: Audit Kebijakan Akses (IAM) vs Audit Mutasi Database
- **Kondisi Saat Ini**:
  - `IamAuditLog` mencatat perubahan role, permission, feature flags, dan overrides via `IamAuditLogger::log()`.
  - Karena model `Role` dan `Permission` tidak dipasangi trait `Auditable`, tidak terjadi duplicate logging antara `iam_audit_logs` dan `advanced_audit_logs`.
  - Pada Module 37, tab IAM sudah disematkan di dalam `AdvancedAuditTrail` sebagai tab kedua (`tab=iam`), sedangkan menu `Audit Log IAM` di IAM Center tetap dipertahankan sebagai lensa khusus petugas IAM.
- **Keputusan Arsitektur**:
  - **KEEP & UNIFY**: Pertahankan arsitektur Module 37 yang sudah disetujui. `iam_audit_logs` tetap menjadi domain audit tata kelola identitas. Tab IAM di Pusat Audit Trail tetap berfungsi sebagai agregasi.

---

### 2.4 Overlap D: Audit Khusus Wilayah PATEN e-Surat (`paten_audit_logs`)
- **Kondisi Saat Ini**:
  - `paten_audit_logs` memiliki kolom spesifik pemerintahan daerah: `actor_unit_type` (KELURAHAN, KECAMATAN, KOTA) dan `actor_unit_id` sesuai regulasi Perwako 2026.
  - Model ini bersifat append-only dan tidak boleh dimodifikasi atau dihapus oleh aplikasi.
- **Keputusan Arsitektur**:
  - **KEEP & PROJECT**: Pertahankan tabel `paten_audit_logs` untuk kepatuhan hukum Perwako 2026. Sediakan tampilan atau tab terpadu di Pusat Audit Trail agar Super Admin tidak perlu membuka halaman tersembunyi `system/paten/audit-trail`.
