# AI Agent Implementation Guide — Master Execution Prompt

> **Peruntukan**: AI Coding Agent (Autonomous Developer)  
> **Aplikasi**: PATEN Kota Pekanbaru (Laravel 11 / Livewire 3-4 / PostgreSQL 16)  
> **Instruksi Eksekusi**: Eksekusi secara bertahap fase demi fase. Dilarang mengimplementasikan seluruh sistem sekaligus.  

---

## 1. Konteks & Instruksi Awal untuk AI Coding Agent

Kamu bertindak sebagai **Senior Full-Stack Engineer**. Tugasmu adalah mengimplementasikan arsitektur **Unified Audit & User Activity Management** berdasarkan spesifikasi PRD lengkap yang telah diaudit dan disetujui di folder `docs/modules/unified-audit-management/`.

### Aturan Baku yang Wajib Ditaati (AGENTS.md):
1. **Dilarang Mengubah Password / Akun Eksisting**: Jangan pernah mereset, menimpa, atau mengubah password pengguna/admin di database, seeder, atau kode testing.
2. **Dual-Theme Compliant**: Pastikan semua tampilan bekerja sempurna di Light Mode dan Dark Mode menggunakan 5 Quad-Ancestor Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
3. **Anti-Premature Loading**: Jangan gunakan `.d-flex` pada elemen ber-`wire:loading`. Selalu gunakan `wire:target` spesifik dan sertakan `style="display: none;"`.
4. **Pint Code Formatting**: Setelah memodifikasi file PHP, jalankan `vendor/bin/pint --dirty --format agent`.
5. **Acuan UI/UX Mutlak**: Tampilan antarmuka wajib mengikuti persis gaya **Log Audit Keamanan Otorisasi (IAM)** (`resources/views/livewire/system/iam/iam-audit-log-list.blade.php`).

---

## 2. Peta Fase Implementasi (Phase Roadmap)

Jalankan pekerjaan secara berurutan mengikuti panduan detail di setiap berkas fase:

| No | Berkas Panduan Fase | Fokus Pekerjaan | Verifikasi Kunci |
|:--:|---|---|---|
| **01** | [`phase-01-foundation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-01-foundation.md) | Migrasi Database `user_activity_logs` & kolom `correlation_id` | `php artisan migrate:status` [Ran] |
| **02** | [`phase-02-event-engine.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-02-event-engine.md) | Middleware Korelasi, Service `UserActivityLogger`, DTO, Queue Job | Queue Job ter-dispatch & insert valid |
| **03** | [`phase-03-user-activity.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-03-user-activity.md) | Livewire `UserActivityLogPage` & Blade Template (Hero, Cards, Table, Modal) | Halaman HTTP 200, UI acuan IAM muncul |
| **04** | [`phase-04-audit-integration.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-04-audit-integration.md) | Multi-Tab `AdvancedAuditTrail`, Trait `Auditable` hook, `DashboardService` fix | Tab Activity aktif, Diff modal lancar |
| **05** | [`phase-05-security-integration.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-05-security-integration.md) | Refactor `AppServiceProvider` (hapus duplikasi) & Event Auth Listeners | 1x login = tepat 1 record di DB |
| **06** | [`phase-06-ui-implementation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-06-ui-implementation.md) | `UserActivityTimeline` pada Detail Pengguna & Update `config/sidebar.php` | Timeline 360° aktif, sidebar rapi |
| **07** | [`phase-07-testing.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-07-testing.md) | Pembuatan Test Suite (Unit, Feature, Security, Append-Only) | `php artisan test` 100% Pass |
| **08** | [`phase-08-final-validation.md`](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/08-agent-guides/phase-08-final-validation.md) | Validasi Keseluruhan, Pint Code Linter, dan Sign-off Final | Aplikasi bersih dan bebas error |

---

## 3. Protokol Berpindah Antar Fase

1. **JANGAN melompat ke fase berikutnya** sebelum verifikasi fase saat ini selesai dan terbukti berfungsi.
2. Setiap kali menyelesaikan suatu fase, lakukan verifikasi sintaksis dan jalankan Pint.
3. Dokumentasikan setiap tindakan dan perubahan berkas secara teratur.
