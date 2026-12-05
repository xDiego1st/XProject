# Advanced Audit Trail System Logs — Module PRD

## Module 16: Advanced Audit Trail System Logs
> **Priority**: P0 (Mission Critical) | **Sprint**: 6.1 | **Effort**: 12 days
> **Role Access**: SUPER-ADMIN (Full Access), ADMIN (Read-Only / Scoped)
> **Status**: 📝 Draft / Concept

---

## 1. 🌟 Overview & Philosophy
Module 16 adalah evolusi tingkat lanjut dari **Module 10 (Audit Trail)**. Modul ini dirancang ulang dari nol (ground-up) untuk menawarkan pengalaman audit yang **lebih lengkap, terstruktur, powerful, dan smooth**. Fokus utamanya adalah performa tinggi dalam menangani jutaan baris log (High Performance), UI/UX yang interaktif dan responsif, serta keamanan absolut terhadap manipulasi log (Tamper-Proofing).

Setiap aksi sekecil apa pun dalam sistem tidak hanya dicatat, tetapi divisualisasikan dengan rapih, mudah dibaca, dan dilengkapi konteks data historis yang kaya (Event Sourcing concepts).

---

## 2. ✨ Key Features & Enhancements

| Feature                                   | Priority | Evolusi dari Module 10   | Deskripsi Detail                                                                                                                             |
| -------------------------------------------| ----------| --------------------------| ----------------------------------------------------------------------------------------------------------------------------------------------|
| **Asynchronous Logging**                  | Must     | *Sync* ➡️ *Async*         | Proses log dilakukan via Job Queue (Redis/RabbitMQ) agar tidak memperlambat response time aplikasi utama.                                    |
| **Cryptographic Tamper-Proofing**         | Must     | *None* ➡️ *Hash Chains*   | Setiap baris log di-hash bersamaan dengan hash baris sebelumnya. Jika satu log diubah di database, seluruh rantai akan terdeteksi *corrupt*. |
| **Smart Diff Viewer**                     | Must     | *Raw JSON* ➡️ *UI Diff*   | Tampilan perubahan data (Before/After) divisualisasikan secara indah menyerupai Github Diff (warna merah untuk hapus, hijau untuk tambah).   |
| **Advanced Filtering & Full-Text Search** | Must     | *Basic* ➡️ *Elastic-like* | Pencarian berbasis indeks GIN/GiST pada JSONb, memungkinkan pencarian teks penuh yang kilat di jutaan *record*.                              |
| **Real-time Monitoring**                  | Should   | *Static* ➡️ *Real-time*   | Menggunakan WebSockets/Livewire Polling untuk stream log secara *real-time* ke dashboard SUPER-ADMIN.                                        |
| **Automated Retention & Cold Storage**    | Should   | *Manual* ➡️ *Automated*   | Log yang lebih dari 1 tahun otomatis dipindahkan ke S3 (Cold Storage) dan dihapus dari DB utama untuk menjaga performa.                      |
| **Contextual Activity Timeline**          | Could    | *Table* ➡️ *Timeline UI*  | Menyediakan mode "User Journey" untuk melihat rentetan aktivitas seorang user dalam bentuk *Timeline* vertikal yang cantik.                  |

---

## 3. 🚀 UI/UX & Performance Guidelines

- **Smooth & Responsive**: Tabel menggunakan `WithCustomPagination` dengan teknik *Deferred Loading* (`wire:init` atau *skeleton loaders*). Pergantian halaman terjadi di bawah 100ms.
- **Rapi & Mudah Dibaca**: 
  - *Badge* warna-warni untuk `Action` (Misal: <span style="color:green">Created</span>, <span style="color:orange">Updated</span>, <span style="color:red">Deleted</span>).
  - Tampilan IP Address dilengkapi dengan bendera negara (GeoIP) jika memungkinkan.
- **Filter Panel Ekstensif**: Panel filter interaktif yang dapat disembunyikan (*collapsible*), mencakup:
  - Rentang Waktu (Date Range Picker)
  - Aktor (Select2 / Searchable Dropdown)
  - Modul / Tabel yang Terdampak
  - Tipe Aksi (Create/Update/Delete/Login/Dll)

---

## 4. 🗄️ Database Architecture (Optimized)

Skema database dirancang untuk *Write-Heavy* dan *Read-Heavy* dengan memanfaatkan partisi (Table Partitioning) dan JSONb index.

```sql
CREATE TABLE advanced_audit_logs (
    id                  BIGSERIAL PRIMARY KEY,
    -- Actor Context
    user_id             BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    actor_name          VARCHAR(150),
    actor_role          VARCHAR(50),
    
    -- Action Context
    event_type          VARCHAR(50) NOT NULL, -- e.g., 'model_updated', 'user_login'
    auditable_type      VARCHAR(150),         -- e.g., 'App\Models\Survey'
    auditable_id        BIGINT,
    
    -- Data Snapshot (JSONb for flexibility & speed)
    old_payload         JSONB,
    new_payload         JSONB,
    changed_columns     JSONB,                -- Array of modified column names
    
    -- Environment Context
    ip_address          INET,
    user_agent          TEXT,
    request_url         TEXT,
    
    -- Security
    hash_signature      VARCHAR(255),         -- HMAC of current row + previous row hash
    
    -- Timestamps
    created_at          TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Partitioning by Date (Contoh bulanan) untuk performa
-- CREATE TABLE audit_logs_y2026m06 PARTITION OF advanced_audit_logs FOR VALUES ...

-- Performance Indexes
CREATE INDEX idx_adv_audit_actor ON advanced_audit_logs(user_id);
CREATE INDEX idx_adv_audit_event ON advanced_audit_logs(event_type);
CREATE INDEX idx_adv_audit_model ON advanced_audit_logs(auditable_type, auditable_id);
CREATE INDEX idx_adv_audit_created ON advanced_audit_logs(created_at DESC);
CREATE INDEX idx_adv_audit_jsonb_changes ON advanced_audit_logs USING GIN (changed_columns);
```

---

## 5. 🛠️ Implementation Strategy

### 5.1. Livewire Component Setup
Wajib mengimplementasikan arsitektur standar sesuai PRD AI:
```php
class AdvancedAuditTrail extends Component
{
    use WithCustomPagination, WithTableFilter;

    public string $activeView = 'table'; // 'table' or 'timeline'

    public function search()
    {
        $query = AdvancedAuditLog::with('user');
        
        // ... penerapan filter_user, filter_event, filter_date ...
        
        return $query;
    }
}
```

### 5.2. Asynchronous Observer
Untuk merekam log, kita TIDAK menyimpan langsung di controller/observer secara synchronous.
```php
// Di dalam Model Observer
public function updated(Model $model)
{
    dispatch(new ProcessAuditLogJob([
        'event' => 'updated',
        'model' => get_class($model),
        'id' => $model->id,
        'old' => $model->getOriginal(),
        'new' => $model->getChanges(),
        'actor' => auth()->id(),
        'ip' => request()->ip()
    ]));
}
```

---

## 6. ✅ Acceptance Criteria (Syarat Kelulusan)

1. **Zero Downtime / Lag**: Perekaman log saat *batch insert* atau *bulk update* sama sekali tidak memperlambat *response time* API/Web (> 50ms).
2. **Data Integrity Validated**: Tersedia tombol "Verify Logs" di UI yang akan memverifikasi rantai *hash_signature*. Jika ada baris di database yang diedit manual via SQL, sistem akan memberikan *Alert Merah*.
3. **Flawless UI**: Fitur "View Diff" menampilkan modal elegan dengan perbandingan visual data lama vs baru yang sangat mudah dipahami orang awam.
4. **Rich Filtering**: Pencarian log berdasarkan perubahan nilai tertentu (misal: "Cari log di mana status berubah menjadi 'Rejected'") harus bisa dilakukan.
5. **No 404/Missing Methods**: Semua fitur sorting, filtering, dan select-all berjalan mulus dengan mengimplementasikan `search()` method (Aturan PRD #3g).
