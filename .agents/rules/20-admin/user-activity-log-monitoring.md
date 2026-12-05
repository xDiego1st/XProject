---
name: user-activity-log-monitoring
description: "Universal User Activity Log (Log Aktivitas Pengguna) monitoring standard. Guarantees zero-drop immediate audit recording for all user and admin actions (verification, approval, rejection, revision, SOP updates, and sensitive PII access) via Observers and Trait."
---

# Standarisasi Pemantauan Log Aktivitas Pengguna (User Activity Log)

Dokumen ini merupakan aturan baku arsitektur keamanan dan audit trail pada aplikasi **PATEN / SELARAS Pekanbaru** guna menjamin seluruh aktivitas dan tindakan yang dilakukan oleh pengguna (termasuk **SUPER-ADMIN**, **Lurah**, **Camat**, **Verifikator**, **Petugas Loket**, dan **Warga Pemohon**) terekam secara otomatis, transparan, dan tidak dapat dimanipulasi (*tamper-evident*) ke dalam tabel `user_activity_logs`.

---

## 1. Prinsip Utama: Zero-Drop Immediate Monitoring

1. **Perekaman Langsung & Instan (Zero-Drop Guarantee)**:
   - Pencatatan log aktivitas pengguna tidak boleh bergantung mutlak pada *background queue daemon* yang berpotensi tidak aktif di lingkungan lokal maupun staging.
   - Pemanggilan `UserActivityLogger::log()` menyimpan data secara langsung dan aman ke tabel `user_activity_logs` sehingga aktivitas **seketika tampil** saat pengguna membuka halaman **Log Aktivitas Pengguna** (`/system/users/activity-log` atau tab *Log Aktivitas Pengguna* pada Pusat Audit).
2. **Korelasi Terpadu & Pelindungan Aktor**:
   - Setiap entri log wajib membawa `correlation_id` (UUID), `session_id`, `actor_name`, `actor_role`, dan detail jaringan klien (`ip_address`, `user_agent`, `device_type`, `browser`, `os`).
   - Apabila ID aktor berasal dari akun dummy atau terhapus, foreign key `user_id` wajib ditangani secara aman (*null-safe fallback*) tanpa menyebabkan kegagalan database (*anti foreign-key violation*).
3. **Penyensoran Otomatis Data Sensitif (UU PDP)**:
   - Seluruh payload metadata wajib melalui `UserActivityLogger::sanitize()` untuk menyamarkan kata sandi, token otentikasi, kode rahasia, serta masking 6 digit tengah NIK kependudukan (`147108******0001`).

---

## 2. Mekanisme Perekaman Otomatis (Automated Observers)

Aktivitas sistem e-Surat dimonitor secara otomatis di tingkat daur hidup data (*model lifecycle*) tanpa mewajibkan penulisan kode berulang di setiap controller:

### A. `PatenRequestStatusLogObserver` (Workflow Transition Monitor)
Setiap mutasi status alur permohonan surat secara otomatis memicu pembuatan `UserActivityLog` dengan taksonomi baku:

| Kondisi Aksi / Status | Kategori Audit | Nama Aksi | Tingkat Risiko | Deskripsi Manusiawi Baku |
| :--- | :--- | :--- | :--- | :--- |
| `ADMINISTRATIVE_VERIFICATION_APPROVED`, `VERIFIED` | `VERIFICATION` | `VERIFY_REQUEST` | `MEDIUM` | Pengguna ({role}) memverifikasi berkas permohonan {reg_no} ({layanan}): status diubah dari {from} ke {to}. |
| `REQUEST_REVISION`, `KELURAHAN_REVISION_REQUESTED` | `REVISION` | `REQUEST_REVISION` | `MEDIUM` | Pengguna ({role}) meminta perbaikan/revisi berkas permohonan {reg_no}. |
| `REJECTED`, `ADMINISTRATIVE_REJECTED` | `REJECTION` | `REJECT_REQUEST` | `HIGH` | Pengguna ({role}) menolak permohonan surat {reg_no}. |
| `KELURAHAN_DOCUMENT_ISSUED`, `KECAMATAN_FINAL_ISSUED`, `APPROVED` | `APPROVAL` | `APPROVE_AND_ISSUE` | `HIGH` | Pengguna ({role}) menyetujui dan mengesahkan dokumen permohonan surat {reg_no}. |
| `SUBMITTED`, `ONLINE_SUBMITTED`, `OFFLINE_REGISTERED` | `SUBMISSION` | `SUBMIT_REQUEST` | `LOW` | Pendaftaran permohonan surat {reg_no} ({layanan}) berhasil dicatat di sistem. |
| Perubahan Alur SOP Layanan | `OPERATION` | `UPDATE_STATUS` | `MEDIUM` | Pembaruan status alur SOP permohonan {reg_no} menjadi {to}. |

### B. `PatenLetterRequestObserver` (Life Cycle Permohonan)
- `created`: Mencatat pendaftaran permohonan baru (`SUBMISSION / REGISTER_LETTER_REQUEST`).
- `deleted` / `forceDeleted`: Mencatat penghapusan berkas permohonan (`SECURITY / DELETE_LETTER_REQUEST`, risk: `HIGH`/`CRITICAL`).
- `restored`: Mencatat pemulihan berkas permohonan yang sempat terhapus.

### C. `PatenIssuedDocumentObserver` (Penerbitan Dokumen Resmi TTE)
- `created`: Mencatat penerbitan naskah resmi ber-TTE (`DOCUMENT_ISSUANCE / ISSUE_OFFICIAL_DOCUMENT`, risk: `HIGH`).

---

## 3. Perekaman Akses Pemeriksaan Berkas & PII Warga (`SENSITIVE_ACCESS`)

Sesuai ketentuan UU Pelindungan Data Pribadi (UU PDP), pembukaan dan pemeriksaan dokumen kependudukan (KTP, KK, data permohonan) oleh petugas verifikator atau admin **WAJIB dicatat sebagai jejak audit akses**:

```php
// Pada mount() halaman detail permohonan atau workspace verifikasi
UserActivityLogger::logSensitiveAccess(
    description: "Pengguna ({$role}) membuka dan memeriksa rincian data pemohon serta berkas persyaratan permohonan {$request->registration_number}.",
    target: $request,
    metadata: [
        'registration_number' => $request->registration_number,
        'service_name' => $request->serviceCatalog?->name,
    ],
    actor: $user
);
```

---

## 4. Penggunaan Trait `RecordsUserActivity`

Untuk controller, aksi mandiri, atau model baru yang memerlukan audit manual, gunakan trait `App\Traits\Audit\RecordsUserActivity`:

```php
use App\Traits\Audit\RecordsUserActivity;

class VerificationHandler
{
    use RecordsUserActivity;

    public function process(PatenLetterRequest $request)
    {
        // Shortcut helper audit
        $this->recordVerification('CUSTOM_VERIFY', 'Keterangan verifikasi khusus...', $request);
    }
}
```

---

## 5. Antarmuka Pemantauan & Hak Akses
1. **Halaman Log Aktivitas Pengguna (`/system/users/activity-log`)**:
   - Menampilkan tabel interaktif seluruh riwayat aksi dengan filter modul, kategori, rentang tanggal, pencarian teks, dan modal rincian JSON metadata.
   - Pengguna dengan peran `SUPER-ADMIN` atau `ADMINISTRATOR` dapat memantau aktivitas seluruh pengguna sistem.
   - Pengguna biasa hanya diizinkan melihat riwayat aktivitas akun miliknya sendiri.
