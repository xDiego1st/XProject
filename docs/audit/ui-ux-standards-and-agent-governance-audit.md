# Forensic Audit Report: UI/UX Engineering Standards, Reusable Components & AI Agent Rule Governance

> **Tanggal Audit:** 5 Desember 2026 | **Repository:** **xProject (`ProjectStarter v2.1`)**  
> **Mode Audit:** 100% Read-Only terhadap Source Code Aplikasi (0 perubahan pada `app/`, `resources/`, `routes/`, `config/`, `database/`, `public/`, `tests/`, dependencies, maupun DB)  
> **Standar Terkait:** [`AGENTS.md`](../../AGENTS.md) | [`.agents/rules/index.md`](../../.agents/rules/index.md) | [`09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`](../standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md)

---

## Ringkasan Eksekutif (Executive Scorecard)

Audit forensik menyeluruh terhadap seluruh **276 file Blade**, **642 file PHP (`app/` + `routes/`)**, **219 rute terdaftar**, **68 modal/dialog/drawer/overlay**, **101 elemen `<select>`**, **98 komponen Blade reusable**, **34 file aturan lama di `.agents/rules/`**, serta **`AGENTS.md`** membuktikan secara empiris mengapa AI Coding Agent berulang kali melanggar standar UI/UX saat mengerjakan PRD:

| Dimensi Audit | Temuan Kuantitatif Terverifikasi | Dampak / Tingkat Risiko |
| :--- | :--- | :---: |
| **Auto-Discovery `.agents/rules/`** | **0 dari 34 file** `.agents/rules/**/*.md` pernah dimuat otomatis oleh Antigravity (nested 2 level + 0 YAML `trigger:`) | **CRITICAL** |
| **Truncated Root Rule (`AGENTS.md`)** | **`27.400 byte`** -> terpotong **`3.724 byte`** setiap turn karena batas keras Antigravity `24.000 byte` | **CRITICAL** |
| **Broken Rules Pointer (`AGENTS.md:88`)** | Menunjuk `@.ai/rules/index.md` (tidak ada!) dengan kalimat *"If `.ai/rules` does not exist, continue without it"* | **CRITICAL** |
| **Black-Holed Notifications** | **71 dispatch notifikasi tanpa listener** (`68` `sweet-alert` di 21 class + `1` `toast` + `1` `alert` + `1` `swal:alertto`) | **CRITICAL** |
| **Unconfirmed Bulk & Destructive Actions** | **11 tabel bulk action** (`bulkButton` termasuk `force_delete` & `reset_password` user) + **26+ aksi destruktif tunggal** tanpa konfirmasi | **CRITICAL** |
| **Native `wire:confirm` / `alert` / `confirm`** | **37 `wire:confirm`** (24 file Blade) + **24 `alert()`** (7 file) + **8 fallback `confirm()`** (4 file) | **HIGH** |
| **Double-Fired SweetAlert2 Listeners** | `swal:confirm` & `swal:confirmWithPassword` didaftarkan ganda di `custom-scripts.js` & `csp-helpers.js` (2 dialog bertumpuk) | **HIGH** |
| **Broken JS ToastMagic Call** | `window.ToastMagic.show()` (`csp-helpers.js:506,530`) memanggil constructor huruf besar -> `TypeError` | **HIGH** |
| **Native `<select>` & Broken Filter Panels** | **38 native `<select>`** (**15 di dalam modal**, **22 dropdown filter dinamis** di 18 tabel) + **6 filter panel kosong** (`:component="$this"`) | **HIGH** |
| **Broken Select2 Clear (`X`) Mechanics** | **10 akar masalah terverifikasi**: DashLite `allowClear: false`, `reinitSelect2` clobbering, `placeholder.id` `TypeError`, CSS arrow overlap, auto-reopen, & filter/form reset desync | **HIGH** |
| **Dark Mode Contrast & Leaks** | `.swal2-title` kontras **1,91:1** (`#364a63` di `#101924`); ToastMagic bocor `#ffffff` (`body[theme="dark"]` tak pernah diset); `layouts/app.blade.php` tanpa aset tema/ToastMagic/Swal | **HIGH** |
| **Server-Roundtrip Modals** | **29 dari 50 modal halaman** dibuka via `wire:click` roundtrip (`@if($show...)`) alih-alih client-side `0ms` | **MEDIUM-HIGH** |
| **Multi-Agent Blindness** | **0 file entrypoint** untuk Claude Code (`CLAUDE.md`), Cursor (`.cursor/rules/`), & GitHub Copilot (`.github/copilot-instructions.md`) | **HIGH** |

---

## Deliverable 1 — Existing Rules Inventory (Audit Kondisi Sebelum Pembaruan)

Inventaris lengkap seluruh file aturan, skill, dan dokumen standar yang ditemukan pada repositori sebelum pembaruan dilakukan:

| Rule File | Scope | Relevant Rules | Status (Pre-Remediation) | Conflict / Defect Found |
| :--- | :--- | :--- | :--- | :--- |
| `AGENTS.md` (`27.400B`) | Root workspace (Antigravity, Codex, Boost) | Laravel 13, PHP 8.5, Livewire 4, Password Safety, Frontend Separation, Badges, Loading States, Dark Mode, Tabs, Tables, Pagination, Smart Nav, Select2 (parsial), Bulk Scheduler, Import Wizard, Shimmer | **Over-Cap / Incomplete** | 1) Terpotong `3.724B` (>24KB cap); 2) Pointer mati ke `@.ai/rules/index.md`; 3) **0** aturan ToastMagic, SweetAlert2, Select2 `allowClear`, & PRD Gate; 4) `L29` menyarankan Bootstrap confirmation modal (konflik dengan `sweetalert-dialogs.md`). |
| `.agents/rules/index.md` | Master index `.agents/rules/` | Pemetaan domain & file globs | **Stale / Never Auto-Loaded** | 1) Tanpa YAML `trigger:` -> tidak dimuat otomatis; 2) Globs merujuk path terhapus (`livewire/lltt/**`, `views/admin/**`), tidak mencakup `app/Platform/**`, `app/Extensions/**`, `livewire/{platform,extensions,system}/**`; 3) Melewatkan 6 file rule eksisting. |
| `.agents/rules/README.md` | Governance guide `.agents/rules/` | Struktur folder & kontrak dual-frontend | **Stale / Conflicting** | Masih merujuk SELARAS Pekanbaru; `L49` mengklaim Public Portal = Tailwind 3.1 (konflik dengan `10-public/public-design-system.md:24` = Bootstrap 5). |
| `.agents/rules/00-global/safety-and-integrity.md` | Global (`*`) | Zero destructive DB/Git, password immutability, Pint, PHP 8.5 | **Valid (Not Auto-Loaded)** | Nested 2 level, tanpa `trigger:`. |
| `.agents/rules/00-global/frontend-code-organization.md` | Global (`*`) | Pemisahan Blade vs `resources/js/` & `resources/css/` | **Valid (Not Auto-Loaded)** | Nested 2 level, tanpa `trigger:`. |
| `.agents/rules/00-global/mobile-first-matrix.md` | Global (`*`) | Breakpoints, anti `initial-scale=0.7`, touch target >=44px, iOS 16px | **Valid (Violated in Code)** | Nested 2 level; `layouts/base.blade.php:102-111` masih memuat hack `initial-scale=0.7`. |
| `.agents/rules/00-global/dynamic-sidebar-navigation.md` | Sidebar (`config/sidebar.php`) | Smart Navigation Confirmation 3 pilihan & `isSafeDestination()` | **Valid (Unindexed)** | Tidak tercantum di `index.md` / `README.md`. |
| `.agents/rules/10-public/public-design-system.md` & `modal-scroll-lenis.md` | Public Portal (legacy/opsional) | Bootstrap 5 integer spacing & isolasi Lenis scroll | **Preserved (Legacy Scope)** | Konflik dengan `.agents/rules/README.md:49` & `form-spacing-admin.md:13` soal Tailwind vs Bootstrap di portal publik. |
| `.agents/rules/20-admin/dashlite-trezo-core.md` | Admin (`layouts/base`) | Struktur DashLite, integer spacing | **Valid (Legacy Trezo Ref)** | Trezo telah dibersihkan dari `vendor.css` (`docs/README.md:21`). |
| `.agents/rules/20-admin/dark-mode-standard.md` | Admin (`layouts/base`) | 5 Quad-Ancestor Dark Mode, ban static `#ffffff`/`#f8fafc` | **Valid (Self-Contradicting Snippet)** | Snippet `L67-75` memakai kelas desimal `p-2.5`, `py-0.5`, `mb-2.5` yang dilarang `form-spacing-admin.md`. |
| `.agents/rules/20-admin/livewire-ui-rules.md` | Admin Livewire | Client-side modal (`x-data`/`x-show`), loading state, reuse | **Unindexed / Conflicting** | Tidak terdaftar di `index.md`; melarang `wire:click="closeModal"` dan mewajibkan Alpine `x-show` (konflik dengan `modal-design-admin.md` & `livewire-loading-states.md`). |
| `.agents/rules/20-admin/client-vs-server-boundary.md` & `interactive-matrix-and-dark-mode.md` | Admin UI state & IAM matrix | Zero-delay client-side tabs & permission checklist matrix | **Valid (Unindexed)** | Tidak terdaftar di `index.md`. |
| `.agents/rules/20-admin/modal-design-admin.md` | Admin modals | Gradient header, body icons, pill footer | **Conflicting** | `L72,149` memakai `wire:click="closeModal"` (konflik dengan `livewire-ui-rules.md`); `L116` memakai `style="background: #f8fafc"` (konflik dengan `dark-mode-standard.md`). |
| `.agents/rules/20-admin/{form-spacing-admin,table-dropdown-menu,table-and-viewmode,action-scroll-highlight,admin-scroll-guarantee,mobile-sidebar-toggle,sidebar-counter-invalidation,user-activity-log-monitoring,progressive-shimmer-and-query-performance}.md` | Admin domain rules | Spacing, dropdown anti-clipping, dual view, scroll guarantee, sidebar toggle, counters, activity log, shimmer/query budget | **Valid (Not Auto-Loaded)** | `sidebar-counter-invalidation.md` tidak terdaftar di `index.md`; beberapa berisi contoh modul legacy SELARAS/SIDAK. |
| `.agents/rules/30-components/sweetalert-dialogs.md` | Confirmations | Larangan `window.confirm` & `wire:confirm` | **Incomplete / Conflicting** | Tidak disebut di `AGENTS.md`; Pattern A (`swal:confirm`) terpicu ganda di runtime; Pattern B duplikasi raw `Swal.fire` tanpa Dark Mode, loading state, atau validasi v9.17.2. |
| `.agents/rules/30-components/select2-standards.md` | All `<select>` | Wajib Select2 + search, `dropdownParent`, `dropdownAutoWidth: false` | **Incomplete / Self-Conflicting** | **0** pembahasan `allowClear` / tombol Clear (`X`) / `<option value="">` / filter reset sync; konflik tinggi internal (`L20` `38px` vs `L80` `36px`). |
| `.agents/rules/30-components/bulk-action-and-table-select2.md` | Bulk Action Toolbar & Gmail Selection | `dropdownAutoWidth: false`, `data-search="off"`, Gmail Exclusion Model | **Partially Conflicting** | `L88` mencantumkan inline `onchange="return setSelectBox(...)"` (melanggar strict CSP `coding-conventions.md:25`); `L97` memakai `wire:click.prevent="bulkButton"` tanpa SweetAlert2 confirmation. |
| `.agents/rules/30-components/livewire-loading-states.md` | Livewire buttons & modals | `wire:target`, anti `.d-flex` pada `wire:loading`, client-side modal | **Conflicting** | `L34,68-82,93` mencontohkan Bootstrap `#modalConfirmAction` sebagai "Gold Standard" modal konfirmasi (konflik dengan `sweetalert-dialogs.md`). |
| `.agents/rules/30-components/modal-mobile-standards.md` | Mobile modals | Bottom-sheet, scroll lock, keyboard avoidance | **Conflicting** | `L90-104` mencontohkan `.modal-tabs-wrapper` custom (konflik dengan `responsive-tabs.md`); `L127` hardcode `background: #ffffff;`. |
| `.agents/rules/30-components/{badges-and-steppers,bulk-action-scheduler-task-standard,button-spacing,dropdown-anti-clipping,executive-header-actions,import-wizard-standard,map-picker-telemetry,responsive-form-layout,responsive-tabs,standard-table-and-grid-template}.md` | Reusable UI components | Badges cascade, async bulk jobs, button spacing, anti-clipping, header actions, import wizard, maps, forms, tabs, table template | **Valid (Minor Conflicts)** | `executive-header-actions.md` tidak terdaftar di `index.md`; `responsive-form-layout.md:14,59` masih mencantumkan `36px` untuk Select2. |
| `.agents/rules/40-laravel/{route-breadcrumbs,testing-password-safety}.md` | Routes & Tests | Wajib breadcrumb & proteksi password saat testing | **Valid (Not Auto-Loaded)** | Nested 2 level, tanpa `trigger:`. |
| `.agents/skills/*/SKILL.md` (`11` skills) | On-demand domain skills | Laravel, Livewire, Fortify, Testing, Debugbar, Telescope, Tailwind, Echo, Backup, MediaLibrary, Infer Conventions | **Active (Progressive)** | Dimuat on-demand oleh Antigravity; tidak mencakup standar UI/UX spesifik xProject. |
| `docs/standards/README.md` & `05-Table-Standard.md` | Standar dokumentasi | Index standar & table standard | **Broken / Conflicting** | `README.md` berisi 15 link mati ("SURVEYOR") + path `/Herd/Survayer`; `05-Table-Standard.md:145-214` mewajibkan `dropdownAutoWidth: true` + `data-search="on"` + inline `onchange` (konflik keras dengan `bulk-action-and-table-select2.md`). |
| `docs/development/{coding-conventions,module-development}.md` | Dev conventions | PHP 8.5, 4-layer architecture, CSP, UI components | **Active (Incomplete UI)** | Tidak mencantumkan ToastMagic, SweetAlert2 confirmation standard, Select2 Clear `X`, maupun 7-Gate PRD Compliance. |
| `CLAUDE.md`, `GEMINI.md`, `.cursor/rules/*`, `.github/copilot-instructions.md` | Multi-agent root files | — | **ABSENT (0 files)** | Claude Code, Cursor, dan GitHub Copilot tidak membaca aturan proyek secara otomatis. |

---

## Deliverable 2 — Rule Effectiveness Audit & Multi-Agent Loading Analysis

### Evaluasi 10 Pertanyaan Efektivitas Aturan (Kondisi Pre-Remediation)

| # | Pertanyaan Evaluasi | Jawaban | Bukti Forensik |
| :-: | :--- | :---: | :--- |
| 1 | Apakah file berada pada lokasi discovery yang benar? | **TIDAK** | 32 file di `.agents/rules/<subfolder>/*.md` berada 2 level di bawah `.agents/rules/` (Antigravity hanya scan `.agents/rules/*.md` 1 level); `CLAUDE.md`, `.cursor/rules/`, `.github/copilot-instructions.md` tidak ada. |
| 2 | Apakah agent membaca file tersebut sebelum bekerja? | **TIDAK** | Hanya `AGENTS.md` yang terinjeksi (terpotong `3.724B`); `AGENTS.md:88` menunjuk `@.ai/rules/index.md` yang tidak eksis sehingga agent melewatkan `.agents/rules/`. |
| 3 | Apakah aturan berlaku pada seluruh halaman? | **TIDAK** | `index.md` hanya mencantumkan path legacy `views/admin/**` dan `livewire/lltt/**`, melewatkan seluruh halaman `platform/`, `extensions/`, `system/`, `account/`, `data/`, `page/`. |
| 4 | Apakah aturan berlaku pada semua modul? | **TIDAK** | 16 Platform Extensions (`app/Extensions/`) & `app/Platform/` tidak tercakup glob `index.md`; mayoritas pelanggaran `wire:confirm` (37) & dead `sweet-alert` (68) terjadi di modul-modul baru ini! |
| 5 | Apakah aturan berlaku pada modal dan komponen dinamis? | **TIDAK** | 15 native `<select>` dan 29 server-roundtrip modal muncul di modal modul baru akibat konflik antar-rule modal & absennya auto-load. |
| 6 | Apakah aturan berlaku untuk Livewire dan JavaScript? | **PARSIAL** | Livewire `WithSweetAlert` vs `WithCustomTraits` split-brain dan `window.ToastMagic.show()` `TypeError` membuktikan kurangnya spesifikasi API JS/Livewire yang eksplisit. |
| 7 | Apakah aturan mempunyai prioritas yang jelas? | **TIDAK** | Tidak ada deklarasi bahwa Global Rules mengungguli kelalaian PRD, dan 8 kontradiksi antar-file rule membingungkan agent. |
| 8 | Apakah PRD template mengharuskan agent membaca rules? | **TIDAK** | Tidak ada PRD Compliance Clause / template yang mengikat PRD baru ke aturan global. |
| 9 | Apakah execution prompt mengharuskan agent mengikuti rules? | **TIDAK** | Tidak ada Gate 1–4 pra-implementasi yang wajib dilewati sebelum menulis kode. |
| 10 | Apakah completion checklist memverifikasi kepatuhan rules? | **TIDAK** | Tidak ada Gate 7 Final Compliance Report (`PASS / FAIL / N/A`) yang memblokir klaim selesai jika ada pelanggaran. |

### Perbandingan Mekanisme Pemuatan Instruksi Lintas AI Coding Agent

| AI Coding Agent | Auto-Discovery Path | Batas / Syarat Pemuatan | Kondisi Sebelum | Solusi Pasca-Pembaruan (SSOT) |
| :--- | :--- | :--- | :--- | :--- |
| **Antigravity** | `AGENTS.md` / `GEMINI.md` (selalu aktif) + `.agents/rules/*.md` (**1 level**, butuh YAML `trigger:`) | Cap **`24.000 byte`/file**, aggregate budget `20.000 token` | `AGENTS.md` terpotong (`27,4KB`); `0/34` `.agents/rules/` dimuat | `AGENTS.md` dirapikan `<20KB` (0 truncation) + `.agents/rules/00-mandatory-ui-ux-and-prd-gate.md` (`trigger: glob`) |
| **OpenAI Codex** | `AGENTS.md` (hierarchical root -> CWD) | Memuat penuh `AGENTS.md` | Terbaca parsial; pointer `.ai/rules` mati & tanpa ToastMagic/Swal/Clear/PRD Gate | Membaca `AGENTS.md` baru yang lengkap + pointer `@.agents/rules/index.md` |
| **Claude Code** | `CLAUDE.md` (mendukung `@path` native import) | Tidak otomatis membaca `AGENTS.md` tanpa `CLAUDE.md` | **Tidak ada `CLAUDE.md` (0 rules dimuat!)** | `CLAUDE.md` tipis mengimpor `@AGENTS.md` + `@.agents/rules/index.md` (0 duplikasi; diabaikan Antigravity) |
| **Cursor** | `.cursor/rules/*.mdc` (`alwaysApply: true` / `globs`) | Tidak membaca `.agents/rules/` | **Tidak ada `.cursor/rules/` (0 rules dimuat!)** | `.cursor/rules/00-xproject-mandatory-standards.mdc` (`alwaysApply: true`) menunjuk SSOT |
| **GitHub Copilot** | `.github/copilot-instructions.md` | Tidak membaca `AGENTS.md` secara default di semua surface | **Tidak ada `.github/copilot-instructions.md`** | `.github/copilot-instructions.md` tipis menunjuk SSOT |
| **Gemini CLI** | `GEMINI.md` (atau `AGENTS.md` via `settings.json` `contextFileName`) | *Catatan:* Antigravity memuat **keduanya** jika `GEMINI.md` & `AGENTS.md` sama-sama ada di root! | Tidak ada `GEMINI.md` | Sengaja tidak menduplikasi ke `GEMINI.md` agar Antigravity tidak memakan 2x token budget; pengguna Gemini CLI cukup set `contextFileName: ["AGENTS.md", "GEMINI.md"]` |

---

## Deliverable 3 — Global UI/UX Audit (A–G)

### A. Application Layout (`resources/views/layouts/**` & `partials/**`)
- **`layouts/base.blade.php` (609L — Admin Shell Utama):** Memuat `@vite(['resources/css/app.css', 'resources/css/vendor.css', 'resources/js/app.js'])`, CDN Flatpickr, `ToastMagic`, `@livewireScripts`, `partials/scripts.blade.php` (`bundle.js` berisi jQuery `3.7.0`, Bootstrap `5.3.0`, DashLite `2.3`, Select2 `v4.0.x`, SweetAlert2 `v9.17.2`, Toastr `2.1.4`), `@persist('sidebar')`, `partials/header.blade.php` (dynamic breadcrumbs 47 rute, `⌘K` Command Palette, locale switcher `id/en`, Notification Bell, Fullscreen, `<x-theme-toggle>`, User Dropdown), `AnnouncementBanner`, `GlobalSchedulerTaskDock`, dan `<x-custom.modal.navigation-confirmation />`.
  - **Defect L102–111:** Masih memuat script viewport hack `initial-scale=0.7` untuk mobile `<= 767px` yang melanggar `mobile-first-matrix.md:39-44`.
  - **Defect L118:** `vendor.css` dimuat setelah `app.css` sehingga `.badge { --bs-badge-color: #fff }` menimpa badge lunak 1-class; `partials/scripts.blade.php:77-175` tidak memakai `data-navigate-once` sehingga listener `toastMagic` menumpuk tiap `wire:navigate`.
- **`layouts/guest.blade.php` (135L — Auth, Legal & Onboarding):** Memuat `app.css`, `auth.css`, `app.js`, `auth-ui.js`, dan `ToastMagic`, **tetapi tidak memuat `bundle.js` maupun `vendor.css`** — mematahkan Select2 di `PageSetProfile` (`/s/profile`, `page-set-profile.blade.php:81,107`) dan menyebabkan `Swal === undefined`.
- **`layouts/app.blade.php` (47L — Legacy Jetstream & default `config/livewire.php:43`):** Dipakai `/user/profile` (menimpa nama rute `profile.show` milik `routes/web.php:90`) dan `/user/api-tokens`. **Ketiadaan total:** `vendor.css`, `bundle.js`, Select2, SweetAlert2, ToastMagic, dan Dark Mode (`bg-gray-100` hardcoded).
- **Vendor `/waku/dashboard`:** Layout HTML standalone memuat Tailwind CDN & SweetAlert2 v11 CDN tanpa CSP nonce atau `layouts.base` (namun sudah diproteksi `navigation_confirm` di `config/sidebar.php`).

### B. Dashboard (`dashboard.blade.php`, `system-management-center`, `health-dashboard`, `form-report`)
- Dashboard utama memakai `WithProgressiveDeferredLoad` + 7 chart ApexCharts + KPI cards + `DashboardWidgetRegistry`.
- Celah: `dashboard.blade.php` menggunakan hero header & empty state (`L1068`) custom, bukan `<x-custom.table.executive-header>` / `<x-custom.table.empty-state>`; `Dashboard.php:84` memancarkan event mati `$this->dispatch('alert', ...)`; `HealthDashboard.php:92` memancarkan event mati `$this->dispatch('toast', ...)`.

### C. CRUD Pages (58 Routed Livewire Pages)
- **Pagination:** 100% view paginasi memakai `<x-custom.table.pagination>` (0 `$paginator->links()` polos!), namun 2 class (`PageUserDetail`, `StorageCenter`) memakai raw `Livewire\WithPagination` dan `IamUserOverrideManager` memakai `WithCustomPagination` tanpa method `public function search()`.
- **Bulk Actions & Cross-Page Selection:** 16 tabel memakai `<x-custom.table.selection-banner>`, namun `iam-feature-flag-list` & `provider-index` memakai checkbox `selected` tanpa `selection-banner` maupun `<x-custom.job-progress-overlay />`, dan **11 tabel bulk action mengeksekusi `bulkButton` tanpa konfirmasi SweetAlert2**.
- **Filter Panel:** **6 halaman** (`short-url-manager`, `announcement-manager`, `iam-access-request-list`, `iam-feature-flag-list`, `iam-permission-list`, `iam-role-list`) mengirim `:component="$this"` alih-alih `:filterFields="$this->filterFields()"` -> merender **0 field filter**!
- **Executive Header:** 47 view patuh; 11 view (`dashboard`, `profile-settings`, `page-user-detail`, `page-dinamis-form`, 7 halaman IAM) memakai hero card custom.

### D. Forms
- Campuran `<x-custom.forms.select2>` (35 pemanggilan), manual `.js-select2` (39), custom script Select2 (20), dan **38 native `<select>`** (15 di modal, 22 dropdown filter dari `filter-panel`, 12 di form/toolbar admin).
- Date picker tidak seragam: Flatpickr CDN pada `dinamis-field` vs 12+ halaman memakai `<input type="date">` / `<input type="datetime-local">` native.
- `wire:loading` anti-premature: **0** pelanggaran `.d-flex` pada `wire:loading`, namun **1** elemen tanpa `wire:target` (`page-set-profile.blade.php:150`) dan **21** elemen tanpa `style="display: none;"`.

### E. Modals (68 Total)
- **Fragmentasi berat:** 45+ modal ditulis manual (`<div class="modal fade">`) padahal `<x-ui.modal>` (0 penggunaan aktif) dan `<x-custom.modal>` (0) tersedia.
- **29 modal** dibuka via `wire:click` server roundtrip (`@if($show...) .modal.fade.show.d-block`), termasuk 14+ Create modal yang tidak butuh komputasi server sebelum dibuka.
- **15 native `<select>` di dalam modal** + 3 modal `.js-select2` (`provider-form:53,106`, `provider-settings:139`, `backup-center:454`) tanpa `dropdownParent`.

### F. Notifications & Confirmations
- 4 mekanisme konfirmasi bersaing (`confirmAction`/`WithSweetAlert`, 37 `wire:confirm`, 32 `alert`/`confirm`, dan 1 redundant `<x-confirmation-modal>` di `api-token-manager:216`).
- 6 mekanisme notifikasi bersaing (`toastMagic`, 68 dead `sweet-alert`, dead `toast`/`alert`/`swal:alertto`, `WithCustomTraits::alertMessage` -> `swal:alert`, `NioApp.Toast`, `Swal.mixin({ toast: true })`, plus 5 swallowed session flashes).

### G. Interactive Components
- **Tabs:** 24 view + 10 IAM view patuh pada `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>`. 4 bypass ditemukan: `queue-monitor.blade.php:604-620` (`.qm-modal-tab-btn`), `my-access-requests.blade.php:59-67` (`.btn-group`), `page-set-profile.blade.php:39-49` (`.profile-nav`), dan CSS mati `.sec-nav-pills` di `iam-styles.blade.php`.
- **Tooltips:** `<x-custom.tooltip-hint>` digunakan konsisten di 318 tempat (63 file) dengan supervisor global anti-stuck.
- **Badges:** `<x-custom.badge.live-status>` digunakan di 128 tempat (57 file); 5 view masih menulis `<span class="badge"><span class="dot">` manual.
- **Import Wizard & Shimmer:** `<x-custom.import.*>` dan `<x-custom.shimmer.*>` (82 pemanggilan) sudah teradopsi kuat (5 halaman rute ringan belum memakai `WithProgressiveDeferredLoad`: `NotificationPreferences`, `ProviderForm`, `PageDinamisForm`, `PageSetProfile`, dan legacy Jetstream).

---

## Deliverable 4 — Page, Route & Modal Inventory Summary

### 4.1 Inventaris Rute & Halaman (`219` Total Routes)
- **Admin/App Pages (`64` GET routes -> `58` routed Livewire classes + `1` vendor HTML):**
  - *Core & Account (`10`):* `/dashboard` (`Dashboard`), `/account/profile` (`ProfileSettings`), `/account/my-activity` (`MyActivityLog`), `/account/access-requests` (`MyAccessRequests`), `/account/notifications/preferences` (`NotificationPreferences`), `/web/settings` (`WebSettings` + `SmartNavigationSettings`), `/web/notification` (`PageNotifikasiList`), `/data/user/{role}/list` (`TableUserList`), `/system/users/detail/{id}` (`PageUserDetail`), plus 2 legacy Jetstream (`layouts.app`): `/user/profile`, `/user/api-tokens`.
  - *IAM Center (`14`):* `/system/iam/{access,roles,roles/{id},permissions,permission-groups,overrides,feature-flags,feature-flags/{id},scopes,access-requests,access-requests/{id},audit-logs,simulator,settings}`.
  - *System, Infra & Cloud Storage (`18`):* `/system/{overview,queue-monitor,scheduler-monitor,logs,notification-center,whatsapp-templates,database-monitor,backup-center,storage-center,security-center,audit,announcements}` + `/system/cloud-storage/{dashboard,providers,providers/add,providers/{id}/settings,queue,browser}`.
  - *16 Platform Extensions (`14` default-aktif + `2` opt-in `sso_oidc`, `ai_assistant`):* `/form/s/{slug}/{id?}`, `/system/forms` (`index`, `{id}/builder`, `{id}/submissions`, `{id}/report`), `/system/dinamis-form/layanan` (`index`, `{id}/form`, `status-sop`), `/system/{signature/settings,letter-formats,visitor-device-center,access-key-management,organization-units,short-urls,campaigns,workflows,webhooks,documents,reports,sso-oidc,ai-assistant}`, plus vendor `/waku/dashboard`.
- **Guest, Auth & Public HTML (`14` GET routes):** `/login`, `/register`, `/forgot-password`, `/forgot-password/{verify-otp,reset-otp}`, `/reset-password/{token}`, `/force-change-password`, `/email/verify`, `/two-factor-challenge`, `/user/confirm-password`, `/s/profile` & `/set-profile` (`PageSetProfile`), `/terms-of-service`, `/privacy-policy`, `/blocked`, plus 15 HTTP error pages (`400..504`, `custom`).
- **Lainnya (`141` routes):** 5 web redirects, 8 authenticated downloads/streams, 30 Auth/Fortify POST/PUT/DELETE, 3 health/metrics probes (`/up`, `/up/ready`, `/metrics`), 27 `/waku/dashboard/*` AJAX + 1 webhook, 32 `/api/*` REST endpoints, 35 Livewire/Debugbar/Boost/Sanctum/Broadcast endpoints.
- **Orphan / Unmounted:** 10 Livewire classes (`ModalSecurityOtp`, `SystemSettingModal`, `SystemSettingManager`, `System\GlobalSchedulerTaskDock`, `TableStorage{Large,Logs,Temp}`, `Components\Dashboard\{MetricCards,WelcomeBanner}`, `Shared\Table\DataTable`) & 3 orphan Blade views (`summary-warga-list`, `table-account-list`, `page/home`).

### 4.2 Inventaris Lengkap `68` Modal, Dialog, Drawer & Overlay

| Kategori | Jumlah | Rincian & Status Kepatuhan |
| :--- | :---: | :--- |
| **Reusable Modal Wrappers** | **8** | 4 unused (`<x-custom.modal>`, `<x-ui.modal>`/`confirm`, `<x-shared.modals.confirmation>`, `<x-custom.preview-image>`); 4 Jetstream (`<x-modal>`, `<x-dialog-modal>`, `<x-confirmation-modal>`, `<x-confirms-password>` [7x]). |
| **Global Shell Modals & Overlays** | **7** | `navigation-confirmation` (valid 3-choice), `admin-brand-info`, `global-command-palette`, `global-scheduler-task-dock` + `job-progress-overlay`, `login-notice-modal`, `filter-panel` bottom-sheet, + 2 unused offcanvas (`partials/theme_settings.blade.php`). |
| **Client-Side Triggered Feature Modals** | **19** (+2 unmounted) | `#campaignFormModal` (4 Select2), `#formMetaModal`, `#duplicateFormModal`, `#versionSnapshotModal`, `#submissionDetailModal`, `#orgUnitModal`, `#importEditRowModal`, `#logoEditorModal`, `#brandAssetPreviewModal`, `#bannerPreviewModal`, `#modalReview` *(valid textarea, tapi menumpuk `wire:confirm` di L186,199!)*, `#modalAddTarget` *(4 native `<select>`!)*, `#modalAddFlag`, `#modalAddScope`, `#exceptionModal` *(custom `.qm-modal-tab-btn`)*, `#outputModal`, `#modalManualBlacklist`, `#modalVisitorDetail`, `#serviceFormPreviewModal`, + unmounted `#modalSecurityOtp` & `#systemSettingModal`. |
| **Server-Roundtrip `@if($show...)` Modals** | **29** | `#modalMyAccessRequest` *(3 native `<select>`)*, `user-form-modal`, `#modalChangeRole` *(1 native `<select>`)*, `document-center` (2 modals, *2 native `<select>`*), `import-history-modal`, `report-builder-index` *(2 native `<select>`)*, `#modalShortUrlForm`, `sso-provider-manager`, `#modalWebhookEndpoint`, `webhook-manager` rotate secret *(duplikat Yes/No saat `$sudoActive`!)*, `workflow-studio` (3 modals, *1 native `<select>`*), `page-notifikasi-list`, `page-user-detail` audit, `#modalAnnouncementForm` *(1 native `<select>`)*, `my-activity-log`, `unified-audit-explorer`, `#smartNavEditModal`, `access-key-list` (3 modals), `backup-center` (3 modals, *broken `wire:model.live` Select2*), `provider-form` & `provider-settings` Sudo, `database-monitor` & `table-database-statistics` Sudo (2), `#serviceCatalogFormModal`, `service-status-manager`, `iam-audit-log`, `iam-permission-list` *(1 native `<select>`)*, `#modalCreateRole`, `iam-user-override-manager`, `#letterFormatEditModal`, `storage-center` (2 modals), `wa-template-index` (2 modals). |
| **Legacy Jetstream Modals** | **5** | `api-token-manager` (3: `displayingToken`, `managingApiTokenPermissions`, **`confirmingApiTokenDeletion` [L216 — DUPLIKAT SWEETALERT!]**), `delete-user-form` (valid password), `logout-other-browser-sessions-form` (valid password). |

---

## Deliverable 5 — SweetAlert2 Usage & Violation Audit

1. **Integrasi & Versi:** SweetAlert2 **`v9.17.2`** dimuat melalui `public/assets/js/bundle.js` hanya di `layouts/base.blade.php` (absen di `layouts/guest.blade.php` & `layouts/app.blade.php`).
2. **Temuan Kritis Arsitektur SweetAlert2:**
   - **Double-Fire Bug:** `swal:confirm` dan `swal:confirmWithPassword` dipasang ganda di `public/assets/js/custom/custom-scripts.js:89,131` dan `resources/js/utils/csp-helpers.js:128,170` (guard flag tidak dibagi -> muncul **2 dialog bertumpuk** per klik!).
   - **Duplicate Helper & Page Leak:** `confirmAction` / `swalConfirm` didefinisikan ulang di `partials/scripts.blade.php:84-155` (tanpa `data-navigate-once`); `page-user-detail.blade.php:1189-1216` mendaftarkan listener `swal:alert` permanen kedua dengan format payload berbeda.
   - **API `v9.17.2` Bugs:** `custom-scripts.js:54` mengirim `didClose` (hanya v10+ -> console warning); `StorageCenter.php` mengirim `icon: 'danger'` pada **6 pemanggilan** (`L458,472,486,574,748,852` -> render tanpa ikon!).
   - **3 Hierarki Tombol Saling Bertentangan:** `swal:alert` memakai `"Yes"` hijau (`#1ee0ac`) & `"No"` merah (`#e85347`) untuk aksi hapus!; `swal:confirm` memakai confirm kiri; `confirmAction` memakai `reverseButtons: true` dengan `.btn-light` (bocor putih di Dark Mode).
   - **Dark Mode Contrast Failure:** `dashlite.css` hanya menarget `.dark-mode .swal2-popup` (1 dari 5 Quad-Ancestors) dan tidak men-style `.swal2-title` -> `#364a63` di atas `#101924` (**kontras 1,91:1 tak terbaca!**).
   - **Zero `showLoaderOnConfirm`:** 0 pemanggilan menggunakan loading state di dalam dialog.
3. **Pelanggaran Konfirmasi Terverifikasi:**
   - **37 `wire:confirm` (Native Browser Confirm) di 24 Blade Files:** `dinamis-field:630`, `dinamis-form:283`, `page-notifikasi-list:56,616`, `smart-navigation-settings:27`, `announcement-manager:155`, `notification-template-studio:488`, `report-builder-index:98`, `form-index:272,284`, `form-builder:219`, `organization-unit-manager:233`, `sso-provider-manager:54`, `short-url-manager:151`, `campaign-manager:221`, `webhook-manager:133`, `signature-setting:371`, `iam-access-request-detail:186,199`, `iam-feature-flag-detail:131,244`, `iam-permission-group-manager:158`, `iam-security-setting:616` (`revokeAllSessions`), `iam-role-list:241`, `iam-user-scope-manager:267`, `iam-feature-flag-list:388`, `letter-format-index:200`, `service-schema-builder:99`, `service-status-manager:37,121,255,344,554`, `wa-template-index:504,623`, `access-key-list:205`, `my-access-requests:135`.
   - **24 `alert(...)` (7 file) & 8 fallback `confirm(...)` (4 file):** `signature-pad.blade.php:98`, `etc/signature-pad:98`, `security-otp-modal.js:76`, `csp-helpers.js:515,539`, `custom-scripts.js:361`, `dinamis-form-alpine-v2.js` (9 calls), `dinamis-form-alpine.js` (8 calls).
   - **11 Tabel Bulk Action Tanpa Konfirmasi (`bulkButton` langsung eksekusi):** `TableUserList:221` (termasuk `force_delete`, `reset_password`, `force_logout`!), `PageNotifikasiList:297`, `VisitorList:32`, `NotificationCenter:207`, `IamAccessRequestList:56`, `IamRoleList:70`, `IamUserScopeManager:86`, `IamFeatureFlagList:202`, `ProviderIndex:64`, `SchedulerMonitor:128`, `AccessKeyList:71`.
   - **26+ Aksi Destruktif/Kritis Tunggal Tanpa Konfirmasi:** `ImportHistoryModal::deleteJob`, `UniversalImportWizard::removeUploadedFile`, `WithJobProgress::cancelJobProgress` (`job-progress-overlay:124`), `CampaignManager::cancelCampaign`, `StorageCenter::purgeAllExpired` / `quarantineSingle` / `rotateLog`, `SystemManagementCenter::disableMaintenance`, `ServiceStatusManager:277` (`resetToDefaultWorkflow` di empty state!), `FormIndex::publishVersion`, `IamUserOverrideManager::toggleDenyOverride`, dll., serta 0 dirty-form guard (`beforeunload`/`livewire:navigating`).

---

## Deliverable 6 — ToastMagic Usage & Violation Audit

1. **Integrasi & Versi:** `devrabiul/laravel-toaster-magic` **`v2.6.0`** (`config/laravel-toaster-magic.php`, `timeOut => '2500'`, `theme => 'material'`). Mendukung `success`, `error`, `warning`, `info` melalui Livewire v4 DOM listener (`window.addEventListener('toastMagic', ...)`), PHP Facade (`ToastMagic::success(...)`), dan JS singleton **`window.toastMagic`**.
2. **Pemakaian Valid Saat Ini:** `WithSweetAlert::alertMessage*()` (`~192` pemanggilan di 29+ class + `58` dispatch `toastMagic` langsung di 15 file PHP + `4` dispatch JS valid). `0` pemanggilan PHP Facade `ToastMagic::success()` untuk flash lintas redirect.
3. **Pelanggaran & Defect Kritis Terverifikasi:**
   - **71 Event Notifikasi Mati (0 Listener — Black Hole!):**
     - **68 `$this->dispatch('sweet-alert', ...)` di 21 Livewire classes:** `ProfileSettings` (1), `AnnouncementManager` (3), `ReportBuilderIndex` (3), `DocumentCenter` (2), `ShortUrlManager` (3), `WorkflowStudio` (5), `SsoProviderManager` (2), `WebhookManager` (5), `IamPermissionGroupManager` (2), `IamUserScopeManager` (3), `IamSimulator` (1), `IamUserOverrideManager` (4), `IamFeatureFlagDetail` (4), `IamAccessRequestDetail` (5), `IamRoleDetail` (1), `IamSecuritySetting` (6), `IamRoleList` (4), `IamAccessManager` (5 — duplikasi terhadap `toastMagic`), `IamPermissionList` (2), `IamFeatureFlagList` (3), `MyAccessRequests` (4).
     - **1 `$this->dispatch('toast', ...)`:** `HealthDashboard.php:92`.
     - **1 `$this->dispatch('alert', ...)`:** `Dashboard.php:84`.
     - **1 `$this->dispatch('swal:alertto', ...)`:** `WithSweetAlert.php:50`.
   - **2 Broken JS Calls (`TypeError`):** `resources/js/utils/csp-helpers.js:506,530` memanggil `window.ToastMagic.show(msg, 'error')` pada constructor huruf besar.
   - **Split-Brain `WithCustomTraits::alertMessage()` (`20` panggilan di `5` class):** `LetterFormatIndex` (6), `SignatureSetting` (4), `WaTemplateIndex` (6), `WithFormDinamis` (2), `UserFormModal` (2) memicu modal blocking `swal:alert` alih-alih ToastMagic!
   - **5 Swallowed Session Flashes:** `EnsureUserProfileIsComplete.php:70,116` (`warning`), `AuthenticateAttemptGuard.php:180` (`error`), `WebSettings.php:197` (`flash_warning`), `TableUserList.php:240` (`error`).
   - **Timeout & Dark Mode Leaks:** `WithSweetAlert::alertMessage()` mengabaikan argumen `$timer` & `$position` (validasi 15s jatuh ke 2,5s); vendor CSS hanya menarget `body[theme="dark"]` (tak pernah diset) + `custom.css:1759` memaksa `#ffffff !important` pada `.toast-danger` & sudut lancip `0px` pada `.toast-success/warning/info` -> bocor putih di Dark Mode!
   - **Layout Gap:** `layouts/app.blade.php` tidak menyertakan `ToastMagic::styles()` maupun `ToastMagic::scripts()`.

---

## Deliverable 7 — Select2 Usage Audit (`101` `<select>` Tags Across `47` Blade Files)

| Kategori | Jumlah Tag `<select>` | Rincian & Status Kepatuhan |
| :--- | :---: | :--- |
| **A — Canonical `<x-custom.forms.select2>`** | **1** template (`35` pemanggilan di 19 file) | Patuh dasar (`select2-field.js`), namun terkena clobber dari global `reinitSelect2` (8 class PHP + `filter-panel`), kurang `$wire.$watch` untuk form reset, `:required` tidak diteruskan di `dinamis-field:421,425`, dan rusak di `PageSetProfile` (`layouts.guest` tanpa `bundle.js`). |
| **B — Unused Legacy Wrappers** | **3** (`0` pemanggilan) | `select-box.blade.php`, `select2-array.blade.php`, `select2-pluck.blade.php`. |
| **C — Manual `.js-select2` / `.js-select2-filter`** | **39** | `7` infra (`filter-panel:149,253`, `dinamis-field` statis, `column-input`, 2 pagination legacy), `19` bulk-action selects (tercampur `data-search="on"`, 3 tanpa `data-csp-selectbox-model`, 3 ID `storage-center` terkena `reinitSelect2`), `13` manual form/modal selects (`backup-center:454` rusak `wire:model.live` dalam `wire:ignore`; `provider-form:53,106` & `provider-settings:139` tanpa `dropdownParent`). |
| **D — Custom-Scripted Select2 (Non-`.js-select2`)** | **20** | `campaign-manager` (4), `form-builder` + `conditional-logic-editor` (7), `form-index` (1), `form-report` (1), `importWizardSelect2` (6), `security-center:1248` (1) — **19 di antaranya tidak menyetel `allowClear: true`**! |
| **E — Pure Native HTML `<select>` (NO Select2)** | **38** (+ `22` instance filter!) | **15 di dalam Modal** (`iam-feature-flag-detail:306,320,337,356`, `my-access-requests:178,185,195`, `report-builder-index:135,142`, `document-center:179,224`, `table-user-list:1204`, `announcement-manager:205`, `workflow-studio:367`, `iam-permission-list:338`), **2 template `filter-panel:197,227`** (`type='select'|'boolean'` -> **22 native dropdown di 18 tabel**!), **12 form/toolbar admin** (`profile-settings:834,842,850,858`, `workflow-studio:154,214,222`, `iam-simulator:187,203`, `security-center:355,905`, `iam-user-override-manager:181`, `iam-security-setting:316`), **9** pagination/auth/unused. |

**9 Competing Select2 JS Initializers Ditemukan:** `NioApp.Select2` (`bundle.js`), `autoHydrateSelect2` (`partials/scripts.blade.php:343`), `select2Field` (`select2-field.js`), global destructive `reinitSelect2` (`custom-scripts.js:222`), `shown.bs.modal` (`custom-scripts.js:441`), `userBulkSelect` (`user-bulk-select.js`), `importWizardSelect2` (`import-wizard-dropzone.js`), `tableSelect2Filter` (`csp-helpers.js:577`), dan 4 inline `<script>` halaman + `dinamis-form-alpine-v2.js` fallback.

---

## Deliverable 8 — Select2 Clear (`X` / `allowClear`) Functionality Audit

10 akar masalah terverifikasi secara forensik yang membuat tombol Clear (`X`) hilang, tidak bisa diklik, error, atau gagal sinkronisasi:

1. **DashLite `NioApp.Select2` Memaksa `allowClear: false` (`bundle.js` offset `174158`):** Membaca `data-clear` (0 file mengisinya) pada `docReady`, sehingga tombol `X` hilang pada full-page load, lalu muncul mendadak via `autoHydrateSelect2` saat `wire:navigate`!
2. **19 Custom-Scripted Select2 Melewatkan `allowClear: true`:** `campaign-manager` (4), `form-builder` (7), `form-report` (1), `importWizardSelect2` (6), `shown.bs.modal` (`custom-scripts.js:451`).
3. **Global `reinitSelect2` Merusak Konfigurasi (`custom-scripts.js:222-238`):** Menghancurkan seluruh `.js-select2` di halaman (otomatis terpicu 50ms saat `filter-panel` dibuka) dan menginisialisasi ulang dengan bare `{ allowClear: true }`, menghapus opsi `select2Field`.
4. **Crash `TypeError: Cannot read properties of undefined (reading 'id')`:** Saat `reinitSelect2` menyetel `{ allowClear: true }` pada `<select>` tanpa `data-placeholder` (6+ manual `.js-select2`), klik `X` crash di `this.$element.val(this.placeholder.id)`.
5. **Ketiadaan `<option value=""></option>` Kosong:** 7 manual `.js-select2` tidak memiliki `<option value="">` (klik `X` menghasilkan `selectedIndex = -1` / `null`), dan beberapa mengisi teks di `<option value="">Semua...</option>` yang membingungkan placeholder Select2 v4.0.x.
6. **CSS Arrow Overlap (Hitbox `X` Tertutup Panah Dropdown):** Di luar `.dinamis-select2-wrap`, `dashlite.css:25852` + `custom.css:4006,4011,7790` menaruh `.select2-selection__arrow` (`36px` wide, `right: 8–10px` -> area `8–46px`) tepat **di atas** `.select2-selection__clear` (`padding-right: 28px`), sehingga klik `X` sebenarnya mengklik panah dropdown!
7. **CSS Flex Shrink-Wrap (`custom.css:3997,4604,7753`):** `.select2-selection--single { display: flex !important }` tanpa `width: 100%` pada `.select2-selection__rendered` membuat `X` melayang di tengah teks atau di sebelah kiri (`.faq-management-card`).
8. **Bug Auto-Reopen Dropdown Saat Klik `X`:** `bundle.js` `_handleClear` memanggil `this.trigger("toggle", {})`. Hanya `select2-field.js` yang menahan `select2:opening`; 8 initializer lainnya langsung membuka dropdown (atau bottom-sheet mobile!) setiap kali `X` ditekan.
9. **Filter Panel `Reset` Tidak Mereset Select2 (`WithTableFilter.php` + `custom-scripts.js:189`):** Event `resetSelect`/`reset-select2` dibatasi hanya untuk `.bulk-select-wrap`; seluruh filter Select2 di dalam `wire:ignore` tetap menampilkan nilai lama secara visual!
10. **Form/Modal Reset & Multi-Select Desync:** `select2-field.js` tidak memiliki `$wire.$watch(model)` (hanya 3 file PHP yang memanggil `select2:sync-values`), multiple select mengunci `allowClear: false`, dan `import-wizard-dropzone.js:163` (`if (val !== '')`) mengabaikan penghapusan nilai menjadi kosong.

---

## Deliverable 9 & 10 — Component Reuse & AI Agent Rule Enforcement Analysis

- **Reusable Component Registry:** Seluruh **98 Blade components** (57 aktif, 41 unused) dan **30 UI traits** telah dipetakan secara rinci di [`docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md#3-reusable-component--ui-trait-registry`](../standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md).
- **Mengapa AI Agent Mengabaikan Rules Sebelumnya (Root Cause Synthesis):**
  1. **Discovery Failure:** 0/34 `.agents/rules/` auto-loaded + `AGENTS.md` truncated (`27,4KB > 24KB`) + broken `@.ai/rules/index.md` pointer + 0 cross-agent entrypoints (`CLAUDE.md`, `.cursor/rules/`, `.github/copilot-instructions.md`).
  2. **Content & Priority Gaps:** ToastMagic, SweetAlert2, Select2 Clear `X`, dan PRD Gate absen dari `AGENTS.md`, sementara 8 kontradiksi antar-rule memberi sinyal rancu (contoh: `AGENTS.md:29` menyarankan Bootstrap confirmation modal; `05-Table-Standard.md` menyarankan `dropdownAutoWidth: true`).
  3. **Process Gap:** Tanpa Gate 1–7 yang mewajibkan pemetaan PRD -> Global Rules sebelum implementasi dan laporan kepatuhan (`PASS/FAIL/N/A`) sebelum selesai, agent berfokus hanya pada kebutuhan bisnis PRD dan menulis pola ad-hoc (`wire:confirm`, `sweet-alert`, native `<select>`).
- **Perubahan Tata Kelola yang Telah Diterapkan:**
  - `AGENTS.md` dirapikan menjadi **`< 20 KB`** (0 truncation), memperbaiki pointer ke `@.agents/rules/index.md`, menambahkan Rules 1–5 + Gates 1–7.
  - `.agents/rules/00-mandatory-ui-ux-and-prd-gate.md` ditempatkan 1 level dengan `trigger: glob` agar otomatis terinjeksi oleh Antigravity pada semua file UI/Livewire/Extension/Module/PRD.
  - Jembatan tipis tanpa duplikasi dibuat di `CLAUDE.md`, `.cursor/rules/00-xproject-mandatory-standards.mdc`, dan `.github/copilot-instructions.md`.
  - Seluruh konflik di `.agents/rules/` (`sweetalert-dialogs.md`, new `toastmagic-notifications.md`, `select2-standards.md`, `livewire-loading-states.md`, `bulk-action-and-table-select2.md`, `modal-design-admin.md`, `modal-mobile-standards.md`, `index.md`, `README.md`) dan `docs/` (`09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`, `standards/README.md`, `05-Table-Standard.md`, `coding-conventions.md`, `module-development.md`, `docs/README.md`) telah diselaraskan.

---

## Deliverable 14 — Prioritized Technical Remediation Backlog (Untuk PRD Perbaikan Kode Berikutnya)

> *Sesuai aturan Implementation Safety (§9), backlog berikut **TIDAK** diubah dalam audit ini; gunakan sebagai input PRD perbaikan teknis terpisah yang disetujui.*

| Prioritas | Paket Perbaikan Kode Aplikasi | Target File Utama |
| :---: | :--- | :--- |
| **P0** | Migrasi **71 dead dispatches** (`68` `sweet-alert` + `toast` + `alert` + `swal:alertto`) & `WithCustomTraits::alertMessage` ke `WithSweetAlert::alertMessage*` (`toastMagic`); perbaiki `window.ToastMagic.show()` -> `window.toastMagic.error()` (`csp-helpers.js:506,530`). | 21 Livewire classes, `WithCustomTraits.php`, `csp-helpers.js` |
| **P0** | Pasang SweetAlert2 confirmation pada **11 tabel bulk action** (`bulkButton`) & **37 `wire:confirm`** + hapus duplicate listener `swal:confirm`/`swal:confirmWithPassword` (`custom-scripts.js` vs `csp-helpers.js`) + perbaiki `icon: 'danger'` di `StorageCenter.php` (6x). | 24 Blade files, `TableUserList`, `custom-scripts.js`, `csp-helpers.js`, `StorageCenter.php` |
| **P1** | Perbaiki **10 akar masalah Select2 Clear (`X`)**: hapus global destructive `reinitSelect2`, sinkronkan `resetFilter()` + `$wire.$watch` pada `select2-field.js`, perbaiki CSS arrow overlap di `custom.css`, ganti `filter-panel` `'type' => 'select'` (22 dropdown) & **15 native `<select>` di modal** menjadi `<x-custom.forms.select2>`, dan perbaiki **6 filter panel `:component="$this"`**. | `select2-field.js`, `custom-scripts.js`, `custom.css`, `filter-panel.blade.php`, 18 table classes, 15 modal selects |
| **P1** | Perbaiki Dark Mode contrast `.swal2-title` (`#f1f5f9`), `.toast-item` (5 Quad-Ancestors), `.select2-selection--multiple` chips, serta lengkapi `layouts/app.blade.php` & `PageSetProfile` (`layouts.base`) + hapus viewport hack `initial-scale=0.7` (`layouts/base.blade.php:102-111`). | `resources/css/custom.css`, `layouts/{base,app}.blade.php`, `PageSetProfile.php` |
| **P2** | Konversi **29 server-roundtrip Create modals** ke client-side `data-bs-toggle="modal"`, konsolidasikan `<x-ui.modal>` / `<x-custom.table.bulk-action-bar>` / `<x-custom.alert>`, serta bersihkan 41 komponen Blade & 10 Livewire class orphan. | 37 Livewire views, `components/ui/modal.blade.php` |
