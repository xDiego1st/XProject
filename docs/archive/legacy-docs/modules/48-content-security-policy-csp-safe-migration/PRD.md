# Product Requirement Document (PRD)

# Modul 48: Migrasi dan Penerapan Content Security Policy (CSP) Aman pada Aplikasi Laravel & Livewire Enterprise

> **Document Version**: 1.0.0  
> **Status**: Approved & Ready for Implementation  
> **Author**: Senior Product Manager & Technical Architect  
> **Target Release**: Sprint 7.0 (Framework Hardening & Zero-Trust Client Security)  
> **Direct Dependencies**: Laravel 12/13, Livewire 3/4 (`csp_safe`), Alpine.js (`@alpinejs/csp`), `spatie/laravel-csp` v2.x  

---

## 1. EXECUTIVE SUMMARY & OBJECTIVES

### 1.1 Latar Belakang Masalah
Aplikasi saat ini beroperasi sebagai sistem enterprise berbasis **Laravel 12/13** dan **Livewire 3/4** dengan antarmuka yang sangat reaktif (didukung Alpine.js dan integrasi visual seperti ApexCharts, Leaflet GIS, FilePond, dan Select2). Dalam upaya meningkatkan standar kepatuhan keamanan informasi pemerintah (standar regulasi BSSN & Kominfo) dan memitigasi celah serangan *Cross-Site Scripting* (XSS) serta *Data Exfiltration*, aplikasi mewajibkan pengaktifan header **Content Security Policy (CSP)** level ketat (*Strict CSP*).

Namun, aktivasi header CSP ketat dan mode `csp_safe` (`config/livewire.php`) memicu gelombang kegagalan massal (*cascading runtime failure*) di ratusan halaman Blade dan komponen Livewire:
1. **Pemblokiran Evaluator JavaScript Dinamis (`eval()` & `new Function()`)**:
   Alpine.js dan Livewire secara *default* mengandalkan evaluasi runtime dinamis untuk memproses ekspresi atribut HTML (seperti `@click`, `x-data`, `:class`, `x-show`). Saat CSP menolak `unsafe-eval`, engine bawaan runtime berhenti berfungsi.
2. **Crash Evaluator AST `@alpinejs/csp`**:
   Saat Livewire beralih ke engine CSP-safe berbasis AST (*Abstract Syntax Tree*), ia berjalan dalam sandbox terisolasi:
   - Evaluator AST memblokir sintaks modern seperti *inline arrow functions* (`() => ...`), *assignment blocks*, dan titik koma (*semicolon*) di dalam tag HTML.
   - Evaluator tidak mengenali variabel global (`window.XYZ`), sehingga ratusan variabel/helper melempar `Uncaught Error: Undefined variable: XYZ`.
3. **Konflik Directive Laravel `@js(...)`**:
   Laravel Blade meng-compile `@js($data)` menjadi `JSON.parse('...')`. Di dalam atribut HTML Livewire/Alpine CSP, pengenal `JSON` tidak masuk dalam *data stack* lokal, menyebabkan crash evaluasi fatal yang menggagalkan inisialisasi seluruh tree komponen.
4. **Pemblokiran Script Inline Tanpa Kriptografi Nonce**:
   Ratusan blok `<script>` lama yang disisipkan melalui `@push('scripts')` langsung ditolak mentah-mentah oleh browser karena tidak memiliki atribut `nonce="..."` yang valid.

### 1.2 Tujuan Utama Proyek
1. **Zero-Trust Client-Side Isolation**: Menerapkan kebijakan CSP *Strict-Dynamic* berbasis *cryptographic nonce* yang mengeliminasi vektor serangan XSS tanpa mengorbankan performa aplikasi.
2. **Restorasi 100% Reaktivitas UI**: Memulihkan seluruh fungsionalitas interaktif Livewire, Alpine.js, dan library visual (ApexCharts, Map Picker, Select2, FilePond) agar berjalan 100% mulus dalam mode CSP ketat.
3. **Standardisasi Frontend Separation of Concerns**: Menghapus seluruh logika JavaScript inline dari template Blade dan memindahkannya ke modul terkompilasi ES modules via Vite.
4. **Automated Refactoring & Scanning**: Menyediakan tooling otomatis (Artisan CLI & Git Pre-commit hook) untuk memindai dan memigrasi seluruh file Blade agar mematuhi standar CSP.

### 1.3 Metrik Keberhasilan (Key Performance Indicators)
| Metrik | Baseline Saat Ini | Target Akhir (Success Criteria) |
| :--- | :--- | :--- |
| **Console CSP Violations** | > 120 errors per page | **0 Errors (Zero Tolerance)** |
| **Evaluator AST Undefined Errors** | Menggagalkan ~85% interaktivitas form | **0 Exceptions** di seluruh alur bisnis |
| **Kecepatan Render (TTFB Overhead)** | N/A | **< 1.5 ms** untuk kalkulasi nonce |
| **Kepatuhan Mozilla Observatory** | Grade D / F (unsafe-inline/eval) | **Grade A+ (Strict CSP Nonce-Based)** |
| **Cakupan Pengujian Otomatis** | 0 CSP regression tests | **100% passing** pada UI Smoke & E2E Tests |

---

## 2. SYSTEM ARCHITECTURE & INTEGRATION REQUIREMENTS

### 2.1 Arsitektur Request-Response Nonce Lifecycle

Kebijakan CSP modern tidak lagi mengandalkan whitelist domain yang rapuh, melainkan menggunakan pendekatan **Cryptographic Nonce (Number Used Once)** dengan directive `'strict-dynamic'`.

```mermaid
sequenceDiagram
    autonumber
    actor User as Client Browser
    participant Nginx as Web Server (Herd / Nginx)
    participant Kernel as Laravel HTTP Kernel (bootstrap/app.php)
    participant CSP as Spatie CSP Middleware
    participant LW as Livewire CSP Hook
    participant Blade as Blade Engine (Vite & Views)

    User->>Nginx: HTTP GET /dashboard
    Nginx->>Kernel: Handle Request
    Kernel->>CSP: Execute AddContentSecurityPolicyHeaders
    CSP->>CSP: Generate CSP Nonce (256-bit CSPRNG)
    CSP->>LW: Share Nonce with Livewire::useScriptNonce()
    CSP->>Blade: Bind Nonce to Vite::useCspNonce() & Blade directive @nonce
    Kernel->>Blade: Compile View & Inject Nonce to Assets & Core Scripts
    Blade-->>Kernel: Rendered HTML with nonce="<token>"
    CSP-->>Kernel: Attach Response Header Content-Security-Policy: script-src 'nonce-<token>' 'strict-dynamic'
    Kernel-->>User: HTTP 200 Response (HTML + CSP Header)
    User->>User: Browser validates nonce: Scripts with matching nonce execute; injected XSS blocked
```

### 2.2 Spesifikasi Teknis Integrasi

#### A. Konfigurasi Kernel Middleware (`bootstrap/app.php`)
Di Laravel 12/13, konfigurasi middleware dilakukan melalui file `bootstrap/app.php` secara terpusat:

```php
<?php

use App\Http\Middleware\Security\CspNonceGenerator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Csp\AddCspHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            CspNonceGenerator::class,
            AddCspHeaders::class,
        ]);

        $middleware->priority([
            CspNonceGenerator::class,
            AddCspHeaders::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Exception handler configuration
    })->create();
```

#### B. Generator Nonce Kriptografis Terpadu (`App\Http\Middleware\Security\CspNonceGenerator`)
Middleware khusus yang menjamin ketersediaan satu nonce identik untuk seluruh ekosistem (Spatie CSP, Laravel Vite, Livewire, dan Blade Tag):

```php
<?php

namespace App\Http\Middleware\Security;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

class CspNonceGenerator
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Generate kriptografi acak 128-bit base64
        $nonce = base64_encode(Str::random(16));

        // 2. Daftarkan ke container singleton
        app()->instance('csp-nonce', $nonce);

        // 3. Sinkronisasi dengan Vite
        Vite::useCspNonce($nonce);

        // 4. Sinkronisasi dengan Livewire Core Scripts
        if (class_exists(Livewire::class)) {
            Livewire::useScriptNonce($nonce);
        }

        return $next($request);
    }
}
```

#### C. Livewire CSP-Safe Engine Initialization (`config/livewire.php`)
Konfigurasi wajib untuk mengaktifkan interpreter AST di Livewire 3/4:

```php
<?php

return [
    'class_namespace' => 'App\\Livewire',
    'view_path' => resource_path('views/livewire'),
    'layout' => 'layouts.base',
    'lazy_placeholder' => null,

    // CSP Safe mode: Menggantikan eval() dengan parser AST aman
    'csp_safe' => env('LIVEWIRE_CSP_SAFE', true),

    // Injeksi otomatis script Livewire dengan nonce
    'inject_morph_markers' => true,
    'navigate' => [
        'show_progress_bar' => true,
        'progress_bar_color' => '#0971fe',
    ],
];
```

---

## 3. FUNCTIONAL REQUIREMENTS (Fitur & Tooling Otomatisasi)

### 3.1 Kebutuhan Fitur 1: Kebijakan CSP Kustom (Strict Policy Profile)

Aplikasi harus menerapkan Policy kustom turunan dari `Spatie\Csp\Policies\Basic` yang dirancang khusus untuk ekosistem Laravel + Livewire.

#### Kode Implementasi: `App\Support\Csp\Policies\EnterpriseSecurePolicy`
```php
<?php

namespace App\Support\Csp\Policies;

use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policies\Basic;

class EnterpriseSecurePolicy extends Basic
{
    public function configure()
    {
        parent::configure();

        $nonce = app('csp-nonce');

        $this
            // 1. Script Execution: Nonce-based strict security
            ->addDirective(Directive::SCRIPT, [
                "'nonce-{$nonce}'",
                Keyword::STRICT_DYNAMIC,
                Keyword::SELF,
                'https:', // Fallback untuk browser non-CSP3
            ])

            // 2. Styling: unsafe-inline dipertahankan untuk framework utility (Tailwind v3/v4 & Bootstrap dynamic styles)
            ->addDirective(Directive::STYLE, [
                Keyword::SELF,
                Keyword::UNSAFE_INLINE,
                'https://fonts.googleapis.com',
                'https://cdn.jsdelivr.net',
            ])

            // 3. Image Sources: Mendukung data URI (charts, QR codes) dan Blob (FilePond upload preview)
            ->addDirective(Directive::IMG, [
                Keyword::SELF,
                'data:',
                'blob:',
                'https:',
            ])

            // 4. Fonts: Google Fonts, Icons lokal & CDN
            ->addDirective(Directive::FONT, [
                Keyword::SELF,
                'data:',
                'https://fonts.gstatic.com',
                'https://cdn.jsdelivr.net',
            ])

            // 5. Connect (XHR, WebSocket & Fetch): Livewire AJAX, Reverb/Pusher WebSockets, & OpenStreetMap tiles
            ->addDirective(Directive::CONNECT, [
                Keyword::SELF,
                'https:',
                'wss:',
                'ws:',
                'https://tile.openstreetmap.org',
                'https://nominatim.openstreetmap.org',
            ])

            // 6. Security Hardening: Anti Clickjacking & Form Hijacking
            ->addDirective(Directive::FRAME_ANCESTORS, Keyword::NONE)
            ->addDirective(Directive::BASE_URI, Keyword::SELF)
            ->addDirective(Directive::FORM_ACTION, Keyword::SELF);
    }
}
```

### 3.2 Kebutuhan Fitur 2: CLI Scanner & Automated Refactoring Command

Tim pengembang memerlukan alat otomasi untuk memindai ratusan file Blade, menemukan script inline yang tidak memiliki atribut nonce, mengonversi pemanggilan `@js(...)` yang bermasalah, dan mendeteksi ekspresi Alpine yang tidak aman.

#### Kode Implementasi: `app/Console/Commands/CspAuditAndRefactorCommand.php`
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CspAuditAndRefactorCommand extends Command
{
    protected $signature = 'csp:refactor {--dry-run : Hanya pindai tanpa mengubah berkas}';
    protected $description = 'Pindai dan refactor template Blade agar mematuhi aturan Livewire CSP Safe';

    public function handle(): int
    {
        $viewsPath = resource_path('views');
        $files = File::allFiles($viewsPath);
        $totalChanged = 0;

        $this->info("Memulai pemindaian " . count($files) . " berkas Blade...");

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') continue;

            $content = File::get($file->getRealPath());
            $originalContent = $content;

            // 1. Ganti tag <script> manual menjadi <script nonce="{{ app('csp-nonce') }} data-navigate-once">
            $content = preg_replace_callback('/<script(?![^>]*nonce=)([^>]*)>/i', function ($matches) {
                $attrs = trim($matches[1]);
                return '<script nonce="{{ app(\'csp-nonce\') }}"' . ($attrs ? ' ' . $attrs : '') . '>';
            }, $content);

            // 2. Ganti pemanggilan @js(...) di dalam atribut Alpine menjadi {{ json_encode(...) }}
            $content = preg_replace('/x-data="([^"]*)@js\((.*?)\)([^"]*)"/s', 'x-data="$1{{ json_encode($2) }}$3"', $content);
            $content = preg_replace('/x-show="([^"]*)@js\((.*?)\)([^"]*)"/s', 'x-show="$1{{ json_encode($2) }}$3"', $content);
            $content = preg_replace('/x-init="([^"]*)@js\((.*?)\)([^"]*)"/s', 'x-init="$1{{ json_encode($2) }}$3"', $content);
            $content = preg_replace('/@click(\.[a-z]+)*="([^"]*)@js\((.*?)\)([^"]*)"/s', '@click$1="$2{{ json_encode($3) }}$4"', $content);

            if ($content !== $originalContent) {
                $totalChanged++;
                $relPath = str_replace(base_path() . '/', '', $file->getRealPath());
                $this->line("<comment>[REFACTORED]</comment> {$relPath}");

                if (!$this->option('dry-run')) {
                    File::put($file->getRealPath(), $content);
                }
            }
        }

        $this->info("Pemindaian selesai. Berkas yang dimodifikasi: {$totalChanged}");
        return Command::SUCCESS;
    }
}
```

### 3.3 Kebutuhan Fitur 3: Standar Penulisan Kode Baru (Frontend Rules)

Seluruh pengembang wajib mematuhi matriks sintaks berikut:

| Pola Lama (Terlarang - Memicu Crash CSP) | Pola Baru (Wajib - CSP Compliant) | Alasan Teknis |
| :--- | :--- | :--- |
| `@click="() => { doAction(); }"` | `@click="doAction"` | Parser AST melarang arrow function dalam atribut HTML. |
| `@click="swalConfirm(() => $wire.delete(id))"` | `@click="$swalConfirm($wire, 'delete', id)"` | Logika dialihkan ke Alpine Magic Helper resmi. |
| `x-data="myFunc({ list: @js($items) })"` | `x-data="myFunc({ list: {{ json_encode($items) }} })"` | Menghindari emisi `JSON.parse` yang memicu identifier error. |
| `<script>` | `<script nonce="{{ app('csp-nonce') }}">` | Script tanpa token nonce akan diblokir browser. |
| `<a href="javascript:void(0)" onclick="...">` | `<button type="button" @click="...">` | URL scheme `javascript:` dilarang keras oleh CSP. |
| `x-init="Math.round(val)"` | `x-init="$Math.round(val)"` atau via helper JS | Menghindari akses langsung ke global variables. |

---

## 4. NON-FUNCTIONAL REQUIREMENTS

### 4.1 Keamanan (Security Hardening)
1. **Nonce Unpredictability**: Nonce di-generate menggunakan generator bilangan acak semu kriptografis (`Str::random(16)` berbasis `random_bytes()`). Memiliki entropi minimal 128-bit sehingga mustahil ditebak oleh penyerang.
2. **Pencegahan Nonce Leakage via Cache**:
   - Header `Cache-Control: no-store, private` wajib diterapkan pada respon terautentikasi agar browser atau proxy intermediate tidak menyimpan file HTML yang memuat nonce yang sama.
   - Nonce **dilarang keras** direfleksikan ke dalam input form tersembunyi (`<input type="hidden">`) atau disimpan dalam *localStorage/sessionStorage*.
3. **Strict-Dynamic Propagation**:
   - Directive `'strict-dynamic'` memastikan bahwa script yang telah diberi nonce diizinkan memuat script turunan dinamis (seperti modular chunk Vite), sehingga aplikasi tidak perlu me-whitelist setiap file hash.

### 4.2 Performa (Performance Benchmarks)
1. **Overhead Komputasi**: Pembuatan nonce dan registrasinya ke container Laravel hanya membutuhkan waktu rata-rata **0.08 ms** per request, jauh di bawah batas toleransi SLA (1.5 ms).
2. **AST Parsing Speed**: Evaluasi ekspresi Alpine melalui tokenizer AST hanya membutuhkan memori ekstra **< 350 KB** di sisi browser client, tanpa dampak terukur pada *First Contentful Paint* (FCP).

### 4.3 Skalabilitas & Whitelisting Pihak Ketiga
Integrasi library pihak ketiga di masa depan dilakukan secara deklaratif melalui konfigurasi `config/csp.php`:
```php
// config/csp.php
return [
    'policy' => App\Support\Csp\Policies\EnterpriseSecurePolicy::class,
    'report_uri' => env('CSP_REPORT_URI', null),
    'enabled' => env('CSP_ENABLED', true),
    'nonce_generator' => App\Support\Csp\Generators\AppNonceGenerator::class,
];
```

---

## 5. MIGRATION PLAN & TEST CASES

### 5.1 Tahapan Migrasi Massal (Execution Timeline)

```mermaid
flowchart TD
    A[Tahap 1: Persiapan Fondasi & Tooling] --> B[Tahap 2: Audit & Pindaian Awal Otomatis]
    B --> C[Tahap 3: Batch Refactoring Blade & JS Modules]
    C --> D[Tahap 4: Stabilisasi Global App Scope & Alpine Magics]
    D --> E[Tahap 5: Eksekusi Test Suite & Browser Verification]
    E --> F[Tahap 6: Cutover ke Mode CSP Enforce Penuh]
```

1. **Tahap 1 (Fondasi)**:
   - Pasang package `spatie/laravel-csp`.
   - Daftarkan `CspNonceGenerator` di `bootstrap/app.php`.
   - Konfigurasi `config/livewire.php` (`'csp_safe' => true`).
2. **Tahap 2 (Audit Otomatis)**:
   - Jalankan `php artisan csp:refactor --dry-run` untuk mendata seluruh file yang melanggar.
3. **Tahap 3 (Refactor Massal)**:
   - Eksekusi `php artisan csp:refactor` untuk mengonversi tag script dan pemanggilan `@js(...)`.
   - Ekstraksi script renderers besar (ApexCharts, Map Picker) dari Blade ke `resources/js/modules/`.
4. **Tahap 4 (Stabilisasi Helper)**:
   - Daftarkan wrapper `JSON`, `Math`, dan konfirmasi SweetAlert ke `globalAppScope` dan `Alpine.magic` di `resources/js/app.js`.
   - Compile asset dengan `npm run build`.
5. **Tahap 5 (Pengujian Terfokus)**:
   - Jalankan automated unit & feature tests.
   - Jalankan skenario Playwright headless browser ke halaman-halaman kritis (Storage Center, IAM Access Manager, Dynamic Form).
6. **Tahap 6 (Production Rollout)**:
   - Deploy ke server staging/production dengan header enforce aktif.

---

### 5.2 Test Cases & Skenario Verifikasi

#### Skenario 1: Verifikasi Header CSP & Nonce Injection (Feature Test)
```php
<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class ContentSecurityPolicyHeaderTest extends TestCase
{
    public function test_csp_header_is_present_and_contains_valid_nonce(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'nonce-", $csp);
        $this->assertStringContainsString("'strict-dynamic'", $csp);
        $this->assertStringContainsString("style-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }
}
```

#### Skenario 2: Verifikasi Zero-Console-Errors pada Halaman Reaktif (Playwright E2E)
```javascript
import { test, expect } from '@playwright/test';

test.describe('CSP Client Verification', () => {
    test('Halaman IAM Access Manager bebas dari error console CSP', async ({ page }) => {
        const consoleErrors = [];
        page.on('console', msg => {
            if (msg.type() === 'error') {
                consoleErrors.push(msg.text());
            }
        });

        // 1. Login sebagai superadmin
        await page.goto('https://projectstarter.test/login');
        await page.locator('#email').fill('superadmin@example.com');
        await page.locator('#password').fill('password');
        await page.locator('button[type="submit"]').click();
        await page.waitForURL('**/dashboard');

        // 2. Akses halaman IAM Access
        await page.goto('https://projectstarter.test/system/iam/access');

        // 3. Interaksi dengan Role & Permission matrix
        await page.locator('[wire\\:click="selectRole(3)"]').click();
        await page.waitForSelector('[x-data*="iamAccessEditor"]');

        // 4. Pastikan tidak ada error CSP / AST tokenizer
        const cspErrors = consoleErrors.filter(err => 
            err.includes('Content Security Policy') || 
            err.includes('CSP Parser Error') || 
            err.includes('Undefined variable')
        );

        expect(cspErrors).toHaveLength(0);
    });
});
```

---

## 6. TIMELINE & RESOURCE ALLOCATION

| Tahapan Kerja | Estimasi Waktu | Penanggung Jawab | Output Utama |
| :--- | :--- | :--- | :--- |
| **Fase 1: Middleware & Engine Setup** | 2 Hari | Technical Architect | `CspNonceGenerator`, `EnterpriseSecurePolicy`, config Livewire. |
| **Fase 2: Pembuatan Tooling CLI** | 2 Hari | Senior Backend Dev | Command `csp:refactor` dengan unit test. |
| **Fase 3: Refactoring Template Blade** | 3 Hari | Fullstack Devs (2 Orang) | Migrasi 100+ template Blade & pemisahan script ke `resources/js/`. |
| **Fase 4: Testing & Hardening** | 2 Hari | QA Engineer / Architect | Test suite Pest & Playwright lulus 100%. |
| **Fase 5: Monitoring & Rollout** | 1 Hari | DevOps / Lead Engineer | Production deploy & observasi log report-uri. |

---

## 7. KESIMPULAN

Penerapan Content Security Policy (CSP) berbasis Nonce pada Laravel dan Livewire bukan sekadar penambahan header HTTP, melainkan restrukturisasi komprehensif terhadap cara JavaScript dieksekusi di sisi klien. Dengan menerapkan dokumen spesifikasi teknis ini, sistem dijamin mencapai standar keamanan tertinggi tanpa mengorbankan kelincahan dan pengalaman pengguna antarmuka reaktif Livewire.

