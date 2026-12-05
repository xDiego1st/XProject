# Product Requirement Document (PRD): Client-Side vs Server-Side State Architecture Standard
**Sistem Elektronik Layanan Air Limbah Domestik Terpadu (SELARAS Pekanbaru)**

- **Versi:** 1.0.0
- **Status:** Approved / Enforced
- **Lingkup:** Seluruh Modul Back-Office Admin, Operator Lapangan, dan Portal Publik (Livewire 4 + Alpine.js)
- **Target SLA:** Pergantian tab & interaksi UI **< 16ms (Instant / 0ms Network Latency)**

---

## 1. Executive Summary & Root Cause Analysis

### 1.1 Latar Belakang Masalah
Pada aplikasi berbasis Livewire, kecenderungan umum yang salah adalah menyerahkan seluruh state antarmuka (UI state) ke server, termasuk pergantian tab halaman (`wire:click="setTab('...')"`), buka/tutup accordion, dan navigasi lokal.

Pada modul **Detail Pengajuan Layanan Terjadwal** (`/system/lltt/pengajuan/{id}`), pergantian tab sebelumnya memicu:
1. Permintaan jaringan HTTP POST ke endpoint `/livewire/update`.
2. Hidrasi penuh komponen Livewire (~1.500 baris logika PHP) dan eksekusi relasi database Eloquent.
3. Render ulang server terhadap template Blade berukuran ~4.100 baris.
4. Serialisasi dan transfer payload JSON ratusan kilobyte melewati jaringan internet.
5. DOM diffing yang menghancurkan dan membangun kembali elemen DOM.
6. Hancurnya instance peta interaktif MapLibre / Leaflet (`submissionDetailMap`) sehingga harus dimuat ulang dari nol.

**Akibatnya:** Pengguna (Admin UPT PAL / Operator) mengalami jeda waktu (delay) 500ms hingga 2.000ms setiap kali hanya ingin melihat tab lain (misalnya dari informasi permohonan ke riwayat audit atau penugasan armada).

### 1.2 Tujuan Solusi (Objectives)
- **0ms Network Delay pada Interaksi UI**: Pergantian tab, dropdown, drawer, dan accordion wajib berjalan 100% di sisi klien (Client-Side) menggunakan Alpine.js / DOM CSS.
- **Preservasi Komponen Berat**: Peta interaktif (MapLibre), grafik (Chart.js), dan posisi scroll tidak boleh dihancurkan saat berganti tab.
- **Pemisahan Tanggung Jawab yang Tegas**: Server hanya dipanggil ketika ada mutasi data riil (Create, Read, Update, Delete), validasi kompleks, atau kalkulasi bisnis yang membutuhkan otorisasi backend.

---

## 2. Taksonomi & Batasan State (Client-Side vs Server-Side)

Setiap fitur dalam SELARAS wajib diklasifikasikan secara ketat ke dalam salah satu domain berikut:

```
┌────────────────────────────────────────────────────────────────────────┐
│                        KLASIFIKASI ARSITEKTUR                          │
├───────────────────────────────────┬────────────────────────────────────┤
│     CLIENT-SIDE (ALPINE.JS / DOM) │    SERVER-SIDE (LIVEWIRE / PHP)    │
│     * Respon Instan (< 16ms)      │    * Eksekusi Terisolasi & Aman    │
├───────────────────────────────────┼────────────────────────────────────┤
│ 1. Navigasi Tab Workspace         │ 1. Transaksi Database (DB::commit) │
│ 2. Visibilitas Modal & Dialog     │ 2. Validasi Hak Akses & Role/Policy│
│ 3. Accordion & Collapse Box       │ 3. State Machine Status Tiket      │
│ 4. Filter Visual & Urutan Lokal   │ 4. Kalkulasi Tarif Retribusi Daerah│
│ 5. Tooltip, Popover & Copy Teks   │ 5. Penerbitan & Sah SPK / Dokumen  │
│ 6. Pan, Zoom & Resize Peta        │ 6. Generate & TTD Digital PDF      │
│ 7. Masking Input & Format Rupiah  │ 7. Webhook & Notifikasi WhatsApp   │
│ 8. Indikator Loading & Animasi    │ 8. Real-time Broadcasting (Echo)   │
└───────────────────────────────────┴────────────────────────────────────┘
```

---

## 3. Spesifikasi Arsitektur Tab Workspace (The 0ms Tab Standard)

### 3.1 Struktur Alpine.js State
Seluruh tab workspace wajib dibungkus oleh container ber-state Alpine.js:

```blade
<div class="submission-detail-container"
     x-data="{
         activeTab: '{{ $activeTab ?: 'info' }}',
         switchTab(tab) {
             if (!tab) return;
             this.activeTab = tab;
             this.$nextTick(() => {
                 // Trigger resize event untuk peta dan grafik yang baru terlihat
                 window.dispatchEvent(new Event('resize'));
                 if (window._submissionDetailMapInstance?.resize) {
                     window._submissionDetailMapInstance.resize();
                 }
             });
             // Sinkronisasi deferred ke Livewire tanpa roundtrip jaringan instan
             if (window.Livewire && typeof $wire !== 'undefined') {
                 $wire.set('activeTab', tab, false);
             }
         }
     }"
     x-init="$watch('$wire.activeTab', value => { if (value && value !== activeTab) { switchTab(value); } })"
     @set-active-tab.window="switchTab($event.detail.tab || $event.detail)">
```

### 3.2 Tombol Navigasi Tab (Client-Side Triggers)
- ❌ **Dilarang**: `wire:click="setTab('assignment')"` atau `wire:click.prevent="setTab('...')"`
- ✅ **Wajib**: `@click="switchTab('assignment')"`
- Styling aktif dikendalikan via Alpine `:class` dan `:style`:
  ```blade
  <button type="button" @click="switchTab('assignment')"
      class="btn btn-sm rounded-pill tab-nav-btn"
      :class="activeTab === 'assignment' ? 'tab-active' : ''"
      :style="activeTab === 'assignment' ? 'background: linear-gradient(...); color: #fff !important;' : ''">
      <em class="icon ni ni-truck" :class="activeTab === 'assignment' ? 'text-white' : 'text-info'"></em>
      <span>Penugasan Armada</span>
  </button>
  ```

### 3.3 Canvas Konten Tab (DOM Preservation via `x-show`)
- ❌ **Dilarang**: Menggunakan `@if ($activeTab === 'assignment')` yang menghancurkan DOM saat berganti tab.
- ✅ **Wajib**: Menggunakan `x-show="activeTab === 'assignment'"` dan `x-cloak`:
  ```blade
  <!-- Tab 1: Info -->
  <div x-show="activeTab === 'info'" x-cloak class="tab-pane-content" wire:key="tab-pane-info">
      ...
  </div>

  <!-- Tab 2: Assignment -->
  <div x-show="activeTab === 'assignment'" x-cloak class="tab-pane-content" wire:key="tab-pane-assignment">
      ...
  </div>
  ```

### 3.4 Mekanisme Komunikasi Server ke Klien (Event Dispatch)
Jika ada aksi server yang secara logis harus memindahkan tab (misalnya: admin menekan tombol "Verifikasi Permohonan" dan alur kerja otomatis membawa admin ke tab "Penugasan Armada"), server Livewire **TIDAK me-render ulang tab shell**, melainkan mengirimkan event:
```php
// Di dalam method Livewire PHP:
$this->activeTab = 'assignment';
$this->dispatch('set-active-tab', tab: 'assignment');
```
Alpine di browser menangkap `@set-active-tab.window` dan langsung berpindah tab tanpa jeda.

---

## 4. Benchmark & SLA Performa

| Indikator Performa | Metode Lama (Server-Rendered `@if`) | Standar Baru (Alpine Client-Side) | Peningkatan |
| :--- | :--- | :--- | :--- |
| **Waktu Respon Pergantian Tab** | 650ms – 2.100ms (bergantung sinyal) | **< 16ms (Instant / 1 frame)** | **100x lebih cepat** |
| **Jumlah Request HTTP per Switch** | 1 AJAX POST (`/livewire/update`) | **0 Request (0ms Latency)** | **Eliminasi 100% beban server** |
| **Ukuran Transfer Data per Switch**| 40 KB – 180 KB JSON payload | **0 Byte** | **Hemat kuota & bandwidth** |
| **Peta & Visualisasi Canvas** | Dihancurkan & Dimuat Ulang | **Tetap Preserved di Memori DOM** | **Zero Map Re-fetching** |

---

## 5. Anti-Patterns & Quality Gate Rules

### ❌ Anti-Patterns yang Dilarang Keras:
1. **Dilarang `wire:click` untuk Navigasi Tab**: Seluruh tab navigasi wajib menggunakan `@click` atau Bootstrap pills client-side.
2. **Dilarang `@if` untuk Tab Panes yang Sering Berpindah**: Tab yang sering ditinjau pengguna wajib berada di DOM dengan `x-show`. (Pengecualian: Guard berbasis izin seperti `!$submission->isSambunganBaruPerpipaan()` tetap diperbolehkan).
3. **Dilarang Mengirim `wire:model.live` pada Input Pencarian Lokal**: Gunakan client filtering atau pasang `.debounce.400ms`.
4. **Dilarang Mereset Peta pada Setiap Interaksi Livewire**: Bungkus elemen kontainer peta dengan `wire:ignore`.

### ✅ Checklist Verifikasi Developer:
- [ ] Klik setiap tab (Info, Penugasan, Pemantauan, Tagihan, Manifest, Riwayat) berpindah seketika tanpa ada spinner atau jeda.
- [ ] Buka Network Tab di DevTools browser: pastikan **tidak ada request `/livewire/update`** yang terkirim saat berpindah tab.
- [ ] Buka tab lain lalu kembali ke tab Peta: pastikan peta satelit Google Maps tetap utuh tanpa blank putih.

