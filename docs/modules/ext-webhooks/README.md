# Extension Module — Outbound Webhooks Hub (`webhooks`)

> **Status Implementasi Terverifikasi: `Implemented` (Stage 4 — `EXT_WEBHOOKS_ENABLED=true` default, `PROP-INT-01`)**

---

## 1. Gambaran Umum & Kontrol 2-Lapis
- **Extension Class:** `app/Extensions/Webhooks/WebhooksExtension.php` (`key = 'webhooks'`, `featureFlagKey = 'module.webhooks'`).
- **Tier 1 Toggle:** `EXT_WEBHOOKS_ENABLED=true` di `config/platform.php`.
- **Migrasi:** `database/migrations/extensions/webhooks/2026_12_05_000012_create_webhooks_tables.php` (**2 tabel:** `webhook_endpoints`, `webhook_deliveries`).

---

## 2. Arsitektur & Kontrol Keamanan
- **Models:**
  - `app/Extensions/Webhooks/Models/WebhookEndpoint.php` — menyimpan signing secret secara terenkripsi (`encrypted` cast), daftar event langganan, dan state circuit breaker (`consecutive_failures`).
  - `app/Extensions/Webhooks/Models/WebhookDelivery.php` — `MassPrunable`, mencatat status HTTP, payload terformat, latency, dan riwayat percobaan untuk replay manual.
- **Dispatcher & Queue Job:**
  - `app/Extensions/Webhooks/Services/WebhookDispatcherService.php` — validasi SSRF ketat via `UrlSafetyValidator::isSafeExternalUrl()`, penandatanganan HMAC-SHA-256 (`X-Webhook-Signature`, `X-Webhook-Timestamp` anti-replay), circuit breaker otomatis, rotasi secret berbasis Sudo Mode, dan replay manual.
  - `app/Extensions/Webhooks/Jobs/DeliverWebhookJob.php` — pengiriman asinkron dengan *exponential backoff* pada antrean terisolasi.
- **Policy & Permissions:** `app/Policies/WebhookPolicy.php` (`webhooks.view`, `webhooks.manage`).
- **Livewire UI:** `app/Livewire/Extensions/Webhooks/WebhookManager.php` (`GET /system/webhooks`, Dual-Theme Light & Dark Mode, deferred shimmer).

---

## 3. Pengujian
- `tests/Feature/Stage4/Step6WebhooksExtensionTest.php` — memverifikasi penandatanganan HMAC, blokir SSRF loopback/private IP, circuit breaker, replay manual, dan otorisasi UI.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Module Catalog](../module-catalog.md)
- [Product Evolution Roadmap](../../roadmap/product-roadmap.md)
