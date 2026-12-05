# PRD — Modul 30: Sistem Notifikasi Realtime (Bell Icon)

**Document ID:** `PRD-30-REALTIME-NOTIFICATION-01`  
**Tanggal Rapat:** 14 September 2026 (Rapat LLTT)  
**Status:** Draft — Menunggu Review  
**Priority:** P1 — High  
**Sprint Target:** Sprint 7.5 – 7.7  

---

## 1. Executive Summary

Modul ini mengaktifkan dan mengembangkan **sistem notifikasi realtime** pada header panel admin SELARAS. Icon lonceng (bell icon 🔔) yang saat ini tampil di header namun belum berfungsi, akan diimplementasikan sebagai pusat notifikasi in-app yang bersifat **realtime** — notifikasi muncul langsung tanpa perlu refresh halaman, menggunakan teknologi **Laravel Reverb** (WebSocket) atau **Livewire Polling**.

Notifikasi tidak hanya untuk pengajuan baru, tetapi mencakup seluruh event penting dalam lifecycle sistem SELARAS.

---

## 2. Background & Motivation

### 2.1 Kondisi Saat Ini
- Header panel admin memiliki ikon lonceng yang tampil secara visual namun **tidak berfungsi** (placeholder/dummy).
- Admin, Kepala UPT, Operator, dan Pemeriksa harus **me-refresh halaman** untuk mengetahui ada pengajuan baru atau status update.
- Tidak ada mekanisme notifikasi in-app yang realtime.

### 2.2 Dampak Masalah
- **Keterlambatan respons:** Admin tidak tahu ada tiket masuk kecuali refresh.
- **Misi ketinggalan:** SPK menunggu TTD Kepala UPT tanpa ada pemberitahuan proaktif.
- **Efisiensi rendah:** Setiap role harus aktif polling/refresh secara manual.

---

## 3. Arsitektur Teknis

### 3.1 Pilihan Teknologi

**Rekomendasi: Laravel Reverb + Laravel Echo**

| Opsi | Teknologi | Pro | Con |
|---|---|---|---|
| **A (Recommended)** | Laravel Reverb + Laravel Echo | Native Laravel, WebSocket real-time, gratis | Perlu port WebSocket open di server |
| B | Pusher.com + Laravel Echo | Mudah setup | Berbayar di skala besar |
| C | Livewire Polling | Tidak perlu WebSocket | Polling tiap N detik, tidak real-time sejati |
| D | Server-Sent Events (SSE) | Lightweight, HTTP saja | One-direction, tidak bisa 2 arah |

**Fallback:** Jika WebSocket tidak bisa dikonfigurasi di server, gunakan Livewire Polling dengan interval 10 detik.

### 3.2 Stack Implementasi (Option A)

```
Client (Browser Admin)
    |
    | WebSocket (ws://)
    v
Laravel Reverb (WebSocket Server, port 8080)
    ^
    |
Laravel Event -> Broadcast -> Channel
    ^
    |
Aplikasi SELARAS (Event dispatch saat state change)
```

### 3.3 Konfigurasi Broadcasting

```php
// config/broadcasting.php
'default' => env('BROADCAST_CONNECTION', 'reverb'),

// .env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=selaras-pekanbaru
REVERB_APP_KEY=xxx
REVERB_APP_SECRET=yyy
REVERB_HOST=surveyor.pekanbaru.go.id
REVERB_PORT=8080
REVERB_SCHEME=https
```

---

## 4. NotificationController Khusus

Sistem notifikasi akan dikelola oleh **NotificationController** yang berdedikasi:

### 4.1 Struktur Controller

```php
// app/Http/Controllers/NotificationController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    /**
     * Ambil daftar notifikasi untuk user yang login
     * (digunakan oleh komponen bell icon via Livewire)
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = auth()->user()
            ->notifications()
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($n) => [
                'id'          => $n->id,
                'type'        => $n->data['type'] ?? 'general',
                'title'       => $n->data['title'],
                'message'     => $n->data['message'],
                'icon'        => $n->data['icon'] ?? 'ni-bell',
                'color'       => $n->data['color'] ?? 'primary',
                'link'        => $n->data['link'] ?? null,
                'is_read'     => !is_null($n->read_at),
                'created_at'  => $n->created_at->diffForHumans(),
            ]);

        return response()->json([
            'notifications'  => $notifications,
            'unread_count'   => auth()->user()->unreadNotifications->count(),
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca
     */
    public function markAsRead(string $id): JsonResponse { ... }

    /**
     * Tandai semua notifikasi sebagai sudah dibaca
     */
    public function markAllAsRead(): JsonResponse { ... }

    /**
     * Hapus satu notifikasi
     */
    public function destroy(string $id): JsonResponse { ... }

    /**
     * Hapus semua notifikasi yang sudah dibaca
     */
    public function clearRead(): JsonResponse { ... }
}
```

### 4.2 Routes

```php
// routes/web.php (dalam middleware auth group)
Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/',                'NotificationController@index')         ->name('index');
    Route::patch('{id}/read',      'NotificationController@markAsRead')    ->name('mark-read');
    Route::patch('read-all',       'NotificationController@markAllAsRead') ->name('mark-all-read');
    Route::delete('{id}',          'NotificationController@destroy')       ->name('destroy');
    Route::delete('clear-read',    'NotificationController@clearRead')     ->name('clear-read');
});
```

---

## 5. Event & Broadcast System

### 5.1 Broadcast Events yang Perlu Dibuat

Setiap event penting dalam sistem men-dispatch sebuah Broadcast Event:

```
app/Events/
├── LlttSubmissionCreated.php        (Pengajuan baru masuk)
├── LlttSubmissionStatusChanged.php  (Status tiket berubah)
├── LlttSpkPendingApproval.php       (SPK menunggu TTD Kepala UPT)
├── LlttManifestPendingApproval.php  (Manifest menunggu TTD)
├── LlttOperatorTaskAssigned.php     (Operator mendapat tugas baru)
├── LlttPaymentReceived.php          (Pembayaran diterima)
├── LlttComplaintEscalated.php       (Komplain dieskalasi)
├── LlttSubscriptionAutoGenerated.php (Tiket berlangganan auto-dibuat)
└── LlttAutoTtdCompleted.php         (Auto-TTD menyelesaikan batch)
```

### 5.2 Channel Broadcasting

```
Private Channel: notifications.user.{userId}
    -> Notifikasi personal untuk setiap user

Presence Channel: admin.upt-pal.{instansiId}
    -> Notifikasi untuk semua admin UPT PAL dari instansi yang sama
```

### 5.3 Contoh Event Class

```php
// app/Events/LlttSubmissionCreated.php

namespace App\Events;

use App\Models\LlttSubmission;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LlttSubmissionCreated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LlttSubmission $submission
    ) {}

    public function broadcastOn(): array
    {
        // Broadcast ke semua admin UPT PAL
        return [
            new PrivateChannel('admin.upt-pal'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'submission.created';
    }

    public function broadcastWith(): array
    {
        return [
            'type'          => 'new_submission',
            'title'         => 'Pengajuan Baru Masuk',
            'message'       => "Tiket #{$this->submission->ticket_number} dari {$this->submission->customer->name}",
            'icon'          => 'ni-file-plus',
            'color'         => 'info',
            'link'          => route('lltt.submissions.show', $this->submission->id),
            'ticket_number' => $this->submission->ticket_number,
        ];
    }
}
```

---

## 6. Komponen Bell Icon (Livewire)

### 6.1 Struktur Komponen

```
app/Livewire/Shared/NotificationBell.php
resources/views/livewire/shared/notification-bell.blade.php
```

### 6.2 Livewire Component

```php
namespace App\Livewire\Shared;

use Livewire\Component;
use Livewire\Attributes\On;

class NotificationBell extends Component
{
    public int $unreadCount = 0;
    public array $notifications = [];
    public bool $isOpen = false;

    public function mount(): void
    {
        $this->loadNotifications();
    }

    public function loadNotifications(): void
    {
        $user = auth()->user();
        $this->unreadCount = $user->unreadNotifications()->count();
        $this->notifications = $user->notifications()
            ->latest()
            ->take(10)
            ->get()
            ->toArray();
    }

    // Dipanggil oleh Laravel Echo / Reverb saat ada broadcast event
    #[On('echo-private:notifications.user.{authId},notification')]
    public function onNewNotification(array $data): void
    {
        $this->unreadCount++;
        array_unshift($this->notifications, $data);
        $this->notifications = array_slice($this->notifications, 0, 10);

        // Trigger browser notification (jika diizinkan)
        $this->dispatch('browser-notification', [
            'title'   => $data['title'],
            'body'    => $data['message'],
        ]);
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->unreadCount = 0;
        $this->loadNotifications();
    }

    public function togglePanel(): void
    {
        $this->isOpen = !$this->isOpen;
        if ($this->isOpen) {
            $this->loadNotifications();
        }
    }
}
```

---

## 7. Daftar Lengkap Notifikasi per Role

### 7.1 Notifikasi ke Admin UPT PAL

| Event | Judul | Pesan | Ikon | Warna |
|---|---|---|---|---|
| Pengajuan baru masuk | Pengajuan Baru | Tiket #XYZ dari [Nama] | file-plus | biru |
| Pembayaran diterima | Pembayaran Lunas | Invoice #INV-XYZ telah dibayar | check-circle | hijau |
| Tiket berlangganan auto-dibuat | Tiket Berlangganan | [N] tiket berlangganan baru menunggu konfirmasi | calendar | ungu |
| Komplain baru | Pengaduan Baru | Pengaduan baru dari [Nama] | alert-circle | merah |

### 7.2 Notifikasi ke Kepala UPT PAL

| Event | Judul | Pesan | Ikon | Warna |
|---|---|---|---|---|
| SPK menunggu TTD | SPK Menunggu TTD | SPK #[No] menunggu tanda tangan Anda | pen | oranye |
| Manifest menunggu TTD | Manifest Menunggu TTD | Manifest #[No] menunggu tanda tangan Anda | pen | oranye |
| Auto-TTD selesai batch | Auto-TTD: Batch Selesai | [N] dokumen telah ditandatangani otomatis | shield-check | hijau |
| Komplain kritis tereskalasi | Komplain KRITIS | [Judul Komplain] perlu perhatian segera | alert-triangle | merah gelap |

### 7.3 Notifikasi ke Operator Armada

| Event | Judul | Pesan | Ikon | Warna |
|---|---|---|---|---|
| Tugas baru diterima | Tugas Baru! | SPK #[No] - [Alamat Pelanggan] | truck | biru |
| Tugas dibatalkan | Tugas Dibatalkan | Tugas ke [Alamat] dibatalkan admin | x-circle | merah |

### 7.4 Notifikasi ke Pemeriksa IPAL

| Event | Judul | Pesan | Ikon | Warna |
|---|---|---|---|---|
| Armada akan tiba (ETA < 15 menit) | Armada Mendekat! | Truk [Plat] ETA 15 menit - Tiket #XYZ | map-pin | kuning |

---

## 8. UI Specification — Bell Icon Panel

### 8.1 Bell Icon di Header

```
HEADER ADMIN:
[Logo] [Breadcrumb]                    [...] [🔔 Badge] [Avatar]
                                              ^
                                              Badge merah: jumlah unread
                                              Animasi ring jika ada notif baru
```

**Spesifikasi Badge:**
- Badge merah bulat dengan angka unread count
- Jika unread > 99: tampilkan "99+"
- Animasi ring (shake) selama 1 detik saat notifikasi baru masuk

### 8.2 Panel Dropdown Notifikasi

Klik bell icon membuka dropdown panel:

```
+----------------------------------------+
| NOTIFIKASI                 [Tandai Semua Dibaca] |
+----------------------------------------+
| [Biru•] Pengajuan Baru                 |
|   Tiket #TKT-001 dari Budi Santoso     |
|   2 menit yang lalu              [x]   |
+----------------------------------------+
| [Oranye•] SPK Menunggu TTD             |
|   SPK-20260920-003 menunggu tanda tangan|
|   10 menit yang lalu             [x]  |
+----------------------------------------+
| [Hijau] Pembayaran Lunas (dibaca)      |
|   Invoice #INV-001 telah dibayar       |
|   1 jam yang lalu                [x]  |
+----------------------------------------+
|                                        |
|    [Lihat Semua Notifikasi]            |
+----------------------------------------+
```

### 8.3 Halaman Notifikasi Lengkap

Route: `/notifications`  
Menampilkan semua notifikasi dengan filter (Semua / Belum Dibaca / Sudah Dibaca / Per-Kategori).

---

## 9. Mobile UI Consideration

### 9.1 Bell Icon di Mobile Header

- Badge posisi: `top-right` dari ikon lonceng
- Ukuran badge: min 18px diameter untuk readability
- Tap area: min 44x44px (lonceng + badge area)

### 9.2 Panel Notifikasi di Mobile

Pada mobile, panel notifikasi menggunakan **full-screen drawer** (dari kanan atau bawah) bukan dropdown kecil:

```
[Mobile - Full Width Drawer]

+-------------------------------+
| <- NOTIFIKASI           [x]  |
+-------------------------------+
| Filter: [Semua] [Belum Baca] |
+-------------------------------+
| 🔵 Pengajuan Baru             |
|    Tiket #TKT-001             |
|    2 menit lalu          [>] |
+-------------------------------+
| 🟠 SPK Menunggu TTD           |
|    SPK-003                    |
|    10 menit lalu         [>] |
+-------------------------------+
|                               |
| [Tandai Semua Dibaca]         |
+-------------------------------+
```

### 9.3 Animasi & Micro-interaction (Mobile)

- Notifikasi baru: ikon lonceng melakukan animasi **shake/ring** halus (CSS keyframe animation)
- Panel slide-in dari kanan dengan easing `cubic-bezier(0.4, 0, 0.2, 1)`
- Swipe-to-dismiss notifikasi (gesture horizontal swipe kiri untuk hapus)
- Notifikasi read: opacity diturunkan ke 0.6 untuk membedakan dari unread

---

## 10. Database

### 10.1 Tabel Notifikasi (Laravel Default)

Laravel menggunakan tabel `notifications` bawaan:

```sql
-- Sudah ada, buat via migration default Laravel
-- php artisan notifications:table

CREATE TABLE notifications (
    id          UUID PRIMARY KEY,
    type        VARCHAR(255) NOT NULL,
    notifiable_type VARCHAR(255) NOT NULL,
    notifiable_id   BIGINT NOT NULL,
    data        JSONB NOT NULL,
    read_at     TIMESTAMP WITH TIME ZONE,
    created_at  TIMESTAMP WITH TIME ZONE,
    updated_at  TIMESTAMP WITH TIME ZONE
);

CREATE INDEX notifications_notifiable_index ON notifications (notifiable_type, notifiable_id);
```

### 10.2 Struktur `data` JSONB

```json
{
    "type": "new_submission",
    "title": "Pengajuan Baru Masuk",
    "message": "Tiket #TKT-20260920-0042 dari Budi Santoso",
    "icon": "ni-file-plus",
    "color": "info",
    "link": "/system/lltt/submissions/abc-123",
    "meta": {
        "submission_id": "abc-123",
        "ticket_number": "TKT-20260920-0042",
        "customer_name": "Budi Santoso"
    }
}
```

---

## 11. Functional Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-30-01 | Bell icon di header admin menampilkan badge jumlah notifikasi yang belum dibaca | WAJIB |
| FR-30-02 | Notifikasi baru muncul TANPA refresh halaman (realtime via WebSocket/polling) | WAJIB |
| FR-30-03 | Panel dropdown notifikasi muncul saat bell icon diklik | WAJIB |
| FR-30-04 | Setiap notifikasi memiliki link ke halaman terkait | WAJIB |
| FR-30-05 | Notifikasi dapat ditandai sebagai "sudah dibaca" satu per satu | WAJIB |
| FR-30-06 | Tombol "Tandai Semua Dibaca" tersedia | WAJIB |
| FR-30-07 | Pengajuan baru -> notifikasi ke Admin UPT PAL | WAJIB |
| FR-30-08 | SPK pending TTD -> notifikasi ke Kepala UPT PAL | WAJIB |
| FR-30-09 | Tugas baru -> notifikasi ke Operator Armada | WAJIB |
| FR-30-10 | Tiket berlangganan auto-generated -> notifikasi ke Admin | WAJIB |
| FR-30-11 | Manifest pending TTD -> notifikasi ke Kepala UPT PAL | WAJIB |
| FR-30-12 | Komplain tereskalasi -> notifikasi ke Kepala UPT PAL | WAJIB |
| FR-30-13 | NotificationController menangani semua operasi CRUD notifikasi | WAJIB |
| FR-30-14 | Halaman penuh "/notifications" tersedia dengan filter | WAJIB |
| FR-30-15 | Notifikasi lama (> 30 hari, sudah dibaca) dihapus otomatis via Scheduler | NICE TO HAVE |

---

## 12. Non-Functional Requirements

- **Realtime Latency:** Notifikasi harus muncul dalam < 1 detik setelah event terjadi (via WebSocket).
- **Fallback Graceful:** Jika WebSocket tidak tersedia, sistem fallback ke polling tiap 15 detik.
- **Performance:** Tidak boleh ada N+1 query saat load notifikasi dropdown.
- **Security:** Setiap notifikasi hanya bisa dibaca oleh pemiliknya (private channel, auth check).
- **Scalability:** Sistem harus dapat menangani 50+ user concurrent mengakses panel notifikasi tanpa lag.

---

## 13. Implementation Plan

### Phase 1: Backend Foundation
1. Install & konfigurasi Laravel Reverb.
2. Buat `NotificationController` dengan semua method (index, markAsRead, markAllAsRead, destroy, clearRead).
3. Setup routes notifikasi.
4. Buat Event classes untuk setiap trigger (submission created, status changed, dll).
5. Hubungkan Event dispatch ke state machine yang sudah ada.

### Phase 2: Livewire Bell Component
1. Buat `NotificationBell` Livewire component.
2. Integrasi dengan Laravel Echo untuk listen broadcast event.
3. Pasang komponen ke layout header admin.
4. Implementasi panel dropdown dengan semua aksi.

### Phase 3: Mobile & Polish
1. Implementasi mobile drawer untuk panel notifikasi.
2. Tambahkan animasi shake pada bell icon.
3. Implementasi swipe-to-dismiss.
4. Uji semua role (Admin, Kepala UPT, Operator, Pemeriksa).

### Phase 4: Halaman Notifikasi Lengkap
1. Buat halaman `/notifications` dengan filter dan pagination.
2. Implementasi auto-delete notifikasi lama via Scheduler.

---

## 14. Acceptance Criteria

| No | Kriteria | Status |
|:--:|---|:---:|
| 1 | Bell icon tampil di header semua role dengan badge count yang akurat | WAJIB |
| 2 | Notifikasi pengajuan baru muncul di panel admin tanpa refresh | WAJIB |
| 3 | Notifikasi SPK muncul di panel Kepala UPT tanpa refresh | WAJIB |
| 4 | Notifikasi tugas baru muncul di panel Operator | WAJIB |
| 5 | Mark as read / mark all read berfungsi dan badge count berkurang | WAJIB |
| 6 | Panel dropdown tampil rapi di mobile (tidak overflow/terpotong) | WAJIB |
| 7 | NotificationController menangani semua operasi tanpa error | WAJIB |
| 8 | Audit trail mencatat bahwa notifikasi sudah dibaca (optional) | NICE TO HAVE |

---

## 15. Open Questions

> [!IMPORTANT]
> 1. **Server Config:** Apakah server produksi (surveyor.pekanbaru.go.id) mendukung WebSocket / port 8080? Jika tidak, perlu fallback ke Pusher atau SSE.
> 2. **Browser Notification:** Apakah perlu implementasi Push Notification ke browser (via Service Worker) selain notifikasi in-app?
> 3. **Retensi Notifikasi:** Berapa lama notifikasi disimpan di database sebelum dihapus otomatis?
> 4. **Role Pemeriksa IPAL:** Apakah Pemeriksa IPAL perlu menerima notifikasi realtime, atau cukup WA saja?
