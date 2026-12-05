# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# Dynamic Water Splash & Ripple Effect — IPAL Login Page SELARAS Pekanbaru

---

## 1. DOKUMEN & KONTROL VERSI

| Atribut | Informasi |
|---|---|
| **Modul** | Module 47 — Sistem Otentikasi Interaktif SELARAS Pekanbaru |
| **Dokumen ID** | `DOC-PRD-47-WATER-SPLASH-002` |
| **Versi** | 1.0.0 |
| **Status** | **PROPOSED / READY FOR REVIEW & IMPLEMENTATION** |
| **Tanggal Pembuatan** | 05 November 2026 |
| **Arsitektur Teknis** | Laravel 13 + Livewire 4 + Alpine.js + Canvas 2D / Hardware-Accelerated SVG |
| **Target Lingkungan** | Web Admin & Portal Pengguna (`/login`, `/system/login`) |

---

## 2. LATAR BELAKANG & TUJUAN UTAMA (EXECUTIVE SUMMARY)

### 2.1 Latar Belakang
Halaman login **SELARAS Pekanbaru** (Sistem Elektronik Layanan Air Limbah Domestik Terpadu Pekanbaru) telah mengusung identitas visual fasilitas IPAL (Instalasi Pengolahan Air Limbah) modern dengan karakter 3D teknisi sanitasi, lampu gantung interaktif, dan lanskap fasilitas clarifier tank.

Untuk memperkuat kesan bahwa fasilitas IPAL beroperasi secara aktif menghasilkan air bersih yang higienis, segar, dan ramah lingkungan, diperlukan **Efek Percikan Air Dinamis (*Dynamic Water Splash & Ripple Effect*)** pada latar belakang dan titik-titik jatuhnya air di area fasilitas.

### 2.2 Tujuan Utama (Primary Objectives)
1. **Memperkaya Estetika & Kesan Dinamis**: Mengubah pemandangan air yang statis menjadi hidup melalui percikan air (*water splash*), riak melingkar (*surface ripples*), dan buih mikro (*aeration bubbles*).
2. **Koneksi Naratif Layanan IPAL**: Merepresentasikan proses pengolahan air limbah domestik menjadi air bersih berkualitas baku mutu lingkungan secara visual.
3. **Respon Interaktif Berbasis State Login**: Efek air bereaksi secara kontekstual terhadap interaksi pengguna (saat mengetik, menampilkan password, verifikasi kredensial, maupun terjadi error).
4. **Performa Tinggi & Zero-Lag**: Menggunakan rendering terisolasi (Canvas 2D / CSS GPU-accelerated) dengan konsumsi CPU < 1%, 60 FPS stabil, dan bebas konflik dengan Livewire DOM morphing.

---

## 3. IDENTITAS VISUAL & PANDUAN SENI (VISUAL ART DIRECTION)

### 3.1 Metafora Visual "Air Bersih Baku Mutu"
- Air yang digambarkan adalah **air hasil olahan IPAL modern** (bening, biru cerulean, toska muda, berkilau di bawah cahaya).
- Percikan air berbentuk tetesan bulat 3D (*droplets*) dengan highlight spekular putih (#FFFFFF) di bagian atas dan bayangan lembut di bagian bawah.
- Riak air (*ripples*) menyebar melingkar dengan degradasi opasitas yang halus dari pusat ke tepi luar.

### 3.2 Pemetaan 4 Zona Percikan Air (Zonal Architecture)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│ VIEWPORT ROOT BACKGROUND                                                    │
│                                                                             │
│  [ZONA 1: Ambient Floating Droplets & Bubbles] (Latar Belakang Luar)        │
│                                                                             │
│   ┌─────────────────────────────┐   ┌─────────────────────────────────────┐ │
│   │ PANEL KIRI (Form Login)     │   │ PANEL KANAN (Banner IPAL 3D)        │ │
│   │                             │   │                                     │ │
│   │ [Top Dock]                  │   │  [Hanging Lamp]                     │ │
│   │ [Logos]                     │   │       \ Light Beam                  │ │
│   │ Selamat Datang!             │   │        v                            │ │
│   │                             │   │   [Worker Character]                │ │
│   │ [Email Input]               │   │   [Main Pipeline]                   │ │
│   │ [Password Input]            │   │          │ (Air Terjun Keluar)      │ │
│   │                             │   │          v                          │ │
│   │ [Login Button]              │   │   [ZONA 2: Pipeline Splash & Mist]  │ │
│   │                             │   │                                     │ │
│   │ [ZONA 3: Clarifier Ripples] │   │   [ZONA 3: Clarifier Pool Ripples]  │ │
│   │ (Footer Kiri)               │   │                                     │ │
│   └─────────────────────────────┘   └─────────────────────────────────────┘ │
│                                                                             │
│  [ZONA 4: Cursor & Touch Interactive Micro-Splashes] (Seluruh Layar)        │
└─────────────────────────────────────────────────────────────────────────────┘
```

#### Zona 1: Ambient Floating Droplets & Aeration Bubbles (Latar Belakang Luar)
- **Lokasi**: Tersebar acak di luar kartu login pada gradien viewport.
- **Bentuk**: Gelembung aerasi mikro (diameter 4px - 14px) yang melayang perlahan dari bawah ke atas dengan goyangan sinusoidal (*wobble* horizontal 2px - 6px).
- **Opasitas**: 0.25 - 0.55 untuk menjaga keterbacaan (*readability*) dan tidak mengalihkan perhatian dari form.

#### Zona 2: Pipeline Waterfall Splash & Impact Ring (Mulut Pipa Utama)
- **Lokasi**: Tepat di bawah mulut pipa silinder besar tempat karakter duduk, di mana air bersih mengalir deras ke kolam penampungan.
- **Bentuk**:
  - Percikan air utama (*primary crown splash*): Bentuk mahkota air dinamis dengan 6-10 tetesan yang memantul ke atas (tinggi lompatan 25px - 45px).
  - Kabut air tipis (*water mist/vapor*): Partikel uap air transparan dengan radius blur lembut.
  - Tetesan air sekunder (*secondary droplets*): Tetesan kecil yang memercik ke kiri dan kanan dengan lintasan parabola gravitasi.

#### Zona 3: Clarifier Pool Ripples (Permukaan Kolam Pengolahan)
- **Lokasi**: Di dasar kolam penampungan air pada banner kanan dan kolam clarifier pada footer kiri.
- **Bentuk**: Cincin riak konsentris elips (*elliptical concentric ripples*) yang membesar secara bertahap dari skala 0.2 hingga 1.8 sambil memudar (*fade-out* dari opasitas 0.7 ke 0).
- **Frekuensi**: Terpicu secara periodik setiap 1.8 detik sekali untuk menciptakan ritme pergerakan air yang menenangkan.

#### Zona 4: Interactive Cursor / Click Micro-Splashes (Reaksi Kursor)
- **Lokasi**: Pada area kosong di latar belakang saat kursor pengguna bergerak atau melakukan klik.
- **Bentuk**: 4-6 tetesan air mikro memancar keluar (*radial burst*) dari posisi klik kursor mouse dan menghilang dalam 400ms.

---

## 4. SISTEM REAKSI & STATE MANAGEMENT BERBASIS FORM LOGIN

Efek percikan air tidak hanya berjalan statis, tetapi terhubung langsung dengan siklus hidup form otentikasi melalui Alpine.js:

| State Otentikasi | Trigger Event | Perilaku & Respon Efek Percikan Air |
|---|---|---|
| **1. Idle (Default)** | Halaman dimuat, pengguna belum berinteraksi | - Aliran air pipa normal.<br>- 3-5 tetesan percikan per detik.<br>- Riak kolam berulang setiap 2 detik.<br>- Gelembung udara melayang lambat. |
| **2. Typing (Input Focus)** | Pengguna memfokuskan atau mengetik pada Email / Password | - Frekuensi percikan air di mulut pipa meningkat 40% (seperti aliran air yang bertambah deras).<br>- Tetesan percikan bergerak sedikit lebih lincah seirama ketukan keyboard. |
| **3. Password Reveal** | Pengguna menekan tombol "mata" (intip sandi) | - Lampu gantung menyorot ke kiri.<br>- Percikan air di dekat jatuhnya cahaya memancarkan kilau spekular keemasan (*specular water sparkle* bernuansa #FEF08A). |
| **4. Submitting (Loading)** | Pengguna menekan tombol "Login" | - Muncul riak air berputar halus (*subtle vortex/whirlpool swirl*) di kolam bawah pipa.<br>- Menandakan sistem sedang "memproses dan menyaring" data otentikasi. |
| **5. Authentication Success** | Verifikasi kredensial berhasil (sebelum redirect) | - Ledakan air mancur bersih (*celebratory fountain spray*) memancar ke atas setinggi 60px.<br>- Cahaya keemasan dan aqua menyala terang menandakan keberhasilan akses. |
| **6. Authentication Error** | Kredensial salah / akun terkunci | - Riak air bergetar sekilas (*turbulent ripple wobble*) dengan cipratan kecil ke arah luar.<br>- Sinkron dengan animasi menggeleng (*head shake*) karakter teknisi IPAL. |

---

## 5. SPESIFIKASI ARSITEKTUR TEKNIS & IMPLEMENTASI

### 5.1 Pendekatan Teknologi (Hybrid Rendering Architecture)
Untuk menjamin performa maksimal tanpa membebani browser pengguna:

```mermaid
flowchart TD
    A["User Interaction / Form State"] --> B["Alpine.js State Machine (ipalAuth)"]
    B --> C{"Visual Target"}
    C -->|"State Flags (wire:ignore)"| D["HTML5 Canvas 2D Engine (Zona 2 & 4)"]
    C -->|"CSS Variable Shifts"| E["Hardware-Accelerated CSS (Zona 1 & 3)"]
    D --> F["Direct GPU Compositing (Zero DOM Re-renders)"]
    E --> F
    F --> G["Final 60 FPS Viewport Display"]
```

1. **Zona 1 & 3 (Ambient Bubbles & Clarifier Ripples)**:
   - Diimplementasikan menggunakan **Pure CSS3 Transitions & Keyframes** yang diakselerasi perangkat keras (`transform: translate3d(...) scale(...)`, `opacity`).
   - Tidak memerlukan komputasi JavaScript per-frame.
2. **Zona 2 (Waterfall Crown Splash & Physics Droplets)**:
   - Diimplementasikan menggunakan **Canvas 2D Element Terisolasi** (`<canvas id="water-splash-canvas">`) berukuran tepat di bawah mulut pipa (200px × 180px).
   - Memiliki physics loop ringan:
     $$\text{Posisi}_y(t) = \text{Posisi}_y(t-1) + v_y \cdot \Delta t + \frac{1}{2} g \cdot \Delta t^2$$
     $$\text{Opasitas}(t) = \text{Opasitas}(t-1) - \text{decayRate}$$
   - Partikel aktif dibatasi maksimal **35 partikel** secara simultan.
3. **Zona 4 (Click Ripple)**:
   - Dipicu via Alpine `@click` handler dengan membuat 1 objek `Ripple` mikro pada canvas atau elemen CSS sementara yang di-destroy otomatis setelah 500ms.

### 5.2 Kompatibilitas Livewire & Anti-Morphing Standard
- Canvas atau container percikan air **WAJIB** memiliki atribut `wire:ignore` dan `wire:key="water-splash-container"` agar DOM Morphing Livewire tidak menghancurkan atau me-reset loop animasi saat terjadi validasi form AJAX.

### 5.3 Dukungan Dual-Theme (Mode Terang & Mode Gelap)
Warna air dan percikan menyesuaikan skema tema aktif:

| Parameter Visual | Mode Terang (Default) | Mode Gelap (`.dark-mode` / `body.dark-mode`) |
|---|---|---|
| **Warna Inti Air** | `#0284c7` (Sky Blue Vibrant) | `#0ea5e9` (Cyan Neon Glowing) |
| **Warna Puncak Percikan** | `#38bdf8` (Bright Aqua) | `#67e8f9` (Fluorescent Aqua) |
| **Specular Sparkle** | `#ffffff` (Pure White, Opacity 0.9) | `#e0f2fe` (Ice Blue, Drop-Shadow Glow) |
| **Cincin Riak (*Ripple Ring*)** | `rgba(14, 165, 233, 0.45)` | `rgba(56, 189, 248, 0.35)` |
| **Kabut Uap Air (*Mist*)** | `rgba(224, 242, 254, 0.5)` | `rgba(30, 58, 138, 0.3)` |

---

## 6. ANGGARAN PERFORMA & KEBIJAKAN AKSESIBILITAS

### 6.1 Performance Budget
- **Target Frame Rate**: Stabil 60 FPS pada 95% perangkat (lancar tanpa jank/stuttering).
- **Penggunaan CPU**: < 1.0% pada desktop modern; < 2.5% pada perangkat mobile.
- **Konsumsi Memori (Heap Footprint)**: < 12 MB untuk canvas buffer & particle pools.
- **Daur Ulang Memori (Object Pooling)**: Partikel tetesan air menggunakan array pool berukuran tetap (fixed-size array of 40 elements) guna menghindari alokasi memori dinamis dan *Garbage Collection pause*.

### 6.2 Sensor Hemat Daya (Battery & Tab Visibility Sensor)
- Memanfaatkan **Page Visibility API**:
  ```javascript
  document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
          waterEngine.pause(); // Hentikan render loop seketika saat tab tidak aktif
      } else {
          waterEngine.resume(); // Mulai kembali saat tab dibuka
      }
  });
  ```
- Animasi secara otomatis berhenti jika kartu tertutup modal (seperti modal pemberitahuan sistem atau drawer syarat ketentuan).

### 6.3 Kebijakan Perangkat Mobile (`@media (max-width: 991.98px)`)
- Pada layar seluler, banner kanan disembunyikan untuk memprioritaskan kenyamanan form login.
- Percikan air di mobile dialihkan ke **Zona 3 (Riak Halus pada Dekorasi Footer)** menggunakan CSS keyframe ringan tanpa menjalankan Canvas physics loop untuk menghemat daya baterai ponsel pengguna.

### 6.4 Aksesibilitas (`prefers-reduced-motion`)
- Sistem wajib mematuhi preferensi sistem operasi pengguna:
  ```css
  @media (prefers-reduced-motion: reduce) {
      .water-splash-particle,
      .water-ripple-ring,
      .water-ambient-bubble {
          animation: none !important;
          opacity: 0.2 !important;
      }
  }
  ```
  Jika pengguna mengaktifkan mode reduced-motion, Canvas rendering loop otomatis dinonaktifkan dan digantikan dengan tampilan air statis yang tenang.

---

## 7. TAHAPAN IMPLEMENTASI (IMPLEMENTATION ROADMAP)

| Fase | Milestone Pekerjaan | Estimasi Kompleksitas | Target Output |
|---|---|---|---|
| **Fase 1** | **Spesifikasi Geometri & Masking Air Terjun** | Rendah | Penyesuaian koordinat mulut pipa `(cx: 560, cy: 540)` dan penyiapan canvas layer terisolasi. |
| **Fase 2** | **Engine Partikel Percikan Air (Canvas 2D)** | Menengah | Kode JavaScript generator partikel air dengan fisika gravitasi, pantulan mahkota air (*crown splash*), dan sistem object-pooling. |
| **Fase 3** | **Integrasi State Form Alpine.js** | Rendah | Pemasangan trigger reaktif (`typing`, `showPassword`, `loading`, `authError`). |
| **Fase 4** | **Styling CSS Riak Footer & Gelembung Ambient** | Rendah | Animasi riak air pada kolam clarifier di footer kiri dan gelembung udara pada viewport. |
| **Fase 5** | **Pengujian Performa, Profiling 60 FPS, & Deployment** | Rendah | Pengujian di Chrome DevTools Performance Profiler, verifikasi mobile, dan rilis ke server produksi. |

---

## 8. KRITERIA PENERIMAAN (ACCEPTANCE CRITERIA)

- [ ] **AC-01 (Ketiadaan Kedipan)**: Karakter teknisi IPAL di halaman login menampilkan mata terbuka ramah secara konsisten tanpa animasi kedipan kelopak mata yang mengganggu.
- [ ] **AC-02 (Kejernihan Visual Percikan)**: Percikan air di mulut pipa memiliki warna aqua/biru bening transparan dengan pantulan cahaya putih yang tajam, tampak alami dan menyatu dengan ilustrasi 3D.
- [ ] **AC-03 (Responsivitas Interaksi)**: Saat mengetik di input form, percikan air bertambah frekuensinya; saat intip password aktif, percikan air berkilau; saat login error, air bergejolak sesaat.
- [ ] **AC-04 (Stabilitas 60 FPS)**: Animasi berjalan stabil pada 60 FPS tanpa penurunan frame saat mengetik atau menggerakkan kursor.
- [ ] **AC-05 (Kebijakan Mobile)**: Pada tampilan ponsel (< 992px), tidak ada canvas yang memberatkan prosesor; efek disederhanakan pada riak footer.
- [ ] **AC-06 (Zero Memory Leak)**: Tidak ada akumulasi objek JavaScript/DOM seiring berjalannya waktu (bebas memory leak setelah 30 menit pemantauan).
- [ ] **AC-07 (Dukungan Dual-Theme)**: Efek air terlihat serasi dan estetis baik pada mode terang maupun mode gelap.

---

*Dokumen ini merupakan panduan resmi untuk tahap pengembangan fitur efek visual air pada modul autentikasi SELARAS Pekanbaru.*

