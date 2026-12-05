# Event Taxonomy & Canonical Classification

> **Modul**: Unified Audit & User Activity Management  
> **Konvensi**: Dotted Namespace Notation (`<module>.<category>.<action>`)  

---

## 1. Skema Taksonomi Kanonikal

Untuk memastikan konsistensi pencatatan di seluruh aplikasi tanpa inkonsistensi string penamaan, sistem menetapkan taksonomi event 3 tingkat:
$$\text{Event Key} = \text{module} \mathbin{.} \text{category} \mathbin{.} \text{action}$$

Contoh:
- `auth.session.login_success`
- `esurat.submission.verify_approved`
- `iam.policy.role_permission_synced`
- `security.firewall.ip_auto_blocked`
- `system.maintenance.backup_initiated`

---

## 2. Kategori Event & Level Risiko (Risk Level Matrix)

| Kategori Utama | Kode Kategori | Deskripsi | Default Risk Level | Default Severity |
|---|---|---|:---:|:---:|
| **Autentikasi & Sesi** | `AUTHENTICATION` | Kejadian seputar siklus sesi pengguna (masuk, keluar, gagal) | `LOW` / `MEDIUM` | `INFO` / `WARNING` |
| **Navigasi & Akses Halaman** | `NAVIGATION` | Pengguna membuka modul atau melihat ringkasan data | `LOW` | `INFO` |
| **Aktivitas Operasional** | `OPERATION` | Verifikasi berkas, persetujuan surat, penolakan, penandatanganan | `MEDIUM` | `INFO` |
| **Mutasi Record Database** | `DATA_MUTATION` | Operasi Eloquent CRUD (Create, Update, Delete, Restore) | `MEDIUM` / `HIGH` | `NOTICE` |
| **Ekspor & Unduh Berkas** | `DATA_EXPORT` | Ekspor rekap data ke Excel/CSV/PDF, pencetakan berkas | `HIGH` | `NOTICE` |
| **Akses Data Sensitif (PII)** | `SENSITIVE_ACCESS`| Membuka NIK, KTP, KK, data privasi pemohon (UU PDP) | `HIGH` | `WARNING` |
| **Tata Kelola IAM** | `IAM_GOVERNANCE` | Modifikasi role, permission, deny override, feature flags | `HIGH` / `CRITICAL`| `WARNING` |
| **Kejadian Keamanan** | `SECURITY_THREAT` | Brute force, unauthorized route access, firewall block | `CRITICAL` | `DANGER` |

---

## 3. Kamus Event Lengkap (Event Dictionary)

### 3.1 Domain: Autentikasi (`auth.*`)

| Event Key | Label Tampilan | Tingkat Risiko | Deskripsi |
|---|---|:---:|---|
| `auth.session.login_success` | Login Berhasil | `LOW` | Pengguna berhasil masuk ke sistem melalui kredensial sah. |
| `auth.session.login_failed` | Login Gagal | `MEDIUM` | Percobaan masuk gagal (password salah atau user tidak terdaftar). |
| `auth.session.logout` | Logout | `LOW` | Pengguna mengakhiri sesi aktif secara normal. |
| `auth.session.force_terminated` | Sesi Dihentikan Paksa | `HIGH` | Sesi pengguna diputus paksa oleh administrator atau sistem. |
| `auth.password.changed` | Password Diubah | `MEDIUM` | Pengguna memperbarui kata sandi melalui menu profil. |
| `auth.2fa.verified` | 2FA Terverifikasi | `LOW` | Tantangan otentikasi dua faktor berhasil diselesaikan. |

---

### 3.2 Domain: e-Surat & Layanan PATEN (`esurat.*`)

| Event Key | Label Tampilan | Tingkat Risiko | Deskripsi |
|---|---|:---:|---|
| `esurat.catalog.viewed` | Lihat Katalog Layanan | `LOW` | Pengguna atau pemohon melihat rincian SOP layanan. |
| `esurat.submission.created` | Pengajuan Permohonan | `LOW` | Pemohon/operator loket mengirimkan pendaftaran surat baru. |
| `esurat.submission.verified` | Verifikasi Berkas Disetujui | `MEDIUM` | Petugas verifikator menyetujui kelengkapan berkas pemohon. |
| `esurat.submission.rejected` | Verifikasi Ditolak | `MEDIUM` | Petugas mengembalikan permohonan dengan catatan perbaikan. |
| `esurat.signing.tte_completed` | TTE Surat Ditandatangani | `HIGH` | Camat/Lurah menandatangani dokumen secara elektronik. |
| `esurat.document.revoked` | Dokumen Dibatalkan | `CRITICAL` | Pembatalan surat dinas resmi karena kekeliruan atau pelanggaran. |
| `esurat.pii.accessed` | Akses Data Pribadi (PII) | `HIGH` | Petugas membuka dokumen sensitif NIK/KTP (Pasal 48 Perwako). |
| `esurat.export.excel` | Ekspor Rekap Permohonan | `HIGH` | Pengunduhan data rekapitulasi surat ke berkas spreadsheet. |

---

### 3.3 Domain: Tata Kelola IAM (`iam.*`)

| Event Key | Label Tampilan | Tingkat Risiko | Deskripsi |
|---|---|:---:|---|
| `iam.role.created` | Peran Baru Dibuat | `HIGH` | Administrator menambahkan peran otorisasi baru ke sistem. |
| `iam.role.updated` | Peran Diperbarui | `HIGH` | Pengubahan deskripsi atau atribut peran otorisasi. |
| `iam.role.deleted` | Peran Dihapus | `CRITICAL` | Penghapusan peran dari database. |
| `iam.permission.synced` | Matriks Izin Disinkronkan | `CRITICAL` | Penyesuaian hak akses permission pada suatu peran. |
| `iam.override.granted` | Pengecualian Izin Diberikan | `CRITICAL` | Pemberian izin khusus (override allow) pada individu pengguna. |
| `iam.override.denied` | Blokir Izin Pengguna (Deny) | `CRITICAL` | Penerapan isolasi izin khusus (deny override) pada pengguna. |
| `iam.scope.updated` | Cakupan Wilayah Diubah | `HIGH` | Penyesuaian data scope kelurahan/kecamatan pada staf. |
| `iam.feature_flag.toggled` | Feature Flag Diubah | `HIGH` | Pengaktifan atau penonaktifan modul fungsional via toggle. |

---

### 3.4 Domain: Keamanan & Pertahanan Sistem (`security.*`)

| Event Key | Label Tampilan | Tingkat Risiko | Deskripsi |
|---|---|:---:|---|
| `security.firewall.brute_force_blocked`| IP Diblokir (Brute Force) | `CRITICAL` | Sistem memblokir IP secara otomatis setelah 5 kegagalan login. |
| `security.firewall.manual_ip_block` | IP Diblokir Manual | `HIGH` | Administrator memblokir alamat IP tertentu melalui Security Center. |
| `security.firewall.manual_ip_unblock` | IP Dibuka Blokirnya | `MEDIUM` | Administrator menghapus IP dari daftar cekal. |
| `security.access.unauthorized_route` | Percobaan Akses Tanpa Izin | `HIGH` | Pengguna mencoba membuka endpoint URL yang tidak diizinkan. |
| `security.tamper.hash_mismatch` | Peringatan Manipulasi Data | `CRITICAL` | Verifikasi mendeteksi inkonsistensi tanda tangan hash SHA-256. |
