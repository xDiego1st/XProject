# PRD-09: Sistem Notifikasi WhatsApp Terpusat

> **Document ID:** PRD-SELARAS-09  
> **Version:** 1.0.0  
> **Status:** Draft  
> **Created:** 2026-10-28  
> **Author:** AI Assistant  
> **Stakeholders:** Kepala UPT PAL, Admin UPT PAL, Tim Pengembang  

---

## Daftar Isi

1. [Executive Summary](#1-executive-summary)
2. [Latar Belakang & Analisis Situasi](#2-latar-belakang--analisis-situasi)
3. [Tujuan & Sasaran](#3-tujuan--sasaran)
4. [Arsitektur Solusi](#4-arsitektur-solusi)
5. [Konfigurasi Terpusat — `config/wa-notifications.php`](#5-konfigurasi-terpusat--configwa-notificationsphp)
6. [Matriks Notifikasi Lengkap](#6-matriks-notifikasi-lengkap)
7. [Template Pesan per Event](#7-template-pesan-per-event)
8. [Spesifikasi Teknis](#8-spesifikasi-teknis)
9. [Alur Kerja & Sequence Diagram](#9-alur-kerja--sequence-diagram)
10. [Role-Based Notification Matrix](#10-role-based-notification-matrix)
11. [Penanganan Error & Fallback](#11-penanganan-error--fallback)
12. [Keamanan & Privasi](#12-keamanan--privasi)
13. [Metrik Keberhasilan](#13-metrik-keberhasilan)
14. [Rencana Implementasi](#14-rencana-implementasi)
15. [Risiko & Mitigasi](#15-risiko--mitigasi)
16. [Lampiran](#16-lampiran)

---

## 1. Executive Summary

Sistem SELARAS (Layanan Lumpur Tinja Terpadu) saat ini telah terintegrasi dengan platform **WhatsApp Integration** (`xdiego1st/wa-integration` v1.2.6) melalui facade `WhatsApp::send()`. Namun, fitur pengiriman pesan WhatsApp **belum diaktifkan** — seluruh kode HTTP pada `SendWhatsAppMessage` job masih di-comment-out, dan tidak ada satu pun transisi status pengajuan yang mengirim notifikasi WhatsApp ke pelanggan maupun petugas internal.

PRD ini mendefinisikan **Sistem Notifikasi WhatsApp Terpusat** yang:

- Mengirim notifikasi otomatis ke **Pelanggan (USER)** pada setiap perubahan status pengajuan
- Mengirim notifikasi ke **Petugas Internal** (Admin UPT PAL, Kepala UPT PAL, Operator, Pemeriksa IPAL) saat ada aksi yang membutuhkan persetujuan atau perhatian mereka
- Menggunakan **satu file konfigurasi tunggal** (`config/wa-notifications.php`) untuk mengelola seluruh template pesan, penerima, dan pengaturan — sehingga mudah diubah tanpa menyentuh kode
- Memanfaatkan **infrastruktur yang sudah ada**: facade `WhatsApp::send()`, queue `notifications`, dan `LlttNotificationService`

---

## 2. Latar Belakang & Analisis Situasi

### 2.1 Kondisi Saat Ini

| Aspek | Status |
|-------|--------|
| Package WA Integration | ✅ Terpasang (`xdiego1st/wa-integration` v1.2.6) |
| Facade `WhatsApp::send()` | ✅ Tersedia, mendukung `send()`, `sendMedia()`, `sendImage()`, `sendDocument()` |
| Dashboard WA (`/waku/dashboard`) | ✅ Aktif, QR scanning & session management tersedia |
| Config `config/waku.php` | ✅ Lengkap (base_url, app_id, api_key, webhook, dll.) |
| Job `SendWhatsAppMessage` | ⚠️ Ada tapi **semua kode HTTP di-comment-out** |
| Notifikasi WA ke Pelanggan | ❌ **Tidak ada** — zero WA messages dikirim pada status transitions |
| Notifikasi WA ke Petugas | ❌ **Tidak ada** |
| In-app Notification | ✅ Berjalan via `LlttNotificationService` + broadcasting Reverb |
| Template Pesan Terpusat | ❌ Tidak ada config file — pesan hardcoded di komponen |

### 2.2 Alur Pengajuan Layanan (Status Flow)

```
DIAJUKAN ──→ DIVERIFIKASI ──→ DITUGASKAN ──→ DALAM_PERJALANAN
                │                   │              │
                │                   │              ↓
            DITOLAK            (SPK Review)    SAMPAI_LOKASI
                                    │              │
                                    │              ↓
                               (Revisi →      PROSES_PENGERJAAN
                              DIVERIFIKASI)        │
                                                   ↓
                                           PENGERJAAN_SELESAI
                                                   │
                                                   ↓
                                          MENUNGGU_PEMBAYARAN
                                                   │
                                                   ↓
                                           PEMBAYARAN_LUNAS
                                                   │
                                                   ↓
                                              (Manifest)
                                                   │
                                                   ↓
                                               SELESAI
```

### 2.3 Stakeholder & Role

| # | Role | Level | Fungsi Utama |
|---|------|-------|-------------|
| 1 | **SUPER-ADMIN** | 5 | Superuser sistem |
| 2 | **Kepala UPT PAL** | 4 | Persetujuan SPK & Manifest, dashboard eksekutif |
| 3 | **ADMIN** | 4 | Administrator sistem |
| 4 | **Admin UPT PAL** | 3 | Verifikasi pengajuan, penugasan, invoice, operasional harian |
| 5 | **Pemeriksa IPAL** | 2 | Verifikasi manifest IPAL dumping |
| 6 | **Operator** | 2 | Eksekusi lapangan, update status perjalanan |
| 7 | **USER** | 1 | Pelanggan / Warga — membuat pengajuan, menerima layanan |

### 2.4 Gap Notifikasi yang Teridentifikasi

| Transisi Status | Notif In-App | Notif WA ke Pelanggan | Notif WA ke Petugas |
|-----------------|:---:|:---:|:---:|
| Pengajuan Dibuat (→ DIAJUKAN) | ✅ Admin | ❌ | ❌ |
| Diverifikasi (→ DIVERIFIKASI) | ❌ | ❌ | ❌ |
| Ditolak (→ DITOLAK) | ❌ | ❌ | ❌ |
| Dibatalkan (→ DIBATALKAN) | ❌ | ❌ | ❌ |
| SPK Diterbitkan (→ DITUGASKAN) | ✅ Kepala UPT | ❌ | ❌ |
| SPK Disetujui Kepala UPT | ✅ Operator + Admin | ❌ | ❌ |
| SPK Ditolak/Revisi Kepala UPT | ✅ Admin | ❌ | ❌ |
| Dalam Perjalanan | ❌ | ❌ | ❌ |
| Sampai Lokasi | ❌ | ❌ | ❌ |
| Proses Pengerjaan | ❌ | ❌ | ❌ |
| Pengerjaan Selesai | ❌ | ❌ | ❌ |
| Invoice Terbit (→ MENUNGGU_PEMBAYARAN) | ❌ | ❌ | ❌ |
| Pembayaran Lunas | ❌ | ❌ | ❌ |
| Manifest Diterbitkan | ❌ | ❌ | ❌ |
| Dibatalkan Armada | ❌ | ❌ | ❌ |
| Tiket Langganan Otomatis | ✅ Customer + Admin | ❌ | ❌ |
| Registrasi User Baru | ❌ (WA ada tapi disabled) | ❌ | ❌ |

> **Kesimpulan:** Dari 17 event penting, **0 (nol)** yang mengirim notifikasi WhatsApp.

---

## 3. Tujuan & Sasaran

### 3.1 Tujuan Utama

1. **Meningkatkan transparansi** — Pelanggan mengetahui setiap perkembangan pengajuannya secara real-time melalui WhatsApp
2. **Mempercepat respons petugas** — Petugas yang memiliki tugas persetujuan mendapat notifikasi instan ke WA pribadi
3. **Sentralisasi konfigurasi** — Seluruh template pesan, toggle on/off, dan penerima dikelola dari **satu file** (`config/wa-notifications.php`)
4. **Memanfaatkan infrastruktur existing** — Menggunakan `WhatsApp::send()` facade yang sudah terpasang

### 3.2 Key Results

| KR | Target | Metrik |
|----|--------|--------|
| KR-1 | 100% status transition mengirim notifikasi WA | Coverage audit |
| KR-2 | < 5 detik latency dari status change ke WA terkirim | Queue monitoring |
| KR-3 | Semua template pesan dapat diubah tanpa deploy ulang | Config file + cache clear |
| KR-4 | Fallback graceful jika WA session tidak terhubung | Error log, no crash |

---

## 4. Arsitektur Solusi

### 4.1 Diagram Arsitektur

```
┌─────────────────────────────────────────────────────────────────┐
│                        SELARAS Application                       │
│                                                                   │
│  ┌──────────────┐    ┌─────────────────────┐    ┌──────────────┐ │
│  │  Livewire     │    │ WaNotificationService│    │ config/      │ │
│  │  Components   │───→│  (Orchestrator)      │←───│ wa-notif..   │ │
│  │              │    │                     │    │ .php         │ │
│  │  - Booking   │    │  resolve template   │    │              │ │
│  │  - Dashboard │    │  resolve recipients │    │ • templates  │ │
│  │  - Assignment│    │  check enabled      │    │ • recipients │ │
│  │  - Manifest  │    │  dispatch job       │    │ • toggles    │ │
│  └──────────────┘    └────────┬────────────┘    └──────────────┘ │
│                               │                                   │
│                    ┌──────────▼──────────┐                        │
│                    │ SendWhatsAppNotif    │                        │
│                    │ (Queued Job)         │                        │
│                    │ queue: notifications │                        │
│                    └──────────┬──────────┘                        │
│                               │                                   │
│                    ┌──────────▼──────────┐                        │
│                    │ WhatsApp::send()     │                        │
│                    │ (wa-integration)     │                        │
│                    └──────────┬──────────┘                        │
│                               │                                   │
└───────────────────────────────┼───────────────────────────────────┘
                                │ HTTP API
                     ┌──────────▼──────────┐
                     │ WA Integration       │
                     │ Platform (NestJS)    │
                     │ Baileys Engine       │
                     └──────────┬──────────┘
                                │
                     ┌──────────▼──────────┐
                     │ WhatsApp Network     │
                     │ (End User Device)    │
                     └─────────────────────┘
```

### 4.2 Prinsip Desain

1. **Single Source of Truth** — Semua pesan, penerima, dan toggle ada di `config/wa-notifications.php`
2. **Event-Driven** — Notifikasi dipicu oleh perubahan `status_key` pada model `LlttSubmission` (melalui model event `updated`) dan aksi spesifik
3. **Queue-Based** — Semua pengiriman melalui queued job agar tidak blocking
4. **Graceful Degradation** — Jika WA session tidak aktif, log warning tapi tidak throw exception
5. **Idempotent** — Setiap notifikasi memiliki idempotency key agar tidak dikirim duplikat

---

## 5. Konfigurasi Terpusat — `config/wa-notifications.php`

File ini adalah **satu-satunya tempat** untuk mengelola seluruh aspek notifikasi WhatsApp. Struktur lengkap:

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Global Switch
    |--------------------------------------------------------------------------
    | Master toggle untuk mengaktifkan/menonaktifkan seluruh sistem
    | notifikasi WhatsApp. Jika false, tidak ada WA yang terkirim.
    */
    'enabled' => env('WA_NOTIFICATIONS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Umum
    |--------------------------------------------------------------------------
    */
    'settings' => [
        // Nama instansi yang tampil di pesan
        'app_name'     => env('WA_APP_NAME', 'UPT PAL Kota Pekanbaru'),

        // Nomor WA resmi (untuk info di pesan)
        'contact_phone' => env('WA_CONTACT_PHONE', '6281234567890'),

        // URL base aplikasi
        'app_url'      => env('APP_URL', 'https://surveyor.pekanbaru.go.id'),

        // Queue yang digunakan
        'queue'        => env('WA_NOTIFICATION_QUEUE', 'notifications'),

        // Retry configuration
        'max_retries'  => 5,
        'retry_delays' => [60, 60, 120, 300], // detik

        // Jam operasional (di luar jam ini, pesan ditunda ke pagi)
        'operating_hours' => [
            'enabled'    => false,
            'start_hour' => 7,  // 07:00
            'end_hour'   => 21, // 21:00
            'timezone'   => 'Asia/Jakarta',
        ],

        // Rate limiting per nomor tujuan
        'rate_limit' => [
            'enabled'          => true,
            'max_per_minute'   => 5,
            'max_per_hour'     => 30,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Header & Footer Template Global
    |--------------------------------------------------------------------------
    | Digunakan sebagai pembuka/penutup setiap pesan.
    | Placeholder: {app_name}, {contact_phone}, {app_url}
    */
    'header' => "🏛️ *{app_name}*\n━━━━━━━━━━━━━━━━━━━\n",

    'footer' => "\n━━━━━━━━━━━━━━━━━━━\n"
              . "📞 Hubungi kami: wa.me/{contact_phone}\n"
              . "🌐 {app_url}\n"
              . "_Pesan otomatis, mohon tidak membalas._",

    /*
    |--------------------------------------------------------------------------
    | Notifikasi untuk PELANGGAN (USER)
    |--------------------------------------------------------------------------
    | Setiap key = event identifier yang dipanggil oleh WaNotificationService.
    |
    | Placeholder yang tersedia di semua template:
    |   {customer_name}  — Nama pelanggan
    |   {ticket_number}  — Nomor tiket pengajuan
    |   {service_name}   — Nama layanan (misal: "Penyedotan Lumpur Tinja")
    |   {address}        — Alamat layanan
    |   {date}           — Tanggal event
    |   {time}           — Waktu event
    |   {app_name}       — Nama instansi
    |   {app_url}        — URL aplikasi
    |   {tracking_url}   — URL tracking pengajuan
    */
    'customer' => [

        // ─── PENGAJUAN ──────────────────────────────────
        'submission_created' => [
            'enabled' => true,
            'message' => "✅ *Pengajuan Berhasil Diterima*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Pengajuan layanan *{service_name}* Anda telah kami terima.\n\n"
                       . "📋 No. Tiket: *{ticket_number}*\n"
                       . "📍 Alamat: {address}\n"
                       . "📅 Tanggal: {date}\n\n"
                       . "Pengajuan Anda akan segera diverifikasi oleh Admin UPT PAL.\n"
                       . "Pantau status pengajuan Anda di:\n"
                       . "🔗 {tracking_url}",
        ],

        // ─── VERIFIKASI ─────────────────────────────────
        'submission_verified' => [
            'enabled' => true,
            'message' => "✅ *Pengajuan Diverifikasi*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Pengajuan *{ticket_number}* untuk layanan *{service_name}* telah *diverifikasi* oleh Admin.\n\n"
                       . "Langkah selanjutnya: Penugasan armada dan penerbitan SPK.\n"
                       . "Kami akan memberitahu Anda setelah armada ditugaskan.\n\n"
                       . "🔗 {tracking_url}",
        ],

        // ─── DITOLAK ────────────────────────────────────
        'submission_rejected' => [
            'enabled' => true,
            // Placeholder tambahan: {rejection_reason}
            'message' => "❌ *Pengajuan Ditolak*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Mohon maaf, pengajuan *{ticket_number}* untuk layanan *{service_name}* *tidak dapat diproses*.\n\n"
                       . "📝 Alasan: _{rejection_reason}_\n\n"
                       . "Silakan ajukan kembali setelah memperbaiki persyaratan, atau hubungi kami untuk informasi lebih lanjut.\n\n"
                       . "📞 wa.me/{contact_phone}",
        ],

        // ─── DIBATALKAN ─────────────────────────────────
        'submission_cancelled' => [
            'enabled' => true,
            // Placeholder tambahan: {cancel_reason}
            'message' => "🚫 *Pengajuan Dibatalkan*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Pengajuan *{ticket_number}* untuk layanan *{service_name}* telah *dibatalkan*.\n\n"
                       . "📝 Keterangan: _{cancel_reason}_\n\n"
                       . "Jika Anda merasa ini adalah kesalahan, silakan hubungi kami.\n\n"
                       . "📞 wa.me/{contact_phone}",
        ],

        // ─── ARMADA DITUGASKAN (SPK Terbit) ─────────────
        'armada_assigned' => [
            'enabled' => true,
            // Placeholder tambahan: {operator_name}, {armada_plate}, {estimated_date}
            'message' => "🚛 *Armada Telah Ditugaskan*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Kabar baik! Armada telah ditugaskan untuk pengajuan *{ticket_number}*.\n\n"
                       . "👤 Operator: {operator_name}\n"
                       . "🚛 Kendaraan: {armada_plate}\n"
                       . "📅 Estimasi Tanggal: {estimated_date}\n\n"
                       . "Kami akan memberitahu Anda saat armada dalam perjalanan.\n\n"
                       . "🔗 {tracking_url}",
        ],

        // ─── DALAM PERJALANAN ────────────────────────────
        'armada_on_the_way' => [
            'enabled' => true,
            // Placeholder tambahan: {operator_name}, {operator_phone}
            'message' => "🚗 *Armada Dalam Perjalanan*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Armada kami sedang *dalam perjalanan* menuju lokasi Anda untuk pengajuan *{ticket_number}*.\n\n"
                       . "👤 Operator: {operator_name}\n"
                       . "📞 Hubungi Operator: wa.me/{operator_phone}\n\n"
                       . "Mohon pastikan akses ke lokasi tersedia.\n\n"
                       . "📍 Lacak armada: {tracking_url}",
        ],

        // ─── SAMPAI LOKASI ──────────────────────────────
        'armada_arrived' => [
            'enabled' => true,
            'message' => "📍 *Armada Tiba di Lokasi*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Armada kami telah *tiba di lokasi* untuk pengajuan *{ticket_number}*.\n\n"
                       . "Operator kami akan segera memulai pengerjaan.\n"
                       . "Mohon berkoordinasi dengan petugas di lapangan.",
        ],

        // ─── PROSES PENGERJAAN ──────────────────────────
        'work_in_progress' => [
            'enabled' => true,
            'message' => "⚙️ *Pengerjaan Dimulai*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Proses pengerjaan layanan *{service_name}* untuk pengajuan *{ticket_number}* telah *dimulai*.\n\n"
                       . "Mohon tunggu hingga pengerjaan selesai.",
        ],

        // ─── PENGERJAAN SELESAI ─────────────────────────
        'work_completed' => [
            'enabled' => true,
            'message' => "✅ *Pengerjaan Selesai*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Pengerjaan layanan *{service_name}* untuk pengajuan *{ticket_number}* telah *selesai*.\n\n"
                       . "Tahap selanjutnya adalah penerbitan invoice dan proses pembayaran retribusi.\n"
                       . "Kami akan segera menginformasikan detail tagihan Anda.",
        ],

        // ─── INVOICE / TAGIHAN TERBIT ───────────────────
        'invoice_issued' => [
            'enabled' => true,
            // Placeholder tambahan: {invoice_number}, {total_amount}, {payment_method}
            'message' => "💰 *Tagihan Retribusi Terbit*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Tagihan retribusi untuk pengajuan *{ticket_number}* telah diterbitkan.\n\n"
                       . "📄 No. Invoice: *{invoice_number}*\n"
                       . "💵 Total Tagihan: *Rp {total_amount}*\n\n"
                       . "Silakan lakukan pembayaran melalui metode yang tersedia.\n"
                       . "Hubungi kami jika memerlukan bantuan.\n\n"
                       . "📞 wa.me/{contact_phone}",
        ],

        // ─── PEMBAYARAN LUNAS ───────────────────────────
        'payment_confirmed' => [
            'enabled' => true,
            // Placeholder tambahan: {invoice_number}, {total_amount}, {payment_date}
            'message' => "💚 *Pembayaran Dikonfirmasi*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Pembayaran untuk pengajuan *{ticket_number}* telah *dikonfirmasi lunas*.\n\n"
                       . "📄 No. Invoice: *{invoice_number}*\n"
                       . "💵 Nominal: *Rp {total_amount}*\n"
                       . "📅 Tanggal Bayar: {payment_date}\n\n"
                       . "Terima kasih atas pembayarannya. 🙏",
        ],

        // ─── MANIFEST DITERBITKAN ───────────────────────
        'manifest_issued' => [
            'enabled' => true,
            // Placeholder tambahan: {manifest_number}
            'message' => "📋 *Manifest Diterbitkan*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Manifest untuk pengajuan *{ticket_number}* telah diterbitkan.\n\n"
                       . "📄 No. Manifest: *{manifest_number}*\n\n"
                       . "Dokumen ini merupakan bukti resmi pengelolaan lumpur tinja yang sesuai prosedur.",
        ],

        // ─── LAYANAN SELESAI ────────────────────────────
        'service_completed' => [
            'enabled' => true,
            'message' => "🎉 *Layanan Selesai*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Seluruh proses layanan *{service_name}* untuk pengajuan *{ticket_number}* telah *selesai sepenuhnya*.\n\n"
                       . "Terima kasih telah menggunakan layanan {app_name}.\n"
                       . "Kami berharap Anda puas dengan pelayanan kami. 🙏\n\n"
                       . "📝 Jika ada keluhan, silakan hubungi:\n"
                       . "📞 wa.me/{contact_phone}",
        ],

        // ─── DIBATALKAN OLEH ARMADA ─────────────────────
        'cancelled_by_operator' => [
            'enabled' => true,
            // Placeholder tambahan: {cancel_reason}
            'message' => "⚠️ *Pengajuan Dibatalkan oleh Armada*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Mohon maaf, pengajuan *{ticket_number}* *dibatalkan oleh operator* di lapangan.\n\n"
                       . "📝 Alasan: _{cancel_reason}_\n\n"
                       . "Tim kami akan menghubungi Anda untuk penjadwalan ulang.\n\n"
                       . "📞 wa.me/{contact_phone}",
        ],

        // ─── TIKET LANGGANAN OTOMATIS ───────────────────
        'subscription_ticket_generated' => [
            'enabled' => true,
            // Placeholder tambahan: {subscription_period}, {next_service_date}
            'message' => "🔄 *Tiket Layanan Berkala Diterbitkan*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Tiket layanan berkala Anda untuk *{service_name}* telah otomatis diterbitkan.\n\n"
                       . "📋 No. Tiket: *{ticket_number}*\n"
                       . "📅 Periode: {subscription_period}\n\n"
                       . "Pengajuan ini akan segera diproses oleh tim kami.\n\n"
                       . "🔗 {tracking_url}",
        ],

        // ─── REGISTRASI BERHASIL ────────────────────────
        'registration_welcome' => [
            'enabled' => true,
            // Placeholder tambahan: {username}
            'message' => "👋 *Selamat Datang di {app_name}!*\n\n"
                       . "Halo {customer_name},\n\n"
                       . "Akun Anda telah berhasil dibuat.\n\n"
                       . "🆔 Username: *{username}*\n\n"
                       . "Anda kini dapat mengajukan layanan pengelolaan lumpur tinja melalui:\n"
                       . "🌐 {app_url}\n\n"
                       . "Jika ada pertanyaan, hubungi kami:\n"
                       . "📞 wa.me/{contact_phone}",
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifikasi untuk PETUGAS INTERNAL
    |--------------------------------------------------------------------------
    | Dikirim ke role-role tertentu berdasarkan aksi yang memerlukan perhatian.
    |
    | Placeholder tambahan khusus petugas:
    |   {actor_name}     — Nama petugas yang melakukan aksi
    |   {actor_role}     — Role petugas yang melakukan aksi
    |   {dashboard_url}  — URL dashboard tujuan
    */
    'internal' => [

        // ─── PENGAJUAN BARU MASUK → Admin UPT PAL ──────
        'new_submission' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL', 'ADMIN'],
            'message' => "📥 *Pengajuan Baru Masuk*\n\n"
                       . "Pengajuan baru telah diterima dan memerlukan verifikasi.\n\n"
                       . "📋 No. Tiket: *{ticket_number}*\n"
                       . "👤 Pemohon: {customer_name}\n"
                       . "🏷️ Layanan: {service_name}\n"
                       . "📍 Alamat: {address}\n"
                       . "📅 Tanggal: {date}\n\n"
                       . "🔗 Verifikasi: {dashboard_url}",
        ],

        // ─── SPK PERLU PERSETUJUAN → Kepala UPT PAL ────
        'spk_needs_approval' => [
            'enabled' => true,
            'recipients' => ['Kepala UPT PAL'],
            'message' => "📝 *SPK Menunggu Persetujuan*\n\n"
                       . "SPK baru telah diterbitkan dan memerlukan tanda tangan Anda.\n\n"
                       . "📄 No. SPK: *{spk_number}*\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "👤 Pemohon: {customer_name}\n"
                       . "🏷️ Layanan: {service_name}\n"
                       . "🛠️ Diterbitkan oleh: {actor_name}\n\n"
                       . "🔗 Tinjau & setujui: {dashboard_url}",
        ],

        // ─── SPK DISETUJUI → Operator & Admin ──────────
        'spk_approved' => [
            'enabled' => true,
            'recipients' => ['_operator_', 'Admin UPT PAL'],
            // '_operator_' = operator yang ditugaskan (dinamis, bukan role)
            'message' => "✅ *SPK Disetujui — Siap Bertugas*\n\n"
                       . "SPK telah disetujui oleh Kepala UPT PAL.\n\n"
                       . "📄 No. SPK: *{spk_number}*\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "👤 Pelanggan: {customer_name}\n"
                       . "📍 Alamat: {address}\n"
                       . "📅 Jadwal: {estimated_date}\n\n"
                       . "🔗 Detail tugas: {dashboard_url}",
        ],

        // ─── SPK DITOLAK / REVISI → Admin UPT PAL ──────
        'spk_rejected' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL', 'ADMIN'],
            // Placeholder tambahan: {rejection_reason}
            'message' => "🔄 *SPK Ditolak — Perlu Revisi*\n\n"
                       . "SPK telah ditolak oleh Kepala UPT PAL dan dikembalikan untuk revisi.\n\n"
                       . "📄 No. SPK: *{spk_number}*\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "📝 Alasan: _{rejection_reason}_\n\n"
                       . "Pengajuan dikembalikan ke status DIVERIFIKASI.\n\n"
                       . "🔗 Perbaiki: {dashboard_url}",
        ],

        // ─── AUTO-TTD TEREKSEKUSI → Kepala UPT PAL & Admin
        'auto_ttd_executed' => [
            'enabled' => true,
            'recipients' => ['Kepala UPT PAL', 'Admin UPT PAL'],
            // Placeholder tambahan: {doc_type}, {doc_number}
            'message' => "🤖 *Auto-TTD Tereksekusi*\n\n"
                       . "Dokumen telah ditandatangani otomatis oleh sistem Auto-TTD.\n\n"
                       . "📄 Jenis: *{doc_type}*\n"
                       . "📋 Nomor: *{doc_number}*\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "⏰ Waktu: {date} {time}\n\n"
                       . "🔗 Detail: {dashboard_url}",
        ],

        // ─── UPDATE STATUS LAPANGAN → Admin UPT PAL ─────
        'field_status_update' => [
            'enabled' => false, // default off, bisa terlalu banyak
            'recipients' => ['Admin UPT PAL'],
            // Placeholder tambahan: {old_status}, {new_status}
            'message' => "📊 *Update Status Lapangan*\n\n"
                       . "Status pengajuan *{ticket_number}* diperbarui oleh operator.\n\n"
                       . "📋 Status: {old_status} → *{new_status}*\n"
                       . "👤 Operator: {actor_name}\n"
                       . "⏰ Waktu: {date} {time}",
        ],

        // ─── PENGERJAAN SELESAI → Admin UPT PAL ────────
        'work_completed_admin' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL'],
            'message' => "✅ *Pengerjaan Selesai — Perlu Invoice*\n\n"
                       . "Pengerjaan lapangan untuk tiket *{ticket_number}* telah selesai.\n\n"
                       . "👤 Pelanggan: {customer_name}\n"
                       . "🏷️ Layanan: {service_name}\n\n"
                       . "Silakan terbitkan invoice retribusi.\n\n"
                       . "🔗 Buat invoice: {dashboard_url}",
        ],

        // ─── PEMBAYARAN MASUK → Admin UPT PAL ──────────
        'payment_received_admin' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL'],
            // Placeholder tambahan: {invoice_number}, {total_amount}
            'message' => "💰 *Pembayaran Dikonfirmasi*\n\n"
                       . "Pembayaran untuk tiket *{ticket_number}* telah dikonfirmasi.\n\n"
                       . "📄 Invoice: *{invoice_number}*\n"
                       . "💵 Nominal: *Rp {total_amount}*\n\n"
                       . "Selanjutnya: Penerbitan manifest.\n\n"
                       . "🔗 {dashboard_url}",
        ],

        // ─── MANIFEST PERLU TTD KEPALA UPT ──────────────
        'manifest_needs_approval' => [
            'enabled' => true,
            'recipients' => ['Kepala UPT PAL', 'Pemeriksa IPAL'],
            // Placeholder tambahan: {manifest_number}
            'message' => "📋 *Manifest Menunggu Verifikasi*\n\n"
                       . "Manifest telah diterbitkan dan memerlukan verifikasi.\n\n"
                       . "📄 No. Manifest: *{manifest_number}*\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "👤 Pelanggan: {customer_name}\n\n"
                       . "🔗 Tinjau: {dashboard_url}",
        ],

        // ─── DIBATALKAN ARMADA → Admin UPT PAL ──────────
        'cancelled_by_operator_admin' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL', 'ADMIN'],
            // Placeholder tambahan: {cancel_reason}
            'message' => "⚠️ *Misi Dibatalkan Operator*\n\n"
                       . "Operator membatalkan misi di lapangan.\n\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "👤 Pelanggan: {customer_name}\n"
                       . "👤 Operator: {actor_name}\n"
                       . "📝 Alasan: _{cancel_reason}_\n\n"
                       . "Diperlukan tindak lanjut penjadwalan ulang.\n\n"
                       . "🔗 {dashboard_url}",
        ],

        // ─── TIKET LANGGANAN OTOMATIS → Admin ───────────
        'subscription_ticket_admin' => [
            'enabled' => true,
            'recipients' => ['Admin UPT PAL'],
            'message' => "🔄 *Tiket Langganan Otomatis*\n\n"
                       . "Sistem telah menerbitkan tiket layanan berkala.\n\n"
                       . "📋 Tiket: *{ticket_number}*\n"
                       . "👤 Pelanggan: {customer_name}\n"
                       . "🏷️ Layanan: {service_name}\n\n"
                       . "Silakan verifikasi dan proses.\n\n"
                       . "🔗 {dashboard_url}",
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mapping Status Key → Event Identifier
    |--------------------------------------------------------------------------
    | Mapping otomatis dari perubahan status_key ke event identifier.
    | Digunakan oleh WaNotificationService saat mendeteksi status change.
    */
    'status_event_map' => [
        'DIAJUKAN'             => ['customer' => 'submission_created',    'internal' => 'new_submission'],
        'DIVERIFIKASI'         => ['customer' => 'submission_verified',   'internal' => null],
        'DITOLAK'              => ['customer' => 'submission_rejected',   'internal' => null],
        'DIBATALKAN'           => ['customer' => 'submission_cancelled',  'internal' => null],
        'DITUGASKAN'           => ['customer' => 'armada_assigned',       'internal' => 'spk_needs_approval'],
        'DALAM_PERJALANAN'     => ['customer' => 'armada_on_the_way',     'internal' => 'field_status_update'],
        'SAMPAI_LOKASI'        => ['customer' => 'armada_arrived',        'internal' => 'field_status_update'],
        'PROSES_PENGERJAAN'    => ['customer' => 'work_in_progress',      'internal' => 'field_status_update'],
        'PENGERJAAN_SELESAI'   => ['customer' => 'work_completed',        'internal' => 'work_completed_admin'],
        'MENUNGGU_PEMBAYARAN'  => ['customer' => 'invoice_issued',        'internal' => null],
        'PEMBAYARAN_LUNAS'     => ['customer' => 'payment_confirmed',     'internal' => 'payment_received_admin'],
        'SELESAI'              => ['customer' => 'service_completed',     'internal' => null],
        'Dibatalkan Armada'    => ['customer' => 'cancelled_by_operator', 'internal' => 'cancelled_by_operator_admin'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifikasi Aksi Khusus (Bukan Status Change)
    |--------------------------------------------------------------------------
    | Event yang dipicu bukan oleh perubahan status, melainkan aksi spesifik.
    */
    'action_events' => [
        'spk_approved',
        'spk_rejected',
        'auto_ttd_executed',
        'manifest_needs_approval',
        'subscription_ticket_generated',
        'subscription_ticket_admin',
        'registration_welcome',
    ],
];
```

---

## 6. Matriks Notifikasi Lengkap

### 6.1 Notifikasi ke Pelanggan

| # | Event | Trigger | Status Key | Pesan Inti |
|---|-------|---------|-----------|------------|
| 1 | `submission_created` | Pelanggan membuat pengajuan | DIAJUKAN | Pengajuan diterima, no. tiket |
| 2 | `submission_verified` | Admin verifikasi | DIVERIFIKASI | Pengajuan diverifikasi |
| 3 | `submission_rejected` | Admin tolak | DITOLAK | Pengajuan ditolak + alasan |
| 4 | `submission_cancelled` | Admin/Sistem batalkan | DIBATALKAN | Pengajuan dibatalkan |
| 5 | `armada_assigned` | Admin terbitkan SPK | DITUGASKAN | Armada ditugaskan + info operator |
| 6 | `armada_on_the_way` | Operator update status | DALAM_PERJALANAN | Armada dalam perjalanan |
| 7 | `armada_arrived` | Operator update status | SAMPAI_LOKASI | Armada tiba |
| 8 | `work_in_progress` | Operator update status | PROSES_PENGERJAAN | Pengerjaan dimulai |
| 9 | `work_completed` | Admin/Operator selesaikan | PENGERJAAN_SELESAI | Pengerjaan selesai |
| 10 | `invoice_issued` | Admin buat invoice | MENUNGGU_PEMBAYARAN | Tagihan terbit + nominal |
| 11 | `payment_confirmed` | Admin konfirmasi bayar | PEMBAYARAN_LUNAS | Pembayaran lunas |
| 12 | `manifest_issued` | Admin/Pemeriksa buat manifest | (action) | Manifest diterbitkan |
| 13 | `service_completed` | Sistem/Admin set selesai | SELESAI | Layanan selesai sepenuhnya |
| 14 | `cancelled_by_operator` | Operator batalkan misi | Dibatalkan Armada | Misi dibatalkan di lapangan |
| 15 | `subscription_ticket_generated` | Cron job berkala | (action) | Tiket langganan terbit |
| 16 | `registration_welcome` | User daftar akun | (action) | Selamat datang |

### 6.2 Notifikasi ke Petugas Internal

| # | Event | Penerima | Trigger | Pesan Inti |
|---|-------|---------|---------|------------|
| 1 | `new_submission` | Admin UPT PAL, ADMIN | Pengajuan baru masuk | Perlu verifikasi |
| 2 | `spk_needs_approval` | Kepala UPT PAL | SPK diterbitkan | Perlu tanda tangan |
| 3 | `spk_approved` | Operator (spesifik), Admin UPT PAL | Kepala UPT setujui SPK | Siap bertugas |
| 4 | `spk_rejected` | Admin UPT PAL, ADMIN | Kepala UPT tolak SPK | Perlu revisi |
| 5 | `auto_ttd_executed` | Kepala UPT PAL, Admin UPT PAL | Auto-TTD eksekusi | Dokumen otomatis ditandatangani |
| 6 | `field_status_update` | Admin UPT PAL | Operator update status | Info progres lapangan |
| 7 | `work_completed_admin` | Admin UPT PAL | Pengerjaan selesai | Perlu buat invoice |
| 8 | `payment_received_admin` | Admin UPT PAL | Pembayaran dikonfirmasi | Perlu terbitkan manifest |
| 9 | `manifest_needs_approval` | Kepala UPT PAL, Pemeriksa IPAL | Manifest diterbitkan | Perlu verifikasi |
| 10 | `cancelled_by_operator_admin` | Admin UPT PAL, ADMIN | Operator batal misi | Perlu penjadwalan ulang |
| 11 | `subscription_ticket_admin` | Admin UPT PAL | Tiket langganan otomatis | Perlu verifikasi |

---

## 7. Template Pesan per Event

> Semua template tercantum lengkap di **Section 5** dalam kunci `customer.*` dan `internal.*`.
> Setiap template mendukung **placeholder dinamis** yang di-resolve saat runtime.

### 7.1 Daftar Placeholder Global

| Placeholder | Sumber | Contoh |
|-------------|--------|--------|
| `{customer_name}` | `$submission->customer->name` | "Ahmad Rizki" |
| `{ticket_number}` | `$submission->ticket_number` | "LLTT-2026-001234" |
| `{service_name}` | `$submission->service->name` | "Penyedotan Lumpur Tinja" |
| `{address}` | `$submission->address` | "Jl. Sudirman No. 45, Pekanbaru" |
| `{date}` | `now()->translatedFormat('d F Y')` | "28 Oktober 2026" |
| `{time}` | `now()->format('H:i')` | "14:30" |
| `{app_name}` | `config('wa-notifications.settings.app_name')` | "UPT PAL Kota Pekanbaru" |
| `{app_url}` | `config('wa-notifications.settings.app_url')` | "https://surveyor.pekanbaru.go.id" |
| `{contact_phone}` | `config('wa-notifications.settings.contact_phone')` | "6281234567890" |
| `{tracking_url}` | Generated dari route `public.tracking.show` | Full URL |

### 7.2 Daftar Placeholder Event-Specific

| Placeholder | Event(s) | Sumber |
|-------------|----------|--------|
| `{rejection_reason}` | `submission_rejected`, `spk_rejected` | Input dari form reject |
| `{cancel_reason}` | `submission_cancelled`, `cancelled_by_operator` | Input dari form cancel |
| `{operator_name}` | `armada_assigned`, `armada_on_the_way` | `$assignment->crew->name` |
| `{operator_phone}` | `armada_on_the_way` | `$assignment->crew->phone` |
| `{armada_plate}` | `armada_assigned` | `$assignment->armada->plate_number` |
| `{estimated_date}` | `armada_assigned`, `spk_approved` | `$assignment->scheduled_date` |
| `{spk_number}` | `spk_needs_approval`, `spk_approved`, `spk_rejected` | `$assignment->spk_number` |
| `{invoice_number}` | `invoice_issued`, `payment_confirmed`, `payment_received_admin` | `$invoice->invoice_number` |
| `{total_amount}` | `invoice_issued`, `payment_confirmed`, `payment_received_admin` | `number_format($invoice->total_amount)` |
| `{payment_date}` | `payment_confirmed` | `$invoice->paid_at->format(...)` |
| `{manifest_number}` | `manifest_issued`, `manifest_needs_approval` | `$manifest->manifest_number` |
| `{doc_type}` | `auto_ttd_executed` | "SPK" / "Manifest" |
| `{doc_number}` | `auto_ttd_executed` | Nomor dokumen |
| `{actor_name}` | Internal events | Nama petugas yang melakukan aksi |
| `{actor_role}` | Internal events | Role petugas |
| `{dashboard_url}` | Internal events | URL ke halaman detail |
| `{username}` | `registration_welcome` | Username akun baru |
| `{subscription_period}` | `subscription_ticket_generated` | Periode langganan |
| `{old_status}` | `field_status_update` | Status sebelumnya |
| `{new_status}` | `field_status_update` | Status baru |

---

## 8. Spesifikasi Teknis

### 8.1 Komponen Baru

| Komponen | Path | Tipe | Fungsi |
|----------|------|------|--------|
| Config File | `config/wa-notifications.php` | Config | Satu-satunya file konfigurasi |
| Service | `app/Services/WaNotificationService.php` | Service Class | Orchestrator utama |
| Job | `app/Jobs/SendWhatsAppNotification.php` | Queued Job | Pengiriman async via queue |
| Observer | `app/Observers/LlttSubmissionObserver.php` | Model Observer | Deteksi perubahan status |
| Trait | `app/Traits/SendsWaNotification.php` | Trait | Helper untuk Livewire components |

### 8.2 `WaNotificationService` — API Design

```php
<?php

namespace App\Services;

class WaNotificationService
{
    /**
     * Kirim notifikasi ke pelanggan berdasarkan event identifier.
     *
     * @param  string  $event       Key dari config('wa-notifications.customer.*')
     * @param  LlttSubmission  $submission  Model pengajuan
     * @param  array   $extraData   Placeholder tambahan (misal: rejection_reason)
     */
    public function notifyCustomer(
        string $event,
        LlttSubmission $submission,
        array $extraData = []
    ): void;

    /**
     * Kirim notifikasi ke petugas internal berdasarkan event identifier.
     *
     * @param  string  $event       Key dari config('wa-notifications.internal.*')
     * @param  LlttSubmission  $submission  Model pengajuan
     * @param  array   $extraData   Placeholder + overrides
     */
    public function notifyInternal(
        string $event,
        LlttSubmission $submission,
        array $extraData = []
    ): void;

    /**
     * Kirim notifikasi otomatis berdasarkan status change.
     * Dipanggil oleh Observer saat status_key berubah.
     */
    public function handleStatusChange(
        LlttSubmission $submission,
        string $oldStatus,
        string $newStatus,
        array $extraData = []
    ): void;

    /**
     * Kirim ke nomor spesifik (untuk registrasi, dll).
     */
    public function sendDirect(
        string $event,
        string $phone,
        array $data = []
    ): void;

    /**
     * Cek apakah notifikasi WA enabled secara global & per-event.
     */
    public function isEnabled(string $event, string $channel = 'customer'): bool;

    /**
     * Resolve template: ganti semua placeholder dengan data aktual.
     */
    public function resolveTemplate(
        string $template,
        array $data
    ): string;

    /**
     * Resolve daftar nomor WA penerima berdasarkan role names.
     */
    public function resolveRecipients(
        array $roleNames,
        ?LlttSubmission $submission = null
    ): array;
}
```

### 8.3 `SendWhatsAppNotification` Job

```php
<?php

namespace App\Jobs;

class SendWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;           // dari config
    public int $timeout = 20;

    public function __construct(
        public string $phone,
        public string $message,
        public string $event,           // untuk logging
        public ?string $referenceId,    // ticket_number, untuk idempotency
    ) {
        $this->onQueue(config('wa-notifications.settings.queue', 'notifications'));
        $this->tries = config('wa-notifications.settings.max_retries', 5);
    }

    public function backoff(): array
    {
        return config('wa-notifications.settings.retry_delays', [60, 60, 120, 300]);
    }

    public function handle(): void
    {
        // 1. Cek global enabled
        if (!config('wa-notifications.enabled', false)) {
            return;
        }

        // 2. Kirim via facade WhatsApp::send()
        $response = WhatsApp::send($this->phone, $this->message);

        // 3. Log hasil
        if (!$response->successful()) {
            Log::warning('WA notification failed', [...]);
            throw new \RuntimeException("WA send failed: {$response->status()}");
        }

        Log::info('WA notification sent', [...]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('WA notification failed after max retries', [...]);
    }
}
```

### 8.4 `LlttSubmissionObserver`

```php
<?php

namespace App\Observers;

class LlttSubmissionObserver
{
    public function __construct(
        private WaNotificationService $waService
    ) {}

    public function updated(LlttSubmission $submission): void
    {
        if ($submission->wasChanged('status_key')) {
            $oldStatus = $submission->getOriginal('status_key');
            $newStatus = $submission->status_key;

            $this->waService->handleStatusChange(
                $submission, $oldStatus, $newStatus
            );
        }
    }
}
```

### 8.5 Trait `SendsWaNotification`

```php
<?php

namespace App\Traits;

trait SendsWaNotification
{
    protected function sendWaNotification(
        string $event,
        LlttSubmission $submission,
        array $extraData = []
    ): void {
        app(WaNotificationService::class)
            ->notifyCustomer($event, $submission, $extraData);

        // Cek apakah ada internal event terkait
        app(WaNotificationService::class)
            ->notifyInternal($event, $submission, $extraData);
    }
}
```

### 8.6 Integrasi ke Livewire Components

Aksi-aksi spesifik yang **bukan status change** tetapi perlu notifikasi WA, dipanggil langsung di komponen:

| Component | Method | WA Event Call |
|-----------|--------|---------------|
| `SubmissionDetail::confirmAndForwardSpk()` | After SPK created | `notifyInternal('spk_needs_approval', ...)` |
| `KepalaUptDashboard::quickApproveSpk()` | After SPK signed | `notifyInternal('spk_approved', ...)` |
| `KepalaUptDashboard::submitRejection()` | After SPK rejected | `notifyInternal('spk_rejected', ...)` |
| `ManifestVerification::generateManifest()` | After manifest created | `notifyCustomer('manifest_issued', ...)` + `notifyInternal('manifest_needs_approval', ...)` |
| `LlttAutoTtdSession::attemptAutoSign()` | After auto-sign | `notifyInternal('auto_ttd_executed', ...)` |
| `RegisterApplicant::register()` | After user created | `sendDirect('registration_welcome', ...)` |
| `GenerateSubscriptionTickets` | After ticket created | `notifyCustomer('subscription_ticket_generated', ...)` + `notifyInternal('subscription_ticket_admin', ...)` |

---

## 9. Alur Kerja & Sequence Diagram

### 9.1 Flow: Pelanggan Membuat Pengajuan

```
Pelanggan          Booking/Index       Observer           WaService           Queue           WhatsApp
   │                    │                  │                  │                  │                │
   │── submit ─────────→│                  │                  │                  │                │
   │                    │── create ────────→│                  │                  │                │
   │                    │  (DIAJUKAN)      │── status change ─→│                  │                │
   │                    │                  │                  │── resolve tpl ──→│                │
   │                    │                  │                  │  customer msg    │                │
   │                    │                  │                  │── dispatch job ──→│                │
   │                    │                  │                  │  internal msg    │── WA::send() ─→│
   │                    │                  │                  │── dispatch job ──→│      ✅       │
   │                    │                  │                  │                  │── WA::send() ─→│
   │◄── WA: "Pengajuan  │                  │                  │                  │      ✅       │
   │    diterima..."    │                  │                  │                  │                │
   │                    │                  │                  │                  │                │
 Admin◄── WA: "Pengajuan│baru masuk..."    │                  │                  │                │
```

### 9.2 Flow: Admin Verifikasi → Kepala UPT Approve SPK

```
Admin UPT           SubmissionDetail     Observer          WaService          Pelanggan
   │                     │                  │                  │                  │
   │── verify ──────────→│                  │                  │                  │
   │                     │── status=DIVERF.→│── handleChange ─→│                  │
   │                     │                  │                  │── WA Pelanggan ──→│ "Diverifikasi"
   │                     │                  │                  │                  │
   │── assign armada ───→│                  │                  │                  │
   │                     │── status=DITUG..→│── handleChange ─→│                  │
   │                     │                  │                  │── WA Pelanggan ──→│ "Armada ditugaskan"
   │                     │── SPK created ──→│                  │                  │
   │                     │                  │  (action event)  │                  │
   │                     │                  │── notifyInternal→│                  │
   │                     │                  │  spk_needs_appr. │                  │
   │                     │                  │                  │── WA Kpl UPT ───→│
   │                     │                  │                  │  "SPK menunggu"  │
```

### 9.3 Flow: Operator Update Status Lapangan

```
Operator           OperatorDashboard    Observer          WaService          Pelanggan
   │                     │                  │                  │                  │
   │── update status ───→│                  │                  │                  │
   │  DALAM_PERJALANAN   │── status change→ │── handleChange ─→│                  │
   │                     │                  │                  │── WA Pelanggan ──→│ "Armada
   │                     │                  │                  │                  │  dalam perjalanan"
   │── update status ───→│                  │                  │                  │
   │  SAMPAI_LOKASI      │── status change→ │── handleChange ─→│                  │
   │                     │                  │                  │── WA Pelanggan ──→│ "Armada
   │                     │                  │                  │                  │  tiba di lokasi"
   │── update status ───→│                  │                  │                  │
   │  PROSES_PENGERJAAN  │── status change→ │── handleChange ─→│                  │
   │                     │                  │                  │── WA Pelanggan ──→│ "Pengerjaan
   │                     │                  │                  │                  │  dimulai"
```

---

## 10. Role-Based Notification Matrix

### 10.1 Siapa Menerima Apa

| Event | USER | Admin UPT PAL | Kepala UPT PAL | ADMIN | Operator | Pemeriksa IPAL |
|-------|:----:|:----:|:----:|:----:|:----:|:----:|
| `submission_created` | ✅ | ✅ | | ✅ | | |
| `submission_verified` | ✅ | | | | | |
| `submission_rejected` | ✅ | | | | | |
| `submission_cancelled` | ✅ | | | | | |
| `armada_assigned` | ✅ | | | | | |
| `spk_needs_approval` | | | ✅ | | | |
| `spk_approved` | | ✅ | | | ✅* | |
| `spk_rejected` | | ✅ | | ✅ | | |
| `armada_on_the_way` | ✅ | | | | | |
| `armada_arrived` | ✅ | | | | | |
| `work_in_progress` | ✅ | | | | | |
| `work_completed` | ✅ | ✅ | | | | |
| `invoice_issued` | ✅ | | | | | |
| `payment_confirmed` | ✅ | ✅ | | | | |
| `manifest_issued` | ✅ | | | | | |
| `manifest_needs_approval` | | | ✅ | | | ✅ |
| `service_completed` | ✅ | | | | | |
| `cancelled_by_operator` | ✅ | ✅ | | ✅ | | |
| `auto_ttd_executed` | | ✅ | ✅ | | | |
| `subscription_ticket_generated` | ✅ | ✅ | | | | |
| `registration_welcome` | ✅ | | | | | |

> *✅\** = Operator spesifik yang ditugaskan, bukan seluruh role Operator

### 10.2 Resolusi Nomor WA Penerima

| Penerima | Cara Resolve Nomor WA |
|----------|----------------------|
| **Pelanggan** | `$submission->customer->no_wa` |
| **Admin UPT PAL** | `User::role('Admin UPT PAL')->whereNotNull('no_wa')->pluck('no_wa')` |
| **Kepala UPT PAL** | `User::role('Kepala UPT PAL')->whereNotNull('no_wa')->pluck('no_wa')` |
| **ADMIN** | `User::role('ADMIN')->whereNotNull('no_wa')->pluck('no_wa')` |
| **Operator (spesifik)** | `$assignment->crew->user->no_wa` (dari penugasan) |
| **Pemeriksa IPAL** | `User::role('Pemeriksa IPAL')->whereNotNull('no_wa')->pluck('no_wa')` |

---

## 11. Penanganan Error & Fallback

### 11.1 Strategi Penanganan

| Skenario | Handling |
|----------|----------|
| **WA Session tidak terhubung** | `WhatsApp::send()` return error → Job throw exception → retry sesuai backoff → setelah max retry, log error. Tidak blocking proses utama. |
| **Nomor WA pelanggan kosong/null** | Skip pengiriman, log warning. Proses bisnis tetap berjalan. |
| **Config event disabled** | Skip tanpa log. Checked sebelum dispatch job. |
| **Global switch off** | Semua notifikasi di-skip. Checked di job level. |
| **Template placeholder tidak ditemukan** | Placeholder dibiarkan kosong (string kosong), log warning. |
| **Rate limit exceeded** | Job delay ke menit berikutnya. |
| **WA Integration Platform down** | Retry via queue backoff. Setelah max retry → failed job table. |

### 11.2 Monitoring & Logging

```
Channel Log: 'wa-notifications' (config/logging.php)

Log Levels:
- INFO    : Pesan berhasil terkirim (phone, event, ticket_number)
- WARNING : Pesan gagal tapi masih retry (attempt count)
- ERROR   : Pesan gagal setelah semua retry habis
- DEBUG   : Template resolved, recipients resolved (hanya di debug mode)
```

### 11.3 Failed Jobs Dashboard

Memanfaatkan Laravel Horizon / failed_jobs table yang sudah ada. Setiap failed WA notification job akan masuk ke `failed_jobs` dan bisa di-retry manual.

---

## 12. Keamanan & Privasi

| Aspek | Kebijakan |
|-------|-----------|
| **Data PII** | Nomor WA disimpan di field `no_wa` user yang sudah ada. Tidak ada penyimpanan tambahan. |
| **Log Sanitization** | Nomor WA di-mask di log produksi (misal: `6281****7890`) |
| **Consent** | Pelanggan mendaftar dengan memasukkan nomor WA → dianggap consent menerima notifikasi layanan |
| **Akses Config** | File `config/wa-notifications.php` hanya diakses oleh developer via server. Tidak ada UI editor. |
| **Enkripsi** | Komunikasi ke WA Integration Platform via HTTPS. WhatsApp sendiri end-to-end encrypted. |

---

## 13. Metrik Keberhasilan

| Metrik | Target | Cara Ukur |
|--------|--------|-----------|
| **Delivery Rate** | ≥ 95% pesan terkirim sukses | Log analysis: sent / attempted |
| **Latency** | ≤ 5 detik dari event ke WA terkirim | Timestamp log comparison |
| **Coverage** | 100% status transition punya notifikasi | Config audit |
| **Error Rate** | ≤ 2% failed after all retries | Failed jobs monitoring |
| **Maintainability** | Perubahan template < 2 menit | Single file edit + `php artisan config:clear` |
| **Customer Satisfaction** | Menurunnya pertanyaan "sudah sampai mana prosesnya?" | Helpdesk ticket analysis |

---

## 14. Rencana Implementasi

### 14.1 Fase & Timeline

| Fase | Durasi | Deliverables |
|------|--------|-------------|
| **Fase 1 — Foundation** | 2 hari | Config file, WaNotificationService, SendWhatsAppNotification Job, Observer |
| **Fase 2 — Customer Notifications** | 2 hari | Integrasi 16 customer events ke semua Livewire components |
| **Fase 3 — Internal Notifications** | 2 hari | Integrasi 11 internal events + recipient resolution |
| **Fase 4 — Testing & QA** | 2 hari | Unit tests, integration tests, WA session testing |
| **Fase 5 — Go Live** | 1 hari | Deploy, monitoring setup, config tuning |

### 14.2 Checklist Implementasi

- [ ] Buat `config/wa-notifications.php`
- [ ] Buat `app/Services/WaNotificationService.php`
- [ ] Buat `app/Jobs/SendWhatsAppNotification.php`
- [ ] Buat `app/Observers/LlttSubmissionObserver.php`
- [ ] Register Observer di `AppServiceProvider`
- [ ] Buat `app/Traits/SendsWaNotification.php`
- [ ] Integrasi ke `Livewire\Public\Booking\Index` (submission_created)
- [ ] Integrasi ke `Livewire\Lltt\Submission\SubmissionDetail` (verify, reject, assign, invoice, payment)
- [ ] Integrasi ke `Livewire\Lltt\Dashboard\KepalaUptDashboard` (approve/reject SPK)
- [ ] Integrasi ke `Livewire\Lltt\Dashboard\OperatorDashboard` (field status updates)
- [ ] Integrasi ke `Livewire\Lltt\Assignment\AssignmentForm` (assignment)
- [ ] Integrasi ke `Livewire\Lltt\Manifest\ManifestVerification` (manifest)
- [ ] Integrasi ke `Models\LlttAutoTtdSession` (auto-TTD)
- [ ] Integrasi ke `Livewire\Page\RegisterApplicant` (registration)
- [ ] Integrasi ke `Console\Commands\GenerateSubscriptionTickets` (subscription)
- [ ] Tambah logging channel `wa-notifications`
- [ ] Buat unit tests untuk `WaNotificationService`
- [ ] Buat feature tests untuk setiap event
- [ ] Update `.env.example` dengan variabel WA_NOTIFICATIONS_*
- [ ] Dokumentasi README update

### 14.3 File yang Perlu Dimodifikasi (Existing)

| File | Perubahan |
|------|-----------|
| `app/Providers/AppServiceProvider.php` | Register `LlttSubmissionObserver` |
| `app/Livewire/Public/Booking/Index.php` | Panggil `sendDirect('registration_welcome')` jika diperlukan |
| `app/Livewire/Lltt/Submission/SubmissionDetail.php` | Panggil action events (SPK, invoice, dll) |
| `app/Livewire/Lltt/Dashboard/KepalaUptDashboard.php` | Panggil `spk_approved` / `spk_rejected` |
| `app/Livewire/Lltt/Dashboard/OperatorDashboard.php` | Status changes sudah via Observer |
| `app/Livewire/Lltt/Assignment/AssignmentForm.php` | Panggil `spk_needs_approval` |
| `app/Livewire/Lltt/Manifest/ManifestVerification.php` | Panggil `manifest_issued` + `manifest_needs_approval` |
| `app/Models/LlttAutoTtdSession.php` | Panggil `auto_ttd_executed` |
| `app/Livewire/Page/RegisterApplicant.php` | Ganti `sendMessageWA` → `sendDirect('registration_welcome')` |
| `app/Console/Commands/GenerateSubscriptionTickets.php` | Panggil subscription events |
| `config/logging.php` | Tambah channel `wa-notifications` |
| `.env.example` | Tambah variabel `WA_NOTIFICATIONS_ENABLED`, `WA_APP_NAME`, dll |

---

## 15. Risiko & Mitigasi

| # | Risiko | Dampak | Probabilitas | Mitigasi |
|---|--------|--------|:---:|----------|
| 1 | WA Session terputus / QR expired | Notifikasi gagal terkirim | Tinggi | Retry queue + monitoring session via `/waku/dashboard`. Alert admin jika session down. |
| 2 | Rate limiting dari WhatsApp | Nomor di-ban / pesan terlambat | Sedang | Rate limit config bawaan (5/menit, 30/jam per nomor). Queue spreading. |
| 3 | Nomor WA pelanggan tidak valid | Pesan tidak terkirim | Sedang | Validasi format nomor saat registrasi (regex `^62\d{9,13}$`). Graceful skip jika invalid. |
| 4 | Spam perception oleh pelanggan | Pelanggan block nomor WA | Rendah | Pesan informatif & relevan. Footer "_pesan otomatis_". Toggle per-event di config. |
| 5 | Performa — terlalu banyak job | Queue bottleneck | Rendah | Dedicated `notifications` queue. Bisa scale worker terpisah. |
| 6 | Template pesan terlalu panjang | Pesan terpotong di WhatsApp | Rendah | Max ~4096 char per pesan WA. Review template length. |

---

## 16. Lampiran

### 16.1 Diagram Status Lengkap dengan Notifikasi

```
                                    ┌──────────────────────────┐
                                    │  📱 WA ke Pelanggan      │
                                    │  📨 WA ke Petugas        │
                                    └──────────────────────────┘

    ╔══════════════╗     📱 submission_created
    ║   DIAJUKAN   ║     📨 new_submission (→ Admin UPT PAL)
    ╚══════╤═══════╝
           │
     ┌─────┼──────────────────┐
     │     │                  │
     ▼     ▼                  ▼
 ╔═══════════╗  ╔══════════╗  ╔═══════════╗
 ║DIVERIFIKASI║  ║ DITOLAK  ║  ║DIBATALKAN ║
 ║  📱 ✅     ║  ║ 📱 ✅    ║  ║ 📱 ✅     ║
 ╚═════╤═════╝  ╚══════════╝  ╚═══════════╝
       │
       ▼
 ╔═══════════╗     📱 armada_assigned
 ║ DITUGASKAN║     📨 spk_needs_approval (→ Kepala UPT)
 ╚═════╤═════╝
       │  ┌── Kepala UPT Approve → 📨 spk_approved (→ Operator + Admin)
       │  └── Kepala UPT Reject  → 📨 spk_rejected (→ Admin)  → ↩ DIVERIFIKASI
       ▼
 ╔═══════════════╗   📱 armada_on_the_way
 ║DALAM_PERJALANAN║
 ╚═══════╤═══════╝
         ▼
 ╔═══════════════╗   📱 armada_arrived
 ║ SAMPAI_LOKASI ║
 ╚═══════╤═══════╝
         ▼
 ╔══════════════════╗   📱 work_in_progress
 ║PROSES_PENGERJAAN ║
 ╚════════╤═════════╝
          ▼
 ╔══════════════════╗   📱 work_completed
 ║PENGERJAAN_SELESAI║   📨 work_completed_admin (→ Admin)
 ╚════════╤═════════╝
          ▼
 ╔═════════════════════╗   📱 invoice_issued
 ║MENUNGGU_PEMBAYARAN  ║
 ╚══════════╤══════════╝
            ▼
 ╔═════════════════╗   📱 payment_confirmed
 ║PEMBAYARAN_LUNAS ║   📨 payment_received_admin (→ Admin)
 ╚════════╤════════╝
          │── Manifest → 📱 manifest_issued
          │              📨 manifest_needs_approval (→ Kepala + Pemeriksa)
          ▼
 ╔═════════╗   📱 service_completed
 ║ SELESAI ║
 ╚═════════╝
```

### 16.2 Contoh Output Pesan WhatsApp (Rendered)

**Pelanggan — Pengajuan Diterima:**
```
🏛️ *UPT PAL Kota Pekanbaru*
━━━━━━━━━━━━━━━━━━━
✅ *Pengajuan Berhasil Diterima*

Halo Ahmad Rizki,

Pengajuan layanan *Penyedotan Lumpur Tinja* Anda telah kami terima.

📋 No. Tiket: *LLTT-2026-001234*
📍 Alamat: Jl. Sudirman No. 45, Pekanbaru
📅 Tanggal: 28 Oktober 2026

Pengajuan Anda akan segera diverifikasi oleh Admin UPT PAL.
Pantau status pengajuan Anda di:
🔗 https://surveyor.pekanbaru.go.id/tracking/LLTT-2026-001234
━━━━━━━━━━━━━━━━━━━
📞 Hubungi kami: wa.me/6281234567890
🌐 https://surveyor.pekanbaru.go.id
_Pesan otomatis, mohon tidak membalas._
```

**Kepala UPT — SPK Menunggu Persetujuan:**
```
🏛️ *UPT PAL Kota Pekanbaru*
━━━━━━━━━━━━━━━━━━━
📝 *SPK Menunggu Persetujuan*

SPK baru telah diterbitkan dan memerlukan tanda tangan Anda.

📄 No. SPK: *SPK/2026/10/0045*
📋 Tiket: *LLTT-2026-001234*
👤 Pemohon: Ahmad Rizki
🏷️ Layanan: Penyedotan Lumpur Tinja
🛠️ Diterbitkan oleh: Budi (Admin UPT PAL)

🔗 Tinjau & setujui: https://surveyor.pekanbaru.go.id/system/lltt/pengajuan/123
━━━━━━━━━━━━━━━━━━━
📞 Hubungi kami: wa.me/6281234567890
🌐 https://surveyor.pekanbaru.go.id
_Pesan otomatis, mohon tidak membalas._
```

### 16.3 Environment Variables

```env
# === WhatsApp Notifications ===
WA_NOTIFICATIONS_ENABLED=true
WA_APP_NAME="UPT PAL Kota Pekanbaru"
WA_CONTACT_PHONE="6281234567890"
WA_NOTIFICATION_QUEUE="notifications"
```

### 16.4 Dependency & Compatibility

| Dependency | Version | Status |
|-----------|---------|--------|
| `xdiego1st/wa-integration` | ^1.2.6 | ✅ Terpasang |
| `laravel/framework` | ^13.x | ✅ Compatible |
| `spatie/laravel-permission` | ^6.x | ✅ Untuk role resolution |
| Queue Worker | Redis / Database | ✅ Existing `notifications` queue |
| WA Integration Platform (NestJS) | Running instance | ⚠️ Harus aktif & session connected |

---

> **Catatan Penting:**  
> Dokumen ini adalah spesifikasi lengkap. Implementasi dapat dimulai setelah mendapat persetujuan dari Kepala UPT PAL dan tim pengembang. Seluruh template pesan di `config/wa-notifications.php` dapat diubah kapan saja tanpa perlu modifikasi kode — cukup edit file lalu jalankan `php artisan config:clear`.

