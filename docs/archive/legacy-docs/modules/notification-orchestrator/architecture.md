# Arsitektur Intelligent Notification Center & Waku WhatsApp Integration

## 1. Ringkasan Eksekutif

Sistem ini mengorkestrasi komunikasi multi-saluran terpadu (**In-App Notifications** via Pusher/Echo & Database, serta **WhatsApp Notifications** via Waku Provider) untuk seluruh siklus hidup data survei (*survey lifecycle*) dan kampanye operasional (*campaign manager*) di lingkungan Pemerintah Kota Pekanbaru.

```
┌─────────────────────────────────────────────────────────────┐
│                       BUSINESS LOGIC                        │
│ (Survey Lifecycle / Campaign Manager / System Broadcasting) │
└──────────────────────────────┬──────────────────────────────┘
                               │ Domain Events / Service Calls
                               ▼
┌─────────────────────────────────────────────────────────────┐
│                 NOTIFICATION ORCHESTRATOR                   │
│        (App\Services\Notifications\NotificationOrchestrator) │
├──────────────────────────────┬──────────────────────────────┤
│  - Idempotency sha256 Guard │  - Missing Phone Fallback    │
│  - After-Commit Dispatch    │  - PII Protection & Masking  │
└──────────────┬───────────────┴──────────────┬───────────────┘
               │                              │
               ▼                              ▼
┌──────────────────────────────┐┌──────────────────────────────┐
│       IN-APP CHANNEL         ││       WHATSAPP CHANNEL       │
│  - Database (notifications)  ││  - Queue: 'notifications'    │
│  - Real-time Broadcast       ││  - Provider: Waku (xdiego1st)│
│    (Private Pusher Channel)  ││  - Idempotency & Retry Log   │
└──────────────────────────────┘└──────────────────────────────┘
```

---

## 2. Komponen Utama

### A. Survey Lifecycle Service (`App\Services\Survey\SurveyLifecycleService`)
- Menjamin sentralisasi transisi status survei dari seluruh *entry point* (API mobile, Map View Kependudukan, Detail Blok Persil, Bulk Action, dan Revision Resubmit).
- Menghindari *race condition* dan menjamin setiap perubahan status tersimpan di `form_answer_workflow_states` dan dicatat ke `form_answer_workflow_histories`.
- Memicu Domain Events secara aman melalui hook `DB::afterCommit(...)`.

### B. Notification Orchestrator (`App\Services\Notifications\NotificationOrchestrator`)
- Mengorkestrasi pengiriman transaksional dan kampanye ke kanal In-App dan WhatsApp.
- Mengelola kunci idempotency deterministik (`sha256`) untuk mencegah duplikasi pesan saat *retry* atau pemanggilan berulang.
- Mengisolasi kegagalan nomor telepon tanpa membatalkan transaksi status survei di database.

### C. Dynamic Audience Builder (`App\Services\Notifications\DynamicAudienceBuilder`)
- Mengompilasi filter audiens multi-kriteria berbasis allowlist ketat (`AudienceFieldRegistry`), mencegah injeksi *raw SQL*.
- Menghitung agregasi statistik survei (total, ditolak, terverifikasi) dan pencapaian target KPI dalam *single SQL query* tanpa masalah N+1.
- Menerapkan pembatasan hierarki wilayah (*regional scoping*) otomatis bagi Admin Kelurahan dan Kecamatan.

### D. Campaign Manager (`App\Services\Notifications\CampaignService`)
- Mengelola siklus hidup kampanye: `draft` → `scheduled` / `queued` → `processing` → `completed` / `partially_failed` / `failed` / `cancelled`.
- Mengambil *snapshot* penerima secara permanen di tabel `notification_campaign_recipients` saat diluncurkan.
- Memungkinkan *selective retry* yang hanya memproses ulang penerima gagal tanpa menduplikasi penerima yang telah sukses terkirim.

---

## 3. Prinsip Keamanan & Integritas Data

1. **Anti-PII Protection**: Variabel sensitif warga (seperti `{nik}`, `{kk}`, `{no_kk}`) dilarang keras dan diblokir secara otomatis oleh `TemplateRenderer`.
2. **Phone Masking**: Nomor ponsel penerima selalu disamarkan (contoh: `0812****7890`) baik di antarmuka tabel maupun di log pengiriman.
3. **Transactional Safety**: Pengiriman pesan keluar hanya dilakukan setelah transaksi database berhasil di-*commit*. Jika terjadi *rollback*, pesan tidak akan pernah keluar.
