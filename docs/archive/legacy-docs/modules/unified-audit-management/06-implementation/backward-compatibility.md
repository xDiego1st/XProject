# Backward Compatibility & Safe Deprecation

> **Modul**: Unified Audit & User Activity Management  
> **Komitmen**: 100% Backward-Compatible, Zero Breaking Changes  

---

## 1. Jaminan Kompatibilitas Rute URL (Route Invariance)

Tidak ada rute URL audit lama yang diubah atau dihapus:

| Rute URL Lama | Nama Rute | Status Kompatibilitas |
|---|---|:---:|
| `/system/advanced-audit-trail` | `admin.system.audit-trail.index` | **Tetap Aktif 100%** (Ditambahkan tab baru) |
| `/system/security-center` | `admin.system.security.index` | **Tetap Aktif 100%** (Refactor data bersih) |
| `/system/iam/audit-logs` | `admin.iam.audit-logs.index` | **Tetap Aktif 100%** (Tidak ada perubahan rute) |
| `/system/paten/audit-trail` | `admin.paten.audit-trail` | **Tetap Aktif 100%** (Ditautkan ke menu) |
| `/system/audit/user-activity` | `admin.system.user-activity.index` | **Rute Baru** (Tidak bentrok dengan rute lain) |

Bookmark browser, dokumentasi lawas, dan riwayat navigasi administrator dijamin tidak akan mengalami `404 Not Found`.

---

## 2. Jaminan Kompatibilitas Trait `Auditable`

Trait `App\Traits\Auditable` digunakan oleh banyak model di aplikasi PATEN.
- **Tanda tangan method (`bootAuditable`, `auditEvent`) dipertahankan 100%**.
- Penambahan kolom `correlation_id` pada payload job bersifat opsional (*nullable*). Jika ada model yang tidak memiliki `correlation_id`, job tetap berjalan normal tanpa exception.

---

## 3. Deprecating `AuditLog` & `AuditTrailService`

1. **Anotasi Deprecation**:
   ```php
   namespace App\Models\System;

   /**
    * @deprecated Digantikan oleh UserActivityLog dan AdvancedAuditLog sejak Unified Audit PRD 2026.
    */
   class AuditLog extends Model { ... }
   ```
2. **Fallback Wrapper**:
   Jika masih ada kode pihak ketiga atau script lama yang memanggil `AuditTrailService::logCustomAction()`, method diarahkan untuk menulis ke `UserActivityLog`:
   ```php
   public static function logCustomAction(string $action, ?User $user = null, ...): void
   {
       UserActivityLogger::log(
           module: 'system',
           category: 'OPERATION',
           action: $action,
           description: "Custom action {$action} oleh " . ($user?->name ?? 'System')
       );
   }
   ```
   Langkah ini menjamin tidak ada script lama yang mengalami fatal error `undefined method`.
