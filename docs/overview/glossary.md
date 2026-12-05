# Glossary — Glosarium Teknis xProject

Dokumen ini mendefinisikan istilah baku yang digunakan secara konsisten di seluruh dokumentasi teknis dan produk **xProject (`ProjectStarter v2.1`)**.

---

## A–E

- **App-Shell First**: Pola pemuatan halaman Livewire agar *initial mount* selesai sangat cepat (`< 50ms`, `<= 5` query ringan) dengan merender kerangka halaman + `<x-custom.shimmer.*>`, sementara data berat dimuat secara tertunda melalui `WithProgressiveDeferredLoad` (`wire:init="loadDataInit"`).
- **Append-Only Audit Ledger**: Tabel terpadu `system_audit_logs` yang menolak `UPDATE`/`DELETE` via Eloquent hook (kecuali arsip resmi) dan melindungi integritas urutan kejadian menggunakan rantai `HMAC-SHA-256` per partisi bulanan (`DEC-08`).
- **Blind Index**: Indeks deterministik berbasis `HMAC-SHA-256` dengan pemisahan domain (`{app_slug}:{domain}:{normalized_value}`) pada `EncryptedFieldService` untuk memungkinkan pencarian kesetaraan pada kolom terenkripsi tanpa membuka plaintext.
- **Compatibility Shim / Proxy**: Kelas tipis (7–20 baris) di namespace legacy (`App\Models\Iam\*`, `App\Services\System\*`, `App\Traits\*`, `App\Livewire\System\*`) yang sekadar mewarisi kelas kanonis di `App\Platform\*` demi kompatibilitas mundur.
- **Correlation ID (`X-Correlation-ID`)**: Pengenal unik per-request (UUIDv4 atau token tervalidasi regex) yang disuntikkan oleh `CorrelationContextMiddleware` ke konteks log, respons HTTP, dan baris `system_audit_logs`.
- **CSP Nonce (`@nonce`)**: Nilai acak kriptografis 128-bit per-request (`CspNonceService`) yang disematkan ke header `Content-Security-Policy` dan tag `<script>` untuk mencegah eksekusi skrip XSS inline.
- **DEC-01 .. DEC-16**: 16 Keputusan Arsitektur Terkunci (*Locked Architecture Decisions*) dari blueprint modernisasi ProjectStarter v2.0.
- **Dual-Theme (5 Quad-Ancestor Selectors)**: Standar styling Light & Dark Mode yang mewajibkan setiap aturan CSS dark mode mencakup 5 selector: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, dan `body.dark-mode`.

## F–M

- **Fail-Closed**: Prinsip keamanan di mana ketiadaan konfigurasi, policy, izin, atau scope secara default menghasilkan penolakan akses (`DENY` / `403` / empty result), bukan mengizinkan akses.
- **Gmail Exclusion Model (Cross-Page Selection)**: Pola seleksi massal lintas halaman pada `WithCustomPagination` + `WithBulkAction` yang menyimpan bendera `$selectAllMatching = true` beserta daftar pengecualian `$excludedIds` alih-alih memuat seluruh ID tabel ke memori.
- **Hybrid Form Storage (`DEC-07`)**: Penyimpanan hasil formulir dinamis secara bersamaan dalam JSON bersarang (`form_submissions.answers`) dan proyeksi kolom terindeks (`form_submission_values`) agar query filter dan pelaporan tetap cepat lintas PostgreSQL, MySQL, dan SQLite.
- **IAM (Identity & Access Management)**: Subsistem otorisasi terpusat di `App\Platform\Iam\*` yang menyatukan Spatie RBAC (`roles`/`permissions`), skala hierarki `0–100`, `iam_user_overrides` (allow/deny), `iam_role_menu_permissions`, `iam_feature_flags`, `iam_user_scopes`, dan `IamSimulator` *(legacy `IamAccessRequest*` telah dihapus secara permanen)*.
- **Modular Monolith (4-Layer)**: Arsitektur aplikasi tunggal dengan batas namespace tegas: Layer 1 `App\Platform\` (Core), Layer 2 `App\Platform\Contracts\` (IoC Contracts/Registries), Layer 3 `App\Extensions\` (Ekstensi opsional), dan Layer 4 `App\Modules\` (Modul bisnis turunan).

## N–S

- **PathJail**: Utilitas keamanan di `App\Platform\Storage\Support\PathJail` yang menormalkan path, memblokir null-byte dan `..`, serta memverifikasi containment via `realpath()` agar akses berkas tidak keluar dari direktori root.
- **Phantom Extension (`workflow` — Historis Baseline):** Istilah audit awal saat `workflow` belum terdaftar di `config/platform.php`; kini telah **diimplementasikan penuh** (`EXT_WORKFLOW_ENABLED=true`) dan tata kelola SOP-nya terintegrasi ke `ServiceStatusManager` + `WorkflowEngineService`.
- **Platform Extension (`PlatformExtensionContract`)**: Modul fitur opsional di `app/Extensions/*` yang dikendalikan melalui Kontrol Ekstensi 2-Lapis: Tier 1 (`config/platform.php` / `EXT_*_ENABLED`) dan Tier 2 (`iam_feature_flags` / middleware `feature:module.<key>`).
- **RegisteredFileManifestRegistry**: Registri IoC tempat Core dan setiap Extension mendaftarkan daftar path berkas aktif di database agar pemindai *orphan files* (`StorageService`) tidak mengkarantina berkas yang masih digunakan.
- **Scheduler Task V.1.0**: Arsitektur pemrosesan latar belakang xProject berbasis `TrackedJob`, `JobProgress`, `WithJobProgress`, `AbortIfTaskCancelled`, `SchedulerTaskRecoveryService`, `GlobalSchedulerTaskDock`, dan `scheduled_task_logs`.
- **Smart Navigation Confirmation**: Mekanisme konfirmasi lintas-layout berbasis metadata deklaratif di `config/sidebar.php` + `SmartNavigationService` (termasuk proteksi Open Redirect `isSafeDestination()`) untuk mencegah pengguna kehilangan state saat berpindah ke layout berbeda atau URL eksternal.
- **Sudo Mode (`SudoModeService`)**: Mekanisme konfirmasi ulang kata sandi sisi server berdurasi 10 menit (`auth.password_confirmed_at`) untuk melindungi aksi sensitif atau destruktif (seperti mengubah role `SUPER-ADMIN`, kill koneksi DB, mode pemeliharaan, atau eksekusi manual scheduler).

## T–Z

- **Two-Tier Extension Control (`DEC-05`)**: Pemisahan kontrol aktivasi ekstensi menjadi Tier 1 (*deploy-time* via `.env` + `config/platform.php` yang mengontrol pemuatan migrasi & boot) dan Tier 2 (*runtime* via `iam_feature_flags` untuk rollout per role/user/persentase).
- **UnifiedAuthorizationService**: Mesin otorisasi tunggal 6-langkah (`SUPER-ADMIN` -> `deny override` -> `allow override` -> `role permission` -> `feature flag` -> `default deny`) yang dipakai seragam oleh `User::hasPermissionTo()`, middleware, dan `IamSimulator`.
- **WAKU (`xdiego1st/wa-integration`)**: Driver standar pengiriman notifikasi dan OTP WhatsApp di xProject (`DEC-09`).
- **Zero Upward Dependency (`NFR-MAIN-001`)**: Aturan arsitektur bahwa kelas di dalam `App\Platform\*` tidak boleh mengimpor kelas konkret dari `App\Extensions\*` maupun `App\Modules\*` (komunikasi wajib melalui kontrak di `App\Platform\Contracts\*`).
