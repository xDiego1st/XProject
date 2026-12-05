---
name: client-vs-server-boundary
description: "Strict architectural separation of Client-Side (Alpine.js/DOM) vs Server-Side (Livewire/PHP) state to ensure 0ms instant tab switching and eliminate laggy network roundtrips."
---

# Aturan Baku Arsitektur: Client-Side vs Server-Side (Zero-Delay Tabs & UI)

Dokumen ini merupakan aturan baku performa antarmuka (UI) di seluruh modul **SELARAS Pekanbaru** guna menjamin web berjalan responsif, instan (< 16ms), dan bebas dari jeda waktu (delay) yang disebabkan oleh roundtrip HTTP yang tidak perlu ke server Livewire.

---

## 1. Prinsip Utama: Kapan Menggunakan Client vs Server Side

1. **State Tampilan (UI State) = CLIENT-SIDE**:
   - Jika suatu aksi pengguna hanya mengubah tampilan visual tanpa mengubah data di database (seperti berpindah tab, membuka dropdown, membuka modal dialog, menutup accordion), **DILARANG MENGGUNAKAN SERVER ROUNDTRIP**.
   - Gunakan **Alpine.js** atau utilitas DOM Bootstrap.
2. **State Mutasi & Otorisasi Data = SERVER-SIDE**:
   - Jika suatu aksi melibatkan simpan ke database, pengecekan otorisasi pengguna, kalkulasi tagihan retribusi resmi, atau generate tanda tangan digital dokumen, gunakan **Livewire Actions**.

---

## 2. Standar Navigasi Tab Workspace (The 0ms Tab Standard)

### ❌ Pola Salah (Menyebabkan Delay 500ms - 2.000ms):
```blade
<!-- SALAH: Setiap klik mengirim request jaringan ke Livewire -->
<button type="button" wire:click.prevent="setTab('tracking')">
    Pemantauan Lapangan
</button>

<!-- SALAH: Menghancurkan DOM dan peta satelit Google Maps -->
@if ($activeTab === 'tracking')
<div class="tab-pane">
    <div id="map"></div>
</div>
@endif
```

### ✅ Pola Benar (Instan < 16ms / Zero Latency):
```blade
<!-- Container dengan Alpine.js -->
<div class="submission-detail-container"
     x-data="{
         activeTab: '{{ $activeTab ?: 'info' }}',
         switchTab(tab) {
             if (!tab) return;
             this.activeTab = tab;
             this.$nextTick(() => {
                 window.dispatchEvent(new Event('resize'));
                 if (window._submissionDetailMapInstance?.resize) {
                     window._submissionDetailMapInstance.resize();
                 }
             });
             // Sinkronisasi deferred tanpa request jaringan seketika
             if (window.Livewire && typeof $wire !== 'undefined') {
                 $wire.set('activeTab', tab, false);
             }
         }
     }"
     x-init="$watch('$wire.activeTab', value => { if (value && value !== activeTab) { switchTab(value); } })"
     @set-active-tab.window="switchTab($event.detail.tab || $event.detail)">

    <!-- Tombol Navigasi Tab (Client-Side) -->
    <button type="button" @click="switchTab('tracking')"
        class="btn btn-sm rounded-pill tab-nav-btn"
        :class="activeTab === 'tracking' ? 'tab-active' : ''"
        :style="activeTab === 'tracking' ? 'background: linear-gradient(...); color: #fff !important;' : ''">
        <span>Pemantauan Lapangan</span>
    </button>

    <!-- Canvas Tab Panes (Preserved in DOM via x-show) -->
    <div x-show="activeTab === 'info'" x-cloak class="tab-pane-content" wire:key="tab-pane-info">
        <!-- Informasi & Peta tetap hidup di memori DOM -->
    </div>

    <div x-show="activeTab === 'tracking'" x-cloak class="tab-pane-content" wire:key="tab-pane-tracking">
        <!-- Stepper & tracking -->
    </div>
</div>
```

---

## 3. Protokol Komunikasi Server-ke-Klien

Ketika method di backend PHP Livewire secara logis harus mengarahkan tab pengguna (misalnya setelah verifikasi pengajuan berhasil):
1. **Dilarang**: Me-render ulang seluruh tab shell.
2. **Wajib**: Memancarkan event browser:
   ```php
   $this->activeTab = 'assignment';
   $this->dispatch('set-active-tab', tab: 'assignment');
   ```
3. Alpine.js di browser menangkap listener `@set-active-tab.window` dan mengeksekusi perpindahan tab secara instan.

---

## 4. Checklist Pengujian Developer Sebelum Deploy

1. [ ] **Zero Network Traffic on Tab Switch**: Buka Network tab di browser DevTools. Klik bergantian antar tab; pastikan **tidak ada request `/livewire/update`** yang ditembakkan.
2. [ ] **Preservasi Peta Interaktif**: Peta di tab `info` tidak boleh blank atau reload ulang saat pengguna berpindah ke tab lain lalu kembali ke tab `info`.
3. [ ] **Konsistensi State**: Jika tombol aksi server (seperti simpan form) dieksekusi di dalam salah satu tab, server tetap mengenali `$this->activeTab` yang sedang aktif.

---

## 5. Standar Matriks Checklist & Bulk Permission Grid (Zero Latency)

Pada halaman pengelolaan izin (seperti IAM Access Manager, Role Permissions, atau checklist fitur):
1. **Dilarang**: Menggunakan `wire:click` per centang checkbox (`togglePermission`) atau select all per modul.
2. **Wajib**: Mengelola status centang, select all, deselect all, filter pencarian, dan hitungan aktif secara 100% client-side di Alpine.js (`x-data="iamAccessEditor"`).
3. **Sinkronisasi**: Permintaan jaringan ke server hanya dikirim saat pengguna menekan tombol eksplisit **"Simpan Konfigurasi"** (`$wire.savePermissions(selectedArray)`).
4. Rujukan lengkap: [`.agents/rules/20-admin/interactive-matrix-and-dark-mode.md`](file:///.agents/rules/20-admin/interactive-matrix-and-dark-mode.md).

