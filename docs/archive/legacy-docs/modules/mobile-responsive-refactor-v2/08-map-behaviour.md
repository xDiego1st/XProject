# Modul 08 — Standar Integrasi & Perilaku Peta Digital (Leaflet & MapLibre)
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Arsitektur Dual Engine Peta Digital

Aplikasi **SELARAS Pekanbaru** memanfaatkan dua pustaka GIS pemetaan modern:
1. **Leaflet.js 1.9.4**: Digunakan untuk rendering peta ringan, marker sederhana, dan preview lokasi pelanggan.
2. **MapLibre GL JS 4.7.1 (MapPickerV2)**: Digunakan untuk visualisasi peta vektor interaktif, satelit Google Satellite Hybrid (`lyrs=y`), pin melayang (*floating center pin*), dan live tracking armada berbasis WebGL.

Kedua pustaka ini WAJIB diatur perilakunya secara terstandarisasi untuk mencegah masalah performa, tabrakan memori, dan pembajakan gestur (*gesture hijacking*) di perangkat mobile.

---

## 2. Spesifikasi Teknis 4 Mode Operasional Peta

```
┌────────────────────────────────────────────────────────────────────────┐
│                        STANDAR 4 MODE PETA                             │
├───────────────────┬───────────────────┬──────────────────┬─────────────┤
│ 1. PICKER MODE    │ 2. PREVIEW MODE   │ 3. TRACKING MODE │ 4. HISTORY  │
│ - Geotagging      │ - Statis Readonly │ - Realtime Live  │ - Jejak Rute│
│ - Floating Center │ - 100% Non-Aktif  │ - Status-Gated   │ - Polyline  │
│   Pin             │ - Buka Google Maps│ - Telemetri Truk │ - Playback  │
│ - Reverse Geocode │   Eksternal       │ - Pulse WebSocket│   Scrubber  │
└───────────────────┴───────────────────┴──────────────────┴─────────────┘
```

---

## 3. Mode 1: Picker Mode (Form Pemilihan Lokasi & Geotagging)

Digunakan pada: Form Pemesanan Publik (`booking`), Pendaftaran Pelanggan Baru, Penentuan Titik Septic Tank.

### Fitur Utama & Perilaku:
1. **Pusat Pin Melayang (*Center Pin Float & Bounce Animation*)**:
   - Marker penunjuk lokasi tidak di-drag manual di atas peta, melainkan melayang tetap tepat di titik tengah container peta (`position: absolute; top: 50%; left: 50%; transform: translate(-50%, -100%); pointer-events: none;`).
   - Saat pengguna menggeser peta, pin naik 12px dengan animasi mengangkat, dan jatuh memantul (*bounce*) saat peta berhenti (`moveend`).
2. **Reverse Geocoding Dinamis**:
   - Mendengarkan event `moveend` dengan debounce 500ms untuk menerjemahkan koordinat lat/lng menjadi alamat jalan, RT/RW, kelurahan, dan kecamatan di Kota Pekanbaru.
3. **Penyelarasan Livewire**:
   - Koordinat dikirim ke backend Livewire via `$wire.set('coordinate', lat + ',' + lng)` secara otomatis.
4. **GPS High-Accuracy Button**:
   - Tombol bidik lokasi di pojok kanan bawah peta memanggil `navigator.geolocation.getCurrentPosition` dengan opsi `enableHighAccuracy: true`.

---

## 4. Mode 2: Preview Mode (Strict Readonly — Zero Scroll Trapping)

Digunakan pada: Halaman Detail Pengajuan (`SubmissionDetail`), Ringkasan SPK, Pratinjau Bukti Lapangan.

> [!CAUTION]
> ### 🚨 LARANGAN MUTLAK PADA PREVIEW MODE:
> Peta pratinjau DILARANG KERAS merespons geseran satu jari, pinch, atau klik zoom. Pengguna ponsel yang men-scroll halaman ke bawah harus dapat meluncur mulus melewati peta tanpa terhenti sedikit pun!

### Implementasi Baku Leaflet:
```javascript
function initLeafletPreview(containerId, lat, lng) {
    const map = L.map(containerId, {
        center: [lat, lng],
        zoom: 15,
        dragging: false,
        touchZoom: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        boxZoom: false,
        tap: false,
        keyboard: false,
        zoomControl: false,
        attributionControl: false
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
    
    // Pasang marker statis
    L.marker([lat, lng]).addTo(map);
    
    return map;
}
```

### Tombol Navigasi Eksternal (Pengganti Interaksi Peta):
Sematkan tombol navigasi native di dasar peta:
```html
<div class="position-absolute bottom-0 start-0 end-0 p-2 text-center" style="z-index: 10; background: linear-gradient(to top, rgba(0,0,0,0.4), transparent);">
    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $lat }},{{ $lng }}" 
       target="_blank" 
       class="btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold shadow-sm d-inline-flex align-items-center gap-2">
        <em class="icon ni ni-navigate text-primary"></em>
        <span>Buka Rute di Google Maps</span>
    </a>
</div>
```

---

## 5. Mode 3: Tracking Mode (Realtime Telemetri Truk Tangki)

Digunakan pada: Halaman Detail Pengajuan, Dashboard Admin Tracking UPT, Dashboard Operator.

### Aturan Status-Gated (Efisiensi WebGL & Baterai HP):
Inisialisasi peta MapLibre WebGL HANYA dijalankan apabila status pengajuan memenuhi kriteria:
```blade
@if(in_array($submission->status_key, ['DALAM_PERJALANAN', 'TIBA_LOKASI', 'SEDANG_PENYEDOTAN', 'SELESAI']))
    <!-- Render Container Live Tracking -->
    <div wire:ignore id="admin-tracking-map" style="height: 380px; width: 100%; border-radius: 14px;"></div>
@else
    <!-- Tampilan Ringkas Saat Belum Berangkat -->
    <div class="p-3 bg-light rounded-3 text-center border">
        <em class="icon ni ni-truck fs-3 text-muted mb-1"></em>
        <h6 class="text-dark mb-0 fs-13px">Live Tracking Belum Aktif</h6>
        <small class="text-muted">Pelacakan posisi GPS armada akan aktif otomatis saat armada memulai perjalanan ke lokasi.</small>
    </div>
@endif
```

### Komponen Visual Telemetri:
1. **Truk Marker dengan Pulse Wave**:
   - Marker ikon truk tangki dilengkapi gelombang denyut hijau (`.truck-pulse-ring`) yang berputar saat data GPS terbaru diterima via Laravel Reverb / Pusher.
2. **Baris Status Telemetri Mengambang**:
   - Menampilkan kecepatan faktual (contoh: `32 km/jam`), jarak tersisa (`2.4 km`), dan estimasi tiba (`8 menit`).

---

## 6. Mode 4: History Mode (Audit Jejak Perjalanan Armada)

Digunakan pada: Laporan Kinerja Armada, Audit Rute, Pengawasan Pembuangan IPLT.

1. **Jalur Polyline Berwarna**:
   - Garis rute historis digambar dengan warna kontras (Indigo atau Hijau Tua) dengan ketebalan 4px dan outline putih 1px.
2. **Timeline Playback**:
   - Slider waktu di bagian bawah memungkinkan admin menggeser waktu dari jam berangkat hingga jam selesai untuk melihat posisi armada pada menit tertentu.

---

## 7. Penanganan Lifecycle & Pencegahan Memory Leak

Livewire seringkali me-render ulang elemen DOM (*morphing*). Jika peta tidak dibersihkan dengan benar, browser mobile akan mengalami **WebGL Context Loss** atau crash memori:

1. **Atribut `wire:ignore` Wajib**:
   Seluruh container peta WAJIB memiliki atribut `wire:ignore` dan `id` unik.
2. **Pembersihan Rutin (*Cleanup Routine*)**:
   ```javascript
   document.addEventListener('livewire:navigating', () => {
       if (window.activeMapInstance) {
           window.activeMapInstance.remove();
           window.activeMapInstance = null;
       }
   });
   ```
3. **ResizeObserver**:
   Otomatis memanggil `map.invalidateSize()` saat tab berpindah atau drawer ditutup.
