# Gambaran Umum Arsitektur (Architecture Overview)

**ProjectStarter** dirancang dengan prinsip **Separation of Concerns (SoC)**, **DRY (Don't Repeat Yourself)**, dan **Clean Architecture**. Aplikasi memanfaatkan kapabilitas reaktif **Livewire 4** yang dipadukan dengan keamanan enterprise **Laravel Jetstream** dan otorisasi berjenjang **Spatie Laravel Permission**.

---

## Diagram Arsitektur Tingkat Tinggi

```mermaid
flowchart TD
    Client["Browser / Mobile Client"] --> WebRouting["Web Routes / Livewire Components"]
    Client --> ApiRouting["API Routes / Sanctum Tokens"]

    subgraph Presentation ["Lapisan Presentasi & UI"]
        WebRouting --> LivewireComp["Livewire Components (MFC/SFC)"]
        LivewireComp --> BladeViews["Blade Views + Tailwind CSS"]
        BladeViews --> DualTheme["Dual-Theme Engine (Light / Dark)"]
    end

    subgraph SecurityLayer ["Lapisan Keamanan & Otorisasi"]
        LivewireComp --> FortifyAuth["Fortify & Jetstream 2FA"]
        LivewireComp --> IAMMatrix["Live IAM Matrix & Spatie RBAC"]
        IAMMatrix --> GateBefore["Gate::before (Level 5 Bypass)"]
        IAMMatrix --> Simulator["Access Simulator & Trace Engine"]
    end

    subgraph BusinessLogic ["Lapisan Layanan & Logika Bisnis"]
        LivewireComp --> Services["Application Services"]
        Services --> LetterNum["LetterNumberService (Atomic Lock)"]
        Services --> DynamicFormSvc["DynamicForm & SOP Engine"]
        Services --> WaSvc["WaNotificationService"]
        Services --> BackupSvc["Backup & Storage Service"]
    end

    subgraph Persistence ["Lapisan Persistensi Data"]
        Services --> Eloquent["Eloquent ORM & Relations"]
        Eloquent --> DB[("PostgreSQL / MySQL")]
        Services --> Storage["Private & Public Storage Disks"]
    end
```

---

## Struktur Direktori Utama

```
ProjectStarter/
├── app/
│   ├── Actions/Fortify/          # Kustomisasi alur Fortify (Update Profil, 2FA, dll.)
│   ├── Console/Commands/         # Perintah Artisan kustom (Firewall reset, roles cleaner)
│   ├── Http/
│   │   ├── Controllers/Api/      # REST API Endpoints berbasis Sanctum
│   │   └── Middleware/           # Guarding, EnsureCompleteProfile, SecurityFirewall
│   ├── Livewire/
│   │   ├── Data/                 # Komponen tabel dinamis (DataTable, Bulk Actions)
│   │   ├── Modals/               # Reusable Alpine & Livewire Modals
│   │   ├── Page/                 # Komponen halaman penuh (Dashboard, Settings)
│   │   ├── Public/               # Halaman publik (Home, Layanan, Artikel)
│   │   └── System/               # Modul System Center (IAM, Storage, Security)
│   ├── Models/                   # Eloquent Models & SoftDeletes
│   ├── Rules/                    # Custom Validation Rules (SecureProfilePhoto, LatLng)
│   ├── Services/                 # Domain Services (IAM, LetterNumber, WhatsApp, Storage)
│   └── Traits/                   # Reusable Traits (Auditable, HasBulkAction, WithFormDinamis)
├── config/                       # Konfigurasi aplikasi & modul (sidebar, livewire, jetstream)
├── database/
│   ├── factories/                # Model Factories untuk pengujian otomatis
│   ├── migrations/               # Migrasi terstruktur dalam folder partisi bertingkat
│   └── seeders/                  # Seeder roles, permissions, form templates, dan users
├── docs/                         # Pusat dokumentasi teknis & aset visual
├── public/                       # Web root publik & aset Vite terkoleksi
├── resources/
│   ├── css/                      # Stylesheet kustom & Quad-Ancestor Dark Mode
│   ├── js/                       # Skrip ES-modules, Alpine helpers, & Echo setup
│   └── views/                    # Template Blade terstruktur & Reusable UI Components
├── routes/                       # Rute web, api, console, dan breadcrumbs
└── tests/                        # Test suite otomatis (Feature & Unit Tests)
```

---

## Pola Desain Kunci (Key Design Patterns)

1. **Hybrid RBAC & Granular Permissions**:
   Memadukan hierarki peran numerik (*Level 1 s/d Level 5*) dengan matriks izin berbutir halus (*granular permissions*). `SUPER-ADMIN` (Level 5) memiliki kapabilitas bypass global via `Gate::before`, sementara peran lain dievaluasi secara eksak berdasarkan relasi izin Spatie dan aturan *per-user deny overrides*.

2. **Zero-Flicker Dual-Theme Architecture**:
   Theme switcher mengimplementasikan 5 *Quad-Ancestor Selectors* (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) dengan inisialisasi script pada `<head>` untuk mencegah *flash of unstyled content* (FOUC).

3. **Secure Document & Binary Storage**:
   Tanda Tangan Digital (TTD) dan dokumen internal disimpan pada disk `private` (`storage/app/private/`), yang hanya dapat diakses melalui rute terautentikasi dan terotorisasi secara ketat. Berkas publik foto profil disanitasi ulang melalui mesin re-encoding GD untuk mensterilkan muatan skrip berbahaya.

