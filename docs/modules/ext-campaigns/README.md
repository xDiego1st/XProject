# Extension Module — Notification Campaigns (`campaigns`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`campaigns`** memungkinkan administrator membuat, menjadwalkan, dan menyiarkan kampanye notifikasi terarah lintas kanal (In-App, Email, WhatsApp WAKU, Broadcast) kepada segmen audiens berdasarkan kriteria peran/pengguna, lengkap dengan pelacakan status per penerima secara asinkron.

- **Tier 1 Gate:** `EXT_CAMPAIGNS_ENABLED` (`config/platform.php:72-75`, `routes/console.php:65`, default `true`)
- **Tier 2 Gate:** `module.campaigns` (`routes/web.php:203`, `config/sidebar.php:118-120`)
- **Extension Class:** `App\Extensions\Campaigns\CampaignsExtension`
- **Status Implementasi:** **Implemented**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension & Service** | `app/Extensions/Campaigns/{CampaignsExtension,CampaignService}.php` |
| **Console & Async Job** | `app/Extensions/Campaigns/Console/DispatchScheduledCampaignsCommand.php` (`campaigns:dispatch`, terjadwal `* * * * * -> withoutOverlapping()` di `routes/console.php:65-70`), `app/Extensions/Campaigns/Jobs/ProcessNotificationCampaignJob.php` (`TrackedJob`) |
| **Livewire UI** | `app/Livewire/Extensions/Campaigns/CampaignManager.php` (`GET /system/campaigns`) |
| **Models & 2 Tables** | `App\Models\NotificationCampaign`, `App\Models\NotificationCampaignRecipient` (`database/migrations/extensions/campaigns/0001_01_14_000000_create_notification_campaigns_tables.php`) |
| **Permissions** | `campaigns.view`, `campaigns.manage` (dicek inline di `CampaignManager`; belum memiliki Eloquent Policy dedicated) |

---

## 3. Temuan Teknis & Kesenjangan Terverifikasi
1. **Uniqueness Gap pada Penerima:** `notification_campaign_recipients` tidak memiliki constraint `UNIQUE(campaign_id, user_id)` atau `UNIQUE(campaign_id, recipient_identifier)` — berisiko duplikasi pengiriman bila terjadi retry parsial.
2. **Missing FK:** `notification_deliveries.campaign_id` pada tabel inti tidak memiliki Foreign Key ke `notification_campaigns.id`.
3. **Unused Extension Point:** `CampaignService::registerAudienceExtension()` (`:51`) mendukung `NotificationAudienceExtensionContract`, namun saat ini belum ada implementasi audiens kustom yang terdaftar.
4. **Dampak Bug Upstream:** Karena bergantung pada `NotificationOrchestrator`, kegagalan kanal sementara tidak akan di-retry otomatis oleh queue worker sebelum bug swallow-exception di `NotificationOrchestrator` diperbaiki.

---

## 4. Dokumen Terkait
- [Core Notifications Module](../core-notifications/README.md)
- [Notification Mechanism](../../mechanisms/notifications.md)
- [Scheduling Operations](../../operations/scheduling.md)
