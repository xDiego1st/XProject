# Entity Relationships & Relational Integrity

> **Modul**: Unified Audit & User Activity Management  
> **Integritas Relasional**: `ON DELETE SET NULL`, Snapshot Identity Preservation  

---

## 1. Perlindungan Integritas Aktor (Actor Identity Preservation)

Salah satu kelemahan fatal sistem logging konvensional adalah hilangnya jejak audit ketika sebuah akun pengguna dihapus dari sistem (`CASCADE DELETE`).

Pada arsitektur Unified Audit Management PATEN:
1. **Foreign Key `ON DELETE SET NULL`**:
   Semua tabel audit (`user_activity_logs`, `advanced_audit_logs`, `iam_audit_logs`, `iam_login_history`, `security_events`) menggunakan foreign key:
   ```sql
   FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
   ```
2. **Snapshot Identity Preservation**:
   Tabel audit menyimpan snapshot nilai teks saat transaksi berlangsung:
   - `actor_name` (e.g. "Budi Santoso")
   - `actor_role` (e.g. "VERIFIKATOR-KECAMATAN")
   - `actor_unit_type` (e.g. "KECAMATAN")
   - `actor_unit_id` (e.g. 3)

Dengan demikian, jika akun user ID #5 dihapus secara administratif di kemudian hari, nilai `user_id` menjadi `NULL`, namun **seluruh riwayat audit tetap menampilkan "Budi Santoso (VERIFIKATOR-KECAMATAN)"** secara utuh dan tidak hilang.

---

## 2. Hubungan Polimorfik Target (Polymorphic Target Relationships)

Aktivitas pengguna dapat berinteraksi dengan berbagai model bisnis:

```
user_activity_logs.target_type  <──> App\Models\Paten\PatenLetterSubmission
user_activity_logs.target_type  <──> App\Models\User
user_activity_logs.target_type  <──> App\Models\Paten\PatenServiceCatalog
user_activity_logs.target_type  <──> App\Models\LetterFormat
```

Pada model Eloquent `UserActivityLog`:
```php
public function target(): MorphTo
{
    return $this->morphTo(__FUNCTION__, 'target_type', 'target_id');
}
```

Jika model target terhapus dari basis data, sistem tidak memunculkan runtime error karena atribut `target_name` sudah menyimpan nama snapshot objek tersebut (misal: `"Surat Keterangan Usaha Ny. Aminah"`).

---

## 3. Relasi Silang Korelasi (Cross-Table Correlation Architecture)

Meskipun tabel penyimpanan terbagi berdasarkan spesialisasi domain, seluruh entitas terikat dalam satu jaring relasi logis via `correlation_id`:

```
                           ┌────────────────────────┐
                           │    HTTP REQUEST        │
                           │ correlation_id = UUID  │
                           └───────────┬────────────┘
                                       │
            ┌──────────────────────────┼──────────────────────────┐
            ▼                          ▼                          ▼
┌───────────────────────┐  ┌───────────────────────┐  ┌───────────────────────┐
│  user_activity_logs   │  │  advanced_audit_logs  │  │  paten_audit_logs     │
│ action: VERIFY_LETTER │  │ event: updated (DB)   │  │ event: PII_ACCESS     │
│ correlation_id: UUID  │  │ correlation_id: UUID  │  │ (Linked via Actor/Time)│
└───────────────────────┘  └───────────────────────┘  └───────────────────────┘
```

Administrator dapat melakukan query relasi korelasi secara instan:
```sql
SELECT 
    ual.action, ual.actor_name, ual.status,
    aal.auditable_type, aal.changed_columns
FROM user_activity_logs ual
LEFT JOIN advanced_audit_logs aal ON aal.correlation_id = ual.correlation_id
WHERE ual.correlation_id = '018c2b74-8d9e-71a0-9c12-426614174000';
```
Hasil query ini merekonstruksi kejadian dari sudut pandang aksi pengguna sekaligus sudut pandang mutasi baris database yang terdampak.
