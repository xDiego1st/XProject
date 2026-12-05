# Map Picker, Preview & Telemetry Tracking Behaviour Rule v2

## Scope & Target
- **Scope**: Digital mapping integration across SELARAS (Public submission forms, customer registration, IPLT facility master, live armada tracking, submission details).
- **Engines**: **Leaflet.js 1.9.4** and **MapLibre GL JS 4.7.1**.

---

## 1. Empat Mode Operasional Peta Terpadu

```
┌────────────────────────────────────────────────────────────────────────┐
│                        MAP ENGINE ARCHITECTURE                         │
├───────────────────┬───────────────────┬──────────────────┬─────────────┤
│ 1. PICKER MODE    │ 2. PREVIEW MODE   │ 3. TRACKING MODE │ 4. HISTORY  │
│ - Form Input      │ - Readonly Detail │ - Realtime Live  │ - Playback  │
│ - Floating Pin    │ - Zero Gestures   │ - Status-Gated   │ - Polyline  │
│ - Geocoding/GPS   │ - External Route  │ - Pulse Telemetry│ - Timeline  │
└───────────────────┴───────────────────┴──────────────────┴─────────────┘
```

---

## 2. Mode 1: Picker Mode (Form Pemilihan Lokasi & Geotagging)

Digunakan pada: Formulir Pengajuan Layanan Publik, Form Registrasi Pelanggan, Form Master Fasilitas IPLT.

### A. Fitur Utama
1. **Pusat Pin Melayang (*Floating Center Pin*)**:
   - Titik pin berada di tengah-tengah container peta dengan animasi mantul (*bounce animation*) saat peta digeser.
   - Mengambil koordinat pusat peta saat event `moveend` selesai.
2. **Reverse Geocoding Otomatis**:
   - Saat pin berhenti bergerak, sistem melakukan reverse geocoding via Nominatim / Google API dengan *debounce 600ms*.
   - Mengisi otomatis field alamat dan Livewire model target.
3. **Pencarian Alamat Cepat (Geocoder Control)**:
   - Input pencarian autocomplete di bagian atas peta.
4. **Tombol Deteksi Lokasi Terkini (GPS High-Accuracy)**:
   - Meminta izin geolokasi peramban dan menggeser peta ke posisi koordinat perangkat dengan animasi halus (`flyTo`).

### B. Proteksi Sentuhan Mobile pada Form
Agar pengguna tidak terjebak saat men-scroll formulir di HP:
- Pada mobile, peta picker menerapkan kontrol `cooperativeGesture` atau tombol eksplisit *"Kunci / Geser Peta"*.
- Jika pengguna menyentuh peta dengan satu jari saat men-scroll halaman, tampilkan overlay sementara: *"Gunakan dua jari untuk menggeser peta"*.

---

## 3. Mode 2: Preview Mode (Strict Readonly - Zero Scroll Trapping)

Digunakan pada: Halaman Detail Pengajuan (`SubmissionDetail`), Detail Armada, Modal Pratinjau Permohonan.

> [!IMPORTANT]
> ### 🚨 ATURAN MUTLAK PREVIEW MODE: MATIKAN SELURUH INTERAKSI!
> Peta pratinjau hanya berfungsi menampilkan lokasi statis. DILARANG membiarkan interaksi aktif karena pengguna mobile akan **terjebak di dalam container peta saat men-scroll halaman** (*gesture hijacking*).

### A. Konfigurasi Wajib Leaflet Readonly
```javascript
const map = L.map(containerId, {
    dragging: false,            // Matikan drag
    touchZoom: false,           // Matikan pinch zoom
    scrollWheelZoom: false,     // Matikan mousewheel zoom
    doubleClickZoom: false,     // Matikan double click zoom
    boxZoom: false,             // Matikan box zoom
    tap: false,                 // Matikan tap capture
    keyboard: false,            // Matikan tombol panah keyboard
    zoomControl: false          // Sembunyikan tombol +/- zoom
});
```

### B. Konfigurasi Wajib MapLibre Readonly
```javascript
const map = new maplibregl.Map({
    container: containerId,
    style: mapStyle,
    center: [lng, lat],
    zoom: 15,
    interactive: false          // Matikan seluruh interaksi dalam 1 opsi
});
```

### C. Elemen Wajib: Floating "Buka di Google Maps" Banner
Sebagai ganti interaksi di dalam peta, sediakan tombol tindakan eksternal di atas peta:
```html
<div class="position-absolute bottom-0 start-0 end-0 p-2 bg-gradient-to-t from-black-50 text-center" style="z-index: 10;">
    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $lat }},{{ $lng }}" 
       target="_blank" 
       class="btn btn-sm btn-light rounded-pill shadow-sm px-3 fw-bold d-inline-flex align-items-center gap-2">
        <em class="icon ni ni-map-pin text-danger"></em>
        <span>Buka Navigasi Google Maps</span>
        <em class="icon ni ni-external fs-11px text-muted"></em>
    </a>
</div>
```

---

## 4. Mode 3: Tracking Mode (Realtime Telemetry Armada Lapangan)

Digunakan pada: Halaman Detail Pengajuan Layanan, Dashboard Admin Tracking UPT, Halaman Operator Mobile.

### A. Aturan Status-Gating (Kondisi Tampil Peta)
Peta Live Tracking hanya boleh di-render dan diinisialisasi jika pengajuan berada dalam tahapan eksekusi lapangan aktif:

| Status Layanan | Status Live Tracking | Tindakan Sistem |
| :--- | :--- | :--- |
| `DRAF`, `MENUNGGU_VERIFIKASI` | **HIDDEN (Tidak Aktif)** | Jangan inisialisasi WebGL / DOM peta |
| `DITUGASKAN_ARMADA`, `SPK_TERBIT` | **HIDDEN (Belum Berangkat)** | Tampilkan banner ringkas: *"Menunggu Armada Berangkat"* |
| `DALAM_PERJALANAN` | **ACTIVE (Live Tracking On)** | Inisialisasi peta, track rute GPS real-time |
| `TIBA_LOKASI` | **ACTIVE (Live Tracking On)** | Peta fokus di lokasi sedot tinja |
| `SEDANG_PENYEDOTAN` | **ACTIVE (Live Tracking On)** | Tampilkan status pompa aktif & durasi |
| `MENUJU_IPLT` / `SELESAI` | **ACTIVE (Live Tracking On)** | Tampilkan rute pembuangan ke IPLT |
| `BATAL` / `DITOLAK` | **HIDDEN (Non-Aktif)** | Hancurkan instance peta (`map.remove()`) |

### B. Komponen Visual Telemetry Tracking
1. **Pulse Dot Animation**:
   - Marker armada truk memiliki lingkaran pulsasi animasi hijau (`.pulse-dot-green`) yang berdenyut menandakan koneksi telemetry aktif via WebSocket / Pusher / Polling.
2. **Telemetry Floating Card**:
   - Menampilkan kecepatan armada (`km/jam`), sisa jarak (`km`), estimasi waktu tiba (`ETA`), dan waktu update terakhir.

---

## 5. Mode 4: History Mode (Playback Jejak Riwayat & Audit Perjalanan)

Digunakan pada: Laporan Kinerja Armada, Audit Rute Petugas, Monitoring IPLT.

1. **Jalur Polyline Berwarna**:
   - Menampilkan garis perjalanan armada dengan gradien warna berdasarkan kecepatan (Hijau: normal, Kuning: lambat/macet, Merah: berhenti).
2. **Timeline Playback Scrubber**:
   - Kontrol pemutaran di bagian bawah: Tombol Play/Pause, slider waktu, penanda titik waktu kedatangan dan keberangkatan di lokasi pelanggan.

---

## 6. Lifecycle Management & Memory Leak Cleanup

Peta berbasis WebGL dan Leaflet memakan memori signifikan jika tidak dibersihkan saat Livewire me-render ulang halaman:

1. **Destruction Routine**:
   Setiap kali Livewire berganti halaman atau tab:
   ```javascript
   if (window.activeMapInstance) {
       window.activeMapInstance.remove();
       window.activeMapInstance = null;
   }
   ```
2. **Resize Handling**:
   ```javascript
   const resizeObserver = new ResizeObserver(() => {
       if (window.activeMapInstance) {
           window.activeMapInstance.invalidateSize ? window.activeMapInstance.invalidateSize() : window.activeMapInstance.resize();
       }
   });
   resizeObserver.observe(mapContainer);
   ```
