# Audit Log Integrity & Anti-Tampering Safeguards

> **Modul**: Unified Audit & User Activity Management  
> **Standar Integritas**: Append-Only Model Hooks, Database REVOKE Permissions, SHA-256 Chain  

---

## 1. Penegakan Append-Only pada Level Kode (Eloquent Boot Guard)

Mengikuti standar keamanan ketat yang telah diterapkan pada `PatenAuditLog`, model baru `UserActivityLog` dan `AdvancedAuditLog` menerapkan larangan mutasi dan penghapusan melalui Eloquent lifecycle events:

```php
// app/Models/System/UserActivityLog.php
protected static function booted(): void
{
    static::updating(function () {
        throw new \RuntimeException('UserActivityLog records are append-only and cannot be modified under any circumstances.');
    });

    static::deleting(function () {
        throw new \RuntimeException('UserActivityLog records are tamper-evident and cannot be deleted via the application layer.');
    });
}
```

### Dampak:
Bahkan jika seorang programmer atau attacker mencoba mengeksekusi `$log->update(['status' => 'SUCCESS'])` atau `$log->delete()` melalui kode aplikasi atau controller, eksekusi akan langsung dihentikan oleh runtime exception.

---

## 2. Penegakan Hak Akses Basis Data (PostgreSQL Grants & Revokes)

Pada level server basis data, user koneksi aplikasi Laravel (`paten_app`) sebaiknya dibatasi hak aksesnya terhadap tabel-tabel audit:

```sql
-- Cabut izin UPDATE dan DELETE dari tabel audit
REVOKE UPDATE, DELETE ON user_activity_logs FROM paten_app;
REVOKE UPDATE, DELETE ON advanced_audit_logs FROM paten_app;
REVOKE UPDATE, DELETE ON paten_audit_logs FROM paten_app;
REVOKE UPDATE, DELETE ON iam_audit_logs FROM paten_app;

-- Hanya izinkan SELECT dan INSERT
GRANT SELECT, INSERT ON user_activity_logs TO paten_app;
GRANT SELECT, INSERT ON advanced_audit_logs TO paten_app;
GRANT SELECT, INSERT ON paten_audit_logs TO paten_app;
GRANT SELECT, INSERT ON iam_audit_logs TO paten_app;
```

---

## 3. Transparansi Immutability (Kejujuran Arsitektural)

Sesuai instruksi master prompt:
> *"Jangan mengklaim audit log sepenuhnya immutable apabila database administrator masih dapat memodifikasi data tanpa mekanisme deteksi."*

Sistem PATEN mengakui bahwa seorang **Super-User PostgreSQL (DBA / `postgres` role)** pada server fisik secara teknis memiliki kemampuan mengubah baris data secara langsung.

Oleh karena itu, sistem tidak mengandalkan klaim *"pasti tidak bisa diubah"*, melainkan menerapkan **Mekanisme Deteksi Manipulasi (Tamper-Evident)**:
1. **Rantai Kriptografis SHA-256**: Setiap baris mengunci baris sebelumnya. Jika DBA mengubah 1 karakter pada baris lama, tanda tangan baris tersebut dan seluruh baris sesudahnya akan menjadi tidak valid (*chain corruption*).
2. **Penyimpanan Hash Off-Site / Cloud Replication**: Salinan hash harian dikirimkan ke storage eksternal yang tidak dapat diakses oleh DBA lokal, sehingga setiap manipulasi data historis dapat dibuktikan secara forensik di hadapan hukum.

---

## 4. Mengawasi Para Pengawas (Audit the Auditors)

Siapa yang mengawasi Super-Admin?
- Setiap kali Super-Admin membuka menu audit, menjalankan pencarian, membuka detail record, mengekspor laporan, atau menjalankan verifikasi hash:
- **Aksi tersebut secara otomatis dicatat ke dalam log aktivitas** dengan aktor `SUPER-ADMIN`, kategori `ADMINISTRATIVE`, dan tingkat risiko `HIGH`.
- Tidak ada aktivitas administratif di dalam modul audit yang dapat berjalan tanpa meninggalkan jejak (*Zero Stealth Actions*).
