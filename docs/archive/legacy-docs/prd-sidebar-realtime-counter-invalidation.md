# Product Requirement Document (PRD): Real-Time Sidebar Counter Invalidation & High-Performance Matrix Architecture

**Sistem:** SELARAS (Sistem Elektronik Layanan Air Limbah Domestik Terpadu Pekanbaru)  
**Versi Dokumen:** 1.0  
**Tanggal Efektif:** 4 November 2026  
**Status:** IMPLEMENTED & LOCKED  

---

## 1. Executive Summary & Problem Statement

### 1.1 Permasalahan (Root Cause)
Pada navigasi sidebar portal Admin UPT PAL dan Super-Admin, terdapat badge penghitung dinamis (*counter badges*) pada kategori layanan (contoh: "Pengajuan Layanan Perpipaan" = 18, "Pengajuan Layanan Non-Perpipaan" = 12, dan child status "Semua Pengajuan", "Menunggu Verifikasi", dll).

Saat administrator melakukan tindakan penghapusan data pengajuan pada tabel (`SubmissionIndex`), baik melalui menu aksi tabel (*Pindahkan ke Sampah*, *Hapus Permanen*) maupun aksi massal (*Bulk Delete*):
1. **Cache Matrix Tidak Dikosongkan**: Data counter di-cache menggunakan kunci `sidebar_submissions_counter_matrix_v1` (TTL 30 detik). Tanpa pembersihan cache, query agregasi tetap mengembalikan nilai lama.
2. **Tidak Ada Disparitas Event ke Komponen Sidebar**: Sidebar dibungkus dalam persistensi Alpine.js (`x-persist="sidebar"`). Komponen `SidebarCounterBadge` adalah komponen Livewire independen terpisah dari `SubmissionIndex`. Karena `SubmissionIndex::deleteSubmission()` tidak mendispatch event Livewire ke browser, komponen badge tidak pernah dipicu untuk re-render.
3. **Sidebar Menampilkan Angka Usang**: Angka pada sidebar tetap menampilkan "18" meskipun data di tabel telah dihapus.

---

## 2. Arsitektur Solusi & Alur Kerja Sistem

Untuk menjamin angka counter sidebar selalu akurat secara real-time **tanpa mengorbankan performa database (Zero N+1 Query & Zero UI Lag)**, diterapkan arsitektur dual-layer: **Optimistic UI (Client-Side 0ms)** dipadukan dengan **Single Aggregated SQL Matrix Reconciliation (Server-Side)**.

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrator
    participant Browser as Client UI (Alpine.js)
    participant Livewire as Livewire (SubmissionIndex)
    participant DB as PostgreSQL Database
    participant Cache as Redis / Memory Cache
    participant Badge as SidebarCounterBadge

    Admin->>Browser: Klik "Hapus Pengajuan" & Konfirmasi SweetAlert
    Browser->>Browser: Dispatch CustomEvent('decrement-sidebar-counter') [0ms Instant UI]
    Browser->>Livewire: $wire.deleteSubmission(submissionId)
    Livewire->>DB: Soft Delete (deleted_at = NOW())
    Note over DB,Cache: Eloquent Model Booted & Observer Hook Triggered
    Livewire->>Cache: SubmissionSidebarRegistry::clearCounterCache()
    Livewire-->>Browser: Dispatch event 'refresh-sidebar-counters'
    Browser->>Badge: #[On('refresh-sidebar-counters')] refreshCounter()
    Badge->>DB: 1 Query Agregasi: SELECT service_id, status_key, COUNT(*) GROUP BY ...
    Badge->>Cache: Simpan matriks baru ke cache (TTL 30s)
    Badge-->>Browser: Rekonsiliasi akurat DOM Counter Badge (Nilai Definitif)
```

---

## 3. Spesifikasi Teknis Implementasi

### 3.1 Server-Side Performance: Single Aggregated SQL Matrix
Untuk mencegah puluhan query individual dari setiap item menu sidebar, perhitungan counter dilakukan secara global melalui 1 query SQL tunggal:

```sql
SELECT service_id, UPPER(TRIM(status_key)) as status_key, COUNT(*) as total
FROM lltt_submissions
WHERE deleted_at IS NULL
GROUP BY service_id, UPPER(TRIM(status_key));
```

- **Kecepatan**: ~2-4 milidetik di PostgreSQL berkat indeks `status_key`, `service_id`, dan `deleted_at`.
- **Memory Mapping**: Hasil query dipetakan dalam 1 array terstruktur:
  - `$matrix['services'][$serviceId]` -> Total pengajuan per layanan.
  - `$matrix['statuses']["{$serviceId}:{$status}"]` -> Total per status per layanan.
  - `$matrix['categories'][$categoryKey]` -> Total per kategori (Perpipaan vs Non-Perpipaan).
  - `$matrix['global']` -> Total pengajuan aktif di seluruh sistem.
- **O(1) Resolution**: Setiap badge pada sidebar mengambil nilainya dari memori tanpa menyentuh database berulang kali.

### 3.2 Invalidation Protocol (Double-Safety Barrier)
Cache matrix counter (`sidebar_submissions_counter_matrix_v1`) dijamin dibersihkan pada SEMUA jalur mutasi data:

1. **Model Booted Lifecycle (`App\Models\LlttSubmission`)**:
   - `static::created`: Menghapus cache saat pengajuan baru dibuat.
   - `static::updated`: Menghapus cache jika `status_key`, `service_id`, atau `deleted_at` berubah.
   - `static::deleted`: Menghapus cache saat soft delete.
   - `static::restored`: Menghapus cache saat data dipulihkan dari sampah.
   - `static::forceDeleted`: Menghapus cache saat penghapusan permanen.
2. **Model Observer (`App\Observers\LlttSubmissionObserver`)**:
   - Menghubungkan seluruh lifecycle hook (`created`, `updated`, `deleted`, `restored`, `forceDeleted`) ke `SubmissionSidebarRegistry::clearCounterCache()`.
3. **Livewire Component Actions**:
   - `SubmissionIndex::deleteSubmission(id)`
   - `SubmissionIndex::restoreSubmission(id)`
   - `SubmissionIndex::forceDeleteSubmission(id)`
   - `WithBulkAction::bulkActionHandle(data)`
   - `WithJobProgress::clearJobProgress()`
   - `SubmissionDetail::verifySubmission()`, `rejectSubmission()`, `rejectByKepalaUpt()`.

### 3.3 Client-Side Optimistic Responsiveness (0ms Latency)
Pada `resources/views/partials/sidebar-counter-badge.blade.php`:
- Menggunakan Alpine.js reactive state:
  ```html
  <div class="sidebar-counter-wrapper"
       x-data="{
           serverCount: {{ $currentCount }},
           localDelta: 0,
           get displayCount() {
               return Math.max(0, this.serverCount + this.localDelta);
           }
       }"
       @decrement-sidebar-counter.window="... localDelta--; ..."
       @refresh-sidebar-counters.window="localDelta = 0"
  >
      <span class="nk-menu-badge" x-text="displayCount">{{ $currentCount }}</span>
  </div>
  ```
- Saat tombol hapus dikonfirmasi, browser langsung mengurangi angka di sidebar secara visual (0ms) sebelum request HTTP kembali.
- Ketika respons Livewire kembali, event `refresh-sidebar-counters` mereset `localDelta` dan merekonsiliasi angka definitif dari server.

---

## 4. Pengujian & Verifikasi Kualitas

Sistem diverifikasi menggunakan unit & feature testing terotomasi:
- `Tests\Feature\Lltt\SubmissionDeleteSidebarCounterTest`:
  - `✓ delete submission flushes cache and dispatches refresh event`
  - `✓ restore submission flushes cache and dispatches refresh event`
  - `✓ force delete submission flushes cache and dispatches refresh event`
  - `✓ sidebar counter badge updates when refresh event fired`
- `Tests\Feature\DynamicServiceSubmissionSidebarTest`:
  - 7 pengujian struktur hierarki menu dinamis dan agregasi matriks berhasil 100%.
- Pint Code Quality: Seluruh kode PHP dirty diformat dan divalidasi.

