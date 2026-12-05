# Unified Import Wizard Standard (Import Integrasi OPD Architecture)

## Scope & Target
- **Target**: Seluruh fitur, halaman, modal, atau modul Livewire yang menyediakan antarmuka **Import Wizard / Multi-Step Upload & Validation** di aplikasi SIDAK (termasuk integrasi data OPD Excel/CSV, GeoJSON spasial, wilayah, master data, atau format impor masa depan).
- **Goal**: Menjamin seluruh Import Wizard memiliki estetika, ergonomi UX, reaktivitas loading, dukungan Dual-Theme, dan ketahanan pemrosesan latar belakang yang **konsisten 100%** dengan standar **Import Integrasi OPD** menggunakan komponen Blade reusable dan fleksibel untuk jumlah tahapan (*steps*) berapa pun.

---

## 1. Komponen Reusable Wajib (`resources/views/components/custom/import/`)

**DILARANG** menulis ulang markup shell card, hero header, stepper horizontal, drag-and-drop zone, atau loading overlay secara mentah di dalam file Blade modul. Gunakan komponen standar berikut:

1. **Shell Wizard Utama — `<x-custom.import.wizard-shell>`**
   - Props wajib/didukung:
     - `title`: Judul wizard (mis. `"Integrasi Data OPD via Excel / CSV"`, `"Wizard Import GeoJSON Blok Bangunan"`).
     - `subtitle`: Deskripsi ringkas alur impor.
     - `badge` & `badge-color`: Chip penanda kapabilitas (`indigo`, `emerald`, `cyan`, `amber`, `rose`, `soft`).
     - `icon`: Nama ikon NioIcon di hero badge (`ni-file-xls`, `ni-polygon`, `ni-upload-cloud`, dll.).
     - `accent`: Warna aksen garis atas & gradien (`indigo`, `primary`, `emerald`, `cyan`).
     - `:steps="$wizardSteps"`: Array dinamis definisi tahapan (mendukung N tahapan secara fleksibel: 3, 4, 5, 7, dst.).
     - `:current-step="$currentStep"`: Kunci tahapan aktif saat ini (string seperti `'UPLOAD'` atau integer seperti `1`).
     - `loading-target`: Daftar method Livewire untuk overlay pemrosesan ambang server (mis. `"processUpload,goToStep4Regions,executeImportNow"`).
     - `loading-title` & `loading-description`: Narasi proses pada overlay pemrosesan.
   - Named Slots:
     - `headerActions`: Tombol reset/ulangi, kamus, atau tutup wizard di kanan header.
     - `beforeStepper`: Opsional alert/konteks sebelum bar stepper (mis. banner resume sesi tertunda atau pemilih OPD).
     - `footer`: Opsional footer statis di bawah wizard.

2. **Dynamic N-Step Horizontal Stepper — `<x-custom.import.stepper>`**
   - Menerima array dinamis dengan struktur tiap item:
     ```php
     [
         ['key' => 'UPLOAD', 'label' => 'Unggah Berkas', 'short' => 'Unggah'],
         ['key' => 'MAPPING', 'label' => 'Pemetaan Kolom', 'short' => 'Mapping'],
         ['key' => 'PREVIEW', 'label' => 'Validasi & Pratinjau', 'short' => 'Pratinjau'],
         ['key' => 'SUCCESS', 'label' => 'Selesai', 'short' => 'Selesai', 'is_final' => true],
     ]
     ```
   - Stepper otomatis menghitung status `completed` (centang hijau + garis gradien), `active` (lencana glow), dan `upcoming`, dengan lingkaran nomor presisi (`28px x 28px`, `line-height: 1`, flex-centered) serta horizontal scroll pada layar sempit tanpa line wrapping.
   - Step angka **WAJIB** menggunakan `.iw-step-badge` (bukan `.badge rounded-circle`).

3. **Interactive Drag & Drop Zone — `<x-custom.import.dropzone>`**
   - Mendukung drag-and-drop berkas (`importWizardDropzone()` Alpine factory di `resources/js/components/import-wizard-dropzone.js`), single/multi-file (`:multiple`), ekstensi dinamis (`accept=".geojson,.json"` atau `".xlsx,.csv"`), chip format (`:badges`), indikator berkas terpilih beserta ukuran, pesan validasi `@error`, dan **animated scanner progress box** (`.iw-scanner-box` + `.iw-shimmer-bar`) saat transfer ke server (`livewire-upload-*`).
   - Menyediakan named slot `actions` untuk tombol eksekusi utama dan `scanner` untuk pemindaian lanjutan sisi server jika ada.

4. **Navigation Footer — `<x-custom.import.step-footer>`**
   - Named slots `left` (tombol Kembali / Batal) dan `right` (tombol Lanjut / Konfirmasi Impor) dengan pemisahan rapi di desktop maupun mobile.

---

## 2. Arsitektur Style, JS & Dual-Theme Wajib

- **Shared Compiled Styles**: Seluruh gaya visual wizard dikompilasi melalui `resources/css/components/import-wizard.css` (di-import di `resources/css/app.css`). Dilarang menyisipkan blok `<style>` raksasa di file Blade.
- **5 Quad-Ancestor Dark Mode Selectors**: Setiap elemen permukaan, dropzone, stepper, KPI tile (`.iw-kpi-tile`), strategy card (`.iw-strategy-card`), chip badge (`.badge.iw-chip-*` dengan `--bs-badge-color` dan `!important`), serta overlay (`.iw-overlay`) **WAJIB** tampil kontras dan bebas kebocoran background putih di Light Mode dan Dark Mode (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
- **Livewire Loading States Safety**:
  - Setiap tombol aksi Livewire (`wire:click`, `type="submit"`) **WAJIB** memiliki `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, dan `wire:target="..."` spesifik.
  - Setiap elemen `wire:loading` **WAJIB** menyertakan `style="display: none;"`.
  - **DILARANG KERAS** menaruh `.d-flex`, `.d-inline-flex`, `.d-block` langsung pada elemen `wire:loading` / `wire:loading.remove` (gunakan elemen pembungkus di dalamnya jika butuh Flexbox, seperti `.iw-overlay` -> `.iw-overlay-inner`).
- **Select2 with Search**: Seluruh `<select>` pemetaan kolom, filter pratinjau, maupun rekonsiliasi **WAJIB** memakai Select2 dengan pencarian aktif (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`) di dalam wrapper `wire:ignore`.

---

## 3. Mekanisme Eksekusi Data Skala Besar (Scheduler Task V.1.0)

Untuk mencegah HTTP timeout (`504 Gateway Timeout`) dan pembengkakan RAM:
1. **Threshold Eksekusi Asinkron**: Impor bervolume besar (`> 500` baris/feature atau berkas > threshold) **WAJIB** dieksekusi secara asinkron di queue `bulk` melalui `TrackedJob` (`App\Jobs\Tracked\*` atau `App\Jobs\Spatial\* extends TrackedJob`) dan diluncurkan via trait `WithJobProgress` (`$this->startJob(...)`).
2. **Audit Scheduler Monitor & Notifikasi**: Job impor **WAJIB** memanggil `$this->progressInit()`, `$this->progressDone()` / `$this->progressFail()`, serta mencatat log `pending` dan `success`/`failed` ke `ScheduledTaskLog` agar terpantau di Scheduler Monitor dan persistent dock (`<x-custom.job-progress-overlay />`).
3. **Pemrosesan Hemat Memori**: Pembacaan berkas dan penulisan DB **WAJIB** menggunakan streaming parser + batched chunked insert/upsert (`500–1000` item per chunk), bukan memuat keseluruhan berkas sekaligus ke memori.

---

## 4. Contoh Implementasi Generik (Multi-Step Fleksibel)

```blade
<x-custom.import.wizard-shell
    title="Import Data Contoh"
    subtitle="Impor data terstruktur dengan validasi skema otomatis."
    badge="Schema-Aware"
    icon="ni-upload-cloud"
    accent="indigo"
    :steps="$wizardSteps"
    :current-step="$step"
    loading-target="analyzeFile,executeImport"
>
    <x-slot:headerActions>
        <button type="button" wire:click="closeImportWizard" wire:loading.attr="disabled" wire:target="closeImportWizard"
            class="btn btn-sm btn-dim btn-outline-danger rounded-pill px-3">
            <span wire:loading.remove wire:target="closeImportWizard"><em class="icon ni ni-cross me-1"></em>Tutup</span>
            <span wire:loading wire:target="closeImportWizard" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menutup...</span>
        </button>
    </x-slot:headerActions>

    @if ($step === 1)
        <x-custom.import.dropzone
            wire-model="importFile"
            accept=".xlsx,.csv"
            title="Unggah Berkas Data"
            :badges="[['label' => '.xlsx / .csv', 'icon' => 'ni-file-xls', 'color' => 'emerald']]"
            max-size-label="Maksimal 50 MB"
        >
            <x-slot:actions>
                <button type="button" wire:click="analyzeFile" wire:loading.attr="disabled" wire:target="analyzeFile,importFile"
                    class="btn btn-primary rounded-pill px-4 fw-bold">
                    <span wire:loading.remove wire:target="analyzeFile,importFile"><em class="icon ni ni-spark me-1"></em>Analisis Berkas</span>
                    <span wire:loading wire:target="analyzeFile,importFile" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menganalisis...</span>
                </button>
            </x-slot:actions>
        </x-custom.import.dropzone>
    @endif
</x-custom.import.wizard-shell>
```
