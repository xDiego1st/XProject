# Notification Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini menjelaskan arsitektur pengiriman notifikasi multi-kanal **xProject** (`NotificationOrchestrator`), keempat kanal aktif (`InApp`, `Mail`, `WhatsApp`/WAKU, `Broadcast`/Reverb), preferensi pengguna, mekanisme idempotensi, pelacakan status baca/belum dibaca (*read/unread*), serta celah keandalan dan keamanan yang ditemukan selama audit.

**Referensi Implementasi Utama:**
- `app/Platform/Notification/{NotificationOrchestrator,TemplateRenderer,UserPreferenceResolver}.php`
- `app/Platform/Notification/Channels/{InAppChannel,MailChannel,WhatsAppChannel,BroadcastChannel}.php`
- `app/Platform/Notification/Jobs/DispatchNotificationDeliveryJob.php`, `app/Platform/Notification/Mail/PlatformNotificationMail.php`
- `app/Models/{Notification,NotificationTemplate,NotificationDelivery,NotificationUserRead,UserNotificationPreference}.php`
- `app/Events/UserNotificationBroadcasted.php`, `routes/channels.php`
- `app/Livewire/{NotificationComponent,Page/Login/PageNotifikasiList,Account/NotificationPreferences,Platform/Notifications/NotificationTemplateStudio,System/NotificationCenter,System/WhatsApp/WaTemplateIndex}.php`
- `config/{broadcasting,reverb,wa-notifications,waku,platform}.php`

---

## 2. Alur Pengiriman Multi-Kanal

```mermaid
sequenceDiagram
    participant SRC as Caller (Auth / System / Campaign)
    participant ORC as NotificationOrchestrator
    participant PREF as UserPreferenceResolver
    participant DB as DB (notifications / deliveries)
    participant Q as Queue (notifications, afterCommit)
    participant CH as 4 Channels (InApp / Mail / WAKU / Reverb)

    SRC->>ORC: send(users, templateKey, payload, channels)
    ORC->>PREF: Cek user_notification_preferences (security_alert & otp terkunci ON)
    ORC->>DB: Cek idempotency_key (SHA-256) & buat NotificationDelivery (pending)
    ORC->>Q: DispatchNotificationDeliveryJob (DB::afterCommit)
    Q->>ORC: deliverRecord(delivery)
    ORC->>CH: Dispatch ke InApp / Mail / WhatsApp (WAKU) / Broadcast (Reverb)
    Note over ORC,CH: BUG: Semua channel & deliverRecord() menangkap Throwable tanpa re-throw!
    CH-->>DB: Update status = sent atau failed (retry queue tidak pernah terpicu!)
```

---

## 3. Rincian Komponen & Kanal

| Kanal / Komponen | Mekanisme Aktual | Catatan & Temuan Terverifikasi |
| :--- | :--- | :--- |
| **In-App (`InAppChannel`)** | Menulis ke tabel `notifications` (`type`: `user`, `role`, `all`, `system`; `target_roles`, `user_ids`). Status baca dicatat per pengguna di `notification_user_reads` (`UQ(notification_id, user_id)`). | `Notification::scopeVisibleFor()` memakai `whereJsonContains` pada kolom `JSON` (bukan `JSONB`) tanpa indeks GIN -> *sequential scan* di PostgreSQL. |
| **Email (`MailChannel`)** | Mengirim `PlatformNotificationMail` menggunakan konfigurasi mailer Laravel (`config/mail.php`). | Berjalan asinkron di antrean `notifications`. |
| **WhatsApp (`WhatsAppChannel` — `DEC-09`)** | Memakai driver tunggal `xdiego1st/wa-integration` (WAKU). Otomatis di-skip dengan aman bila `waku.api_key` kosong; menyamarkan nomor HP via `maskPhone()`. | **Dual-stack:** `app/Services/WaNotificationService.php` & `app/Jobs/SendWhatsAppMessage.php` masih hidup; `SendWhatsAppMessage.php:55,62,76` mencatat nomor HP mentah ke log! Selain itu, paket vendor `wa-integration` mendaftarkan 38 route `/waku/*` tanpa otorisasi IAM. |
| **Realtime Broadcast (`BroadcastChannel`)** | Memancarkan `UserNotificationBroadcasted` (`ShouldBroadcastNow`) melalui **Laravel Reverb** ke channel privat `user.{id}` (diotorisasi di `routes/channels.php:16-22`: cek ID + `status_account === 1`). Diterima oleh `NotificationComponent.php:179-180` via `laravel-echo`. | **Konflik Polling (`notification-component.blade.php:1`):** meskipun Echo sudah terpasang, komponen lonceng di header tetap menjalankan **`wire:poll.15s="loadNotifications"`** tanpa `.visible` di setiap halaman admin! Selain itu `config/reverb.php:85` memakai `allowed_origins => ['*']`. |
| **Templates (`TemplateRenderer`)** | Mendukung placeholder `{{key}}` & `{key}` dari tabel `notification_templates` (5 template sistem di `NotificationTemplateSeeder`), serta validasi URL CTA lewat `Notification::resolveSafeRedirectUrl()`. | `NotificationTemplate::findActiveByEvent()` (`:141`) **tidak memfilter `where('is_active', true)`**! `WaTemplateIndex::deleteTemplate()` (`:372-385`) tidak melindungi template `is_system`. |
| **Preferensi Pengguna** | `Account\NotificationPreferences` (`/account/notifications/preferences`) mengatur toggle per kategori & kanal pada `user_notification_preferences`; kategori `security_alert` dan `otp` dikunci wajib aktif. | Berfungsi penuh & terlindungi. |

---

## 4. Celah Keandalan, Keamanan & Performa Terverifikasi

1. **Dead Queue Retry/Backoff (`NotificationOrchestrator.php:244-264` + 4 Channels):** `DispatchNotificationDeliveryJob` mendefinisikan `$tries = 3` dan `backoff() = [15, 45, 90]`, namun seluruh 4 channel dan `deliverRecord()` menelan semua `Throwable` dan menandai `status = 'failed'` tanpa `throw`. Kegagalan sementara SMTP/WAKU tidak pernah diulang otomatis oleh worker!
2. **Critical API Vulnerabilities (`routes/api.php:69,75`, `Api/NotificationController.php`):**
   - `POST /api/notifications` merujuk langsung ke `testStoreDummy()` (`:209-247`) tanpa cek role dan tanpa batas `count` — user mana pun dapat membanjiri DB dan menyiarkan notifikasi global `all`/`system` ke semua pengguna!
   - `DELETE /api/notifications/delete/{notification}` (`:170-186`) hanya mengecek kepemilikan untuk `type === 'user'`, memungkinkan `USER` menghapus notifikasi global/sistem milik semua pengguna!
3. **N+1 & Synchronous Bulk di `PageNotifikasiList` & `NotificationOrchestrator`:**
   - `NotificationOrchestrator::send()` menjalankan 3 query sinkron per kombinasi `user x channel` (N+1).
   - `PageNotifikasiList::render()` (`:722-735`) mengeksekusi 6 query terpisah tanpa deferred load, `bulkActionHandle()` (`:592-675`) berjalan sinkron dengan `->pluck('notifications.id')`, dan `submit()` (`:557-560`) memanggil `resetForm()` sebelum memeriksa `$this->notificationId` untuk pesan toast.
   - `Notification::getUserNamesAttribute()` (`:173-180`) menjalankan query `User::whereIn()` per baris.
4. **Plaintext PII di `jobs.payload`:** `NotificationOrchestrator` menserialisasi alamat email, nomor telepon, dan isi pesan (termasuk kode OTP jika dikirim via orchestrator) secara plaintext ke tabel `jobs`.

---

## 5. Dokumen Terkait
- [Core Notifications Module](../modules/core-notifications/README.md)
- [Campaigns Extension](../modules/ext-campaigns/README.md)
- [API Endpoints Catalog](../api/endpoints.md)
