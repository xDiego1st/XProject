# Search & Filtering Engine Specification

> **Modul**: Unified Audit & User Activity Management  
> **Komponen**: `WithTableFilter`, `WithCustomPagination`, Livewire 3/4 Reactive Traits  

---

## 1. Spesifikasi Mesin Pencarian (Search Engine)

### 1.1 Karakteristik Input Pencarian
- **Debounce**: 300 milidetik (`wire:model.live.debounce.300ms="search"`) untuk mencegah lonjakan query saat pengguna sedang mengetik.
- **Pembersihan Input (Sanitization)**: String dipangkas dari whitespace (`trim()`) dan disanitasi dari karakter kontrol SQL wildcard yang berbahaya.
- **Pencarian Multi-Kolom Sekaligus**:
  Input tunggal pada search box mengevaluasi kondisi `OR` pada:
  1. `actor_name` (Pencarian nama aktor, case-insensitive `ILIKE`).
  2. `actor_role` (Pencarian peran, e.g. "CAMAT", "VERIFIKATOR").
  3. `action` / `event_category` (Pencarian kode aksi).
  4. `description` (Pencarian kata dalam uraian naratif).
  5. `target_name` (Pencarian nama objek atau pemohon yang disentuh).
  6. `ip_address` (Pencarian awalan IP atau segmen IP).
  7. `correlation_id` (Pencarian tepat berdasarkan UUID korelasi transaksi).

```php
// app/Livewire/System/Audit/UserActivityLogPage.php (Cuplikan Query Search)
if (! empty($this->search)) {
    $term = trim($this->search);
    $query->where(function ($q) use ($term) {
        $q->where('actor_name', 'ilike', "%{$term}%")
          ->orWhere('actor_role', 'ilike', "%{$term}%")
          ->orWhere('action', 'ilike', "%{$term}%")
          ->orWhere('description', 'ilike', "%{$term}%")
          ->orWhere('target_name', 'ilike', "%{$term}%")
          ->orWhere('ip_address', 'like', "%{$term}%");

        // Jika input berupa format valid UUID, cari di correlation_id
        if (Str::isUuid($term)) {
            $q->orWhere('correlation_id', $term);
        }
    });
}
```

---

## 2. Panel Filter Terpadu (Structured Filter Panel)

Panel filter memanfaatkan komponen baku `<x-custom.table.filter-panel>` yang tersembunyi secara default dan dapat dibuka dengan tombol toggle filter (`showFilters = !showFilters`):

| Nama Filter | Tipe Input | Pilihan / Sumber Data | Logika Query Backend |
|---|---|---|---|
| **Rentang Tanggal** | Date Range Preset / Custom | `Hari Ini`, `Kemarin`, `7 Hari Terakhir`, `Bulan Ini`, `Custom Range` | `whereBetween('created_at', [$start, $end])` |
| **Aktor Pengguna** | Autocomplete / Select | Daftar pengguna aktif (`User::select('id', 'name')`) | `where('user_id', $val)` |
| **Peran Aktor (Role)** | Select Dropdown | 7 Peran Resmi (`SUPER-ADMIN`, `CAMAT`, dll.) | `where('actor_role', $val)` |
| **Modul Aplikasi** | Select Dropdown | `e-surat`, `iam`, `master-data`, `system`, `auth` | `where('module', $val)` |
| **Kategori Event** | Select Dropdown | `AUTHENTICATION`, `OPERATION`, `DATA_EXPORT`, dll. | `where('event_category', $val)` |
| **Status Eksekusi** | Select Dropdown | `Semua`, `SUCCESS`, `FAILED`, `BLOCKED`, `WARNING` | `where('status', $val)` |
| **Tingkat Risiko** | Select Dropdown | `Semua`, `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` | `where('risk_level', $val)` |
| **Alamat IP** | Text Input | Input string IP (e.g. `180.252.164.22`) | `where('ip_address', 'like', "{$val}%")` |

---

## 3. Sinkronisasi URL (State Persistence via Query String)

Seluruh parameter filter, pencarian, dan nomor halaman disinkronkan ke URL browser menggunakan atribut Livewire `#[Url]`:

```
https://paten.pekanbaru.go.id/system/audit/user-activity?page=2&search=budi&category=OPERATION&risk=HIGH
```

### Keuntungan:
1. **Bookmarkable**: Admin dapat menyimpan bookmark URL untuk audit khusus (misal bookmark untuk seluruh aksi berisiko `CRITICAL` bulan ini).
2. **Shareable**: Tautan dapat dikirimkan kepada tim investigasi dan membuka hasil filter yang sama persis.
3. **Browser History**: Pengguna dapat menggunakan tombol Back/Forward browser tanpa kehilangan status filter.

---

## 4. Optimalisasi Performa & Indeks Basis Data

Untuk mencegah perlambatan *Full Table Scan* pada jutaan baris:
1. **Index Komposit B-Tree**: Seluruh filter utama dipasangkan dengan indeks terurut waktu (`idx_ual_user_time`, `idx_ual_category_time`, `idx_ual_module_time`).
2. **Partial Index untuk Event Berisiko**:
   ```sql
   CREATE INDEX idx_ual_risk_level ON user_activity_logs (risk_level) 
   WHERE risk_level IN ('HIGH', 'CRITICAL');
   ```
   Indeks parsial ini hanya memakan ruang disk yang sangat kecil karena hanya mengindeks sebagian kecil baris berisiko tinggi, namun membuat query filter risiko instan ($< 1\text{ ms}$).
