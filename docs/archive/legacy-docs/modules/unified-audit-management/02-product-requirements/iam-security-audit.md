# PRD — Log Audit Keamanan Otorisasi (IAM)

> **Modul**: Identity & Access Management (Modul 17) / Unified Audit Management  
> **Komponen Target**: `App\Livewire\System\Iam\IamAuditLogList`  
> **Tampilan Blade**: `resources/views/livewire/system/iam/iam-audit-log-list.blade.php`  
> **Rute**: `/system/iam/audit-logs` (`admin.iam.audit-logs.index`)  

---

## 1. Peran & Nilai Bisnis Log Audit IAM

Audit Keamanan IAM adalah instrumen pengawasan paling sensitif dalam arsitektur keamanan sistem. Halaman ini berfungsi sebagai **Security Blackbox** bagi seluruh aktivitas yang memodifikasi hak istimewa, struktur peran, izin akses, dan kebijakan keamanan.

### Mengapa Sangat Kritis?
- **Pencegahan Privilege Escalation**: Melacak setiap upaya administrator nakal atau akun terkompromi yang mencoba memberikan role Super-Admin atau izin sensitif secara diam-diam.
- **Transparansi Override Izin**: Mengetahui dengan pasti alasan mengapa seorang pengguna tertentu diberikan hak pengecualian (*Allow Override*) atau diblokir haknya (*Deny Override*).
- **Akuntabilitas Approval**: Merekam persetujuan atau penolakan pengajuan hak akses permohonan dinas (*Access Requests*).

---

## 2. Event yang Dicatat (IAM Event Scope)

| Kategori IAM | Event Key Kanonikal | Deskripsi Kejadian | Payload yang Direkam |
|---|---|---|---|
| **Manajemen Peran** | `iam.role.created`<br>`iam.role.updated`<br>`iam.role.deleted` | Penambahan, pengeditan, atau penghapusan role Spatie | Nama role, guard, role level, deskripsi |
| **Sinkronisasi Matriks Izin** | `iam.role.permission_synced` | Penambahan/pencabutan permission dari role tertentu | Daftar permission yang ditambah dan dicabut |
| **Pengecualian Pengguna (Override)** | `iam.user.override_added`<br>`iam.user.override_removed` | Pemberian izin spesifik langsung ke user (Allow / Deny) | ID User, Nama Permission, Tipe Override (`allow`/`deny`), Alasan |
| **Cakupan Wilayah (Data Scope)** | `iam.user.scope_granted`<br>`iam.user.scope_revoked` | Pembatasan akses user ke ID kelurahan/kecamatan tertentu | Key Scope (`kelurahan_id`/`kecamatan_id`), Value Scope |
| **Feature Flags** | `iam.feature_flag.toggled`<br>`iam.feature_flag.target_added` | Mengaktifkan/mematikan fitur secara global atau bersyarat | Key flag, status Boolean baru, target user/role |
| **Permohonan Akses (Access Request)** | `iam.access_request.approved`<br>`iam.access_request.rejected` | Persetujuan/penolakan tiket pengajuan izin staf | ID Request, Justifikasi pemohon, Catatan verifikator |
| **Sesi Darurat** | `iam.session.revoked_all` | Eksekusi force-logout massal seluruh pengguna aktif | Alasan darurat, total sesi yang diputus |

---

## 3. Spesifikasi UI/UX Acuan Standar

Halaman ini merupakan **patokan desain visual resmi** untuk seluruh modul audit:

1. **Header Hero Banner**:
   - Background gradient: `#0f172a` ke `#1e293b`.
   - Live badge: `<x-custom.badge.live-status color="rose" label="AUDIT TRAIL • IMMUTABLE SECURITY LOGS" />`.
   - Callout Link: Tombol rounded pill langsung ke `Pusat Audit Trail Sistem` dan `Role Matrix`.
2. **Top Metrics Cards**:
   - 4 Card dengan garis aksen warna (rose, emerald, amber, indigo).
   - Lingkaran icon bergradien 135° dengan bayangan elegan.
   - Angka metrik berukuran besar dengan badge deskriptif kecil di sampingnya.
3. **Data Table**:
   - Kolom No, Waktu & IP, Aktor (dengan avatar initial circle), Jenis Event (berkode warna), Target & Keterangan, Tombol Detail.
4. **Modal Detail Payload**:
   - Dua blok syntax viewer (`old_values` vs `new_values`) berlatar `#0f172a` dengan styling monospace dan indentasi rapi (`JSON_PRETTY_PRINT`).

---

## 4. Banner Integrasi Kontekstual

Untuk mencegah kebingungan pengguna seperti yang tercatat pada Module 37, halaman ini mempertahankan banner informasi:
> *"Halaman ini secara khusus mencatat riwayat tata kelola otorisasi dan hak akses pengguna. Untuk memeriksa jejak mutasi database (CRUD entitas) secara menyeluruh, kunjungi [Pusat Audit Trail Sistem]({{ route('admin.system.audit-trail.index') }})."*
