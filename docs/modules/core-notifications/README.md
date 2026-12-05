# Core Module — Multi-Channel Notification Platform

## 1. Tujuan Bisnis & Ruang Lingkup
Modul **Core Notifications** mengatur orkestrasi pengiriman notifikasi lintas 4 kanal (**In-App**, **Email**, **WhatsApp WAKU**, dan **Realtime Broadcast Reverb**), manajemen template pesan terpadu, preferensi notifikasi per pengguna, inbox lonceng realtime, serta pelacakan status baca & pengiriman idempoten.

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Notification Core** | `app/Platform/Notification/{NotificationOrchestrator,TemplateRenderer,UserPreferenceResolver,Jobs/DispatchNotificationDeliveryJob,Mail/PlatformNotificationMail}.php`, `app/Platform/Notification/Channels/{InAppChannel,MailChannel,WhatsAppChannel,BroadcastChannel}.php` |
| **Events & Mail** | `app/Events/{UserNotificationBroadcasted,ApplicationStatusUpdated}.php`, `app/Mail/{OtpChallengeMail,ActionVerificationOtpMail}.php`, `routes/channels.php` |
| **Livewire UI** | `app/Livewire/NotificationComponent.php` (header bell), `app/Livewire/Page/Login/PageNotifikasiList.php` (`/web/notification`), `app/Livewire/Account/NotificationPreferences.php` (`/account/notifications/preferences`), `app/Livewire/Platform/Notifications/NotificationTemplateStudio.php` (`/system/notification-templates`), `app/Livewire/System/NotificationCenter.php` (`/system/notification-center`), `app/Livewire/System/WhatsApp/WaTemplateIndex.php` (`/system/whatsapp-templates`) *(Orphan: `Data/TableNotifications.php`)* |
| **API & Legacy Services** | `app/Http/Controllers/Api/NotificationController.php` (`routes/api.php:68-75`), `app/Services/System/NotificationCenterService.php`, `app/Services/WaNotificationService.php`, `app/Jobs/{SendWhatsAppMessage,SendWhatsAppNotification,System/SendBroadcastNotificationJob}.php`, `app/Jobs/Tracked/BulkDeleteNotificationDeliveriesJob.php` |
| **Models & Tables (5 aktif + 2 deprecated)** | Aktif: `Notification`, `NotificationTemplate`, `NotificationDelivery`, `NotificationUserRead`, `UserNotificationPreference` (`0001_01_05_000000`). Deprecated/Orphan: `WaNotificationSetting`, `WaNotificationTemplate` (tabel dihapus `2026_12_04_000001`). |
| **Policies & Commands** | `NotificationCenterPolicy` (role-hardcoded), `app/Console/Commands/CleanOldNotifications.php` (`notifications:clean --days=60` bulanan) |

---

## 3. Temuan Kritis & Utang Teknis Modul Ini

1. **[CRITICAL API] Flooding DoS & Hapus Notifikasi Global (`Api/NotificationController.php`):** `POST /api/notifications` merujuk ke `testStoreDummy()` tanpa cek role & tanpa batas `count`; `DELETE /api/notifications/delete/{notification}` mengizinkan user biasa menghapus notifikasi `all`/`role`/`system`.
2. **[HIGH VENDOR SURFACE] 38 Route `/waku/*` Tanpa Otorisasi IAM:** Paket `xdiego1st/wa-integration` otomatis mendaftarkan 37 rute `/waku/dashboard/*` (termasuk `/waku/dashboard/ai/*`, automations, flows) dengan middleware `['web', 'auth']` saja — dapat diakses seluruh `USER` biasa!
3. **[HIGH BUG] Dead Retry Queue (`NotificationOrchestrator.php:244-264`):** Semua kanal menangkap `Throwable` tanpa melempar ulang sehingga `$tries = 3` & `backoff()` pada `DispatchNotificationDeliveryJob` tidak pernah bekerja.
4. **[HIGH PERF] Global `wire:poll.15s` di Header (`notification-component.blade.php:1`):** Menembak query DB setiap 15 detik pada setiap tab admin yang terbuka tanpa `.visible`, padahal Echo/Reverb private channels sudah terpasang.
5. **[MEDIUM]:** `WaTemplateIndex::deleteTemplate()` tidak melindungi `is_system` & `render()` menjalankan 5 `COUNT(*)` terpisah; `NotificationTemplate::findActiveByEvent()` (`:141`) tidak memfilter `is_active = true`; `SendWhatsAppMessage.php` mencatat nomor HP mentah ke log; `PageNotifikasiList` menjalankan bulk action secara sinkron & salah urutan `resetForm()` sebelum toast; `config/reverb.php:85` `allowed_origins => ['*']`.

---

## 4. Dokumen Terkait
- [Notification Mechanism](../../mechanisms/notifications.md)
- [Campaigns Extension](../ext-campaigns/README.md)
- [API Endpoints Catalog](../../api/endpoints.md)
