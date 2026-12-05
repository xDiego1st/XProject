# Event Architecture & Cryptographic Integrity

> **Modul**: Unified Audit & User Activity Management  
> **Standar**: Cryptographic Hash Chaining (SHA-256), Asynchronous Ingestion, Time-Sortable UUIDv7  

---

## 1. Siklus Hidup Event Audit (Event Lifecycle)

Setiap peristiwa audit yang terjadi dalam ekosistem aplikasi diproses melalui 6 tahapan terstandarisasi:

```mermaid
flowchart TD
    E1["1. TRIGGER / DISPATCH<br>User Interaction / Model Hook / Auth Event / IAM Action"]
    --> E2["2. CONTEXT ENRICHMENT<br>Inject Correlation ID, Actor Snapshot, IP, User Agent, Device, Session"]
    --> E3["3. SENSITIVE DATA REDACTION<br>Masking password, pin, token, credit card, raw secret"]
    --> E4["4. ASYNCHRONOUS BUFFERING<br>Dispatch Job to Redis / Database Queue (Non-blocking)"]
    --> E5["5. PERSISTENCE & HASH CHAINING<br>Insert DB Record & Compute SHA-256 Chained Signature"]
    --> E6["6. VERIFICATION & AUDITABILITY<br>Integrity Checking via Automated CLI / Admin UI"]

    classDef step fill:#e0e7ff,stroke:#4f46e5,stroke-width:2px;
    classDef hash fill:#d1fae5,stroke:#059669,stroke-width:2px;
    class E1,E2,E3,E4 step;
    class E5,E6 hash;
```

---

## 2. Standar Correlation ID (UUIDv7)

### 2.1 Mengapa Menggunakan UUIDv7?
Pada sistem enterprise, melacak korelasi antar log yang terjadi dalam hitungan milidetik sangat krusial. Sistem PATEN mengadopsi **UUIDv7**:
- **Time-Ordered**: 48-bit pertama dari UUIDv7 merupakan Unix timestamp berbasis milidetik.
- **Index-Friendly**: Dapat diindeks pada PostgreSQL dengan efisiensi B-Tree yang setara dengan auto-increment integer, tanpa mengalami fragmentasi indeks seperti UUIDv4 acak.
- **End-to-End Tracing**: Dibuat di awal HTTP Request oleh `CorrelationContextMiddleware` dan disematkan ke dalam Response Header `X-Correlation-ID`.

```php
// Contoh format UUIDv7 time-ordered
// 018c2b74-8d9e-71a0-9c12-426614174000
// |--- Timestamp (ms) ---|-- Ver --|-- Rand/Sequence --|
```

### 2.2 Alur Transmisi Correlation ID
1. `CorrelationContextMiddleware` memeriksa apakah request membawa header `X-Correlation-ID`. Jika tidak ada, middleware membuat UUIDv7 baru menggunakan `Illuminate\Support\Str::uuid()`.
2. Nilai `correlation_id` disimpan di request context dan container Laravel (`app('audit.correlation_id')`).
3. Seluruh logger (`UserActivityLogger`, `ProcessAuditLogJob`, `IamAuditLogger`, `PatenAuditLoggerService`) secara otomatis menyertakan `correlation_id` ini ke dalam payload log masing-masing.

---

## 3. Rantai Kriptografis SHA-256 (Tamper-Evident Hash Chaining)

Untuk menjamin bahwa catatan mutasi data pada `advanced_audit_logs` tidak dapat dimanipulasi secara ilegal (misalnya oleh oknum yang memiliki akses langsung ke database server), diterapkan **Blockchain-inspired Cryptographic Hash Chaining**.

### 3.1 Algoritma Pembentukan Hash
Setiap baris log baru menghitung hash berdasarkan hash baris sebelumnya:

$$\text{Hash}_n = \text{SHA256}\left(\text{Hash}_{n-1} + \text{PayloadJSON}_n + K_{\text{app}}\right)$$

Di mana:
- $\text{Hash}_{n-1}$: Tanda tangan hash dari record log sebelumnya (jika record pertama, gunakan *Genesis Seed* berupa 32 karakter nol `00000000000000000000000000000000`).
- $\text{PayloadJSON}_n$: String JSON kanonikal terurut dari data mutasi (`event_type`, `auditable_type`, `auditable_id`, `new_payload`, `timestamp`).
- $K_{\text{app}}$: Secret salt dari `config('app.key')`.

### 3.2 Diagram Verifikasi Rantai Hash

```mermaid
flowchart LR
    subgraph Log1["Log #1 (Genesis)"]
        H0["Prev: 0000...0000"]
        P1["Payload: Created User #5"]
        Sig1["Signature: a8f9...3b21"]
    end

    subgraph Log2["Log #2"]
        H1["Prev: a8f9...3b21"]
        P2["Payload: Updated Status #SKU-01"]
        Sig2["Signature: c4e1...90da"]
    end

    subgraph Log3["Log #3"]
        H2["Prev: c4e1...90da"]
        P3["Payload: Deleted Draft #12"]
        Sig3["Signature: f710...aa4e"]
    end

    H0 --> Sig1
    P1 --> Sig1
    Sig1 --> H1
    H1 --> Sig2
    P2 --> Sig2
    Sig2 --> H2
    H2 --> Sig3
    P3 --> Sig3
```

### 3.3 Deteksi Manipulasi (Tamper Detection)
Jika penyerang mengubah nilai `new_payload` pada Log #2 secara manual di database:
1. Verifikasi recalculation pada Log #2 akan menghasilkan hash $\text{Sig2}^* \neq \text{Sig2}$.
2. Rantai pada Log #3 juga otomatis putus karena Log #3 mengharapkan $\text{Prev} = \text{Sig2}$, bukan $\text{Sig2}^*$.
3. Sistem mendeteksi titik korupsi tepat pada ID baris yang mengalami modifikasi dan memunculkan peringatan kritis pada dashboard admin.

---

## 4. Pipeline Pemrosesan Antrean Asinkron (Asynchronous Queue)

Untuk menjaga responsivitas aplikasi tetap tinggi (sub-100ms response time), penulisan aktivitas pengguna dioperasikan secara non-blocking melalui queue:

```php
// app/Jobs/System/ProcessUserActivityLogJob.php
namespace App\Jobs\System;

use App\Models\System\UserActivityLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessUserActivityLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 15;

    public function __construct(protected array $payload) {}

    public function handle(): void
    {
        UserActivityLog::create($this->payload);
    }
}
```

### Konfigurasi Queue:
- **Queue Connection**: Redis (Prioritas Utama) atau Database queue (Fallback).
- **Queue Name**: `audit-logs` (dipisahkan dari antrean default agar tugas audit tidak memperlambat antrean proses pengiriman email/WA).
- **Worker Command**: `php artisan queue:work --queue=audit-logs,default --tries=3`.
