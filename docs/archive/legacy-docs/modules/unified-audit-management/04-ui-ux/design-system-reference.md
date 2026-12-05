# UI/UX Design System Reference — IAM Audit Visual Standard

> **Modul**: Unified Audit & User Activity Management  
> **Referensi Desain Utama**: `App\Livewire\System\Iam\IamAuditLogList`  
> **Berkas Token CSS**: `resources/views/livewire/system/iam/partials/iam-styles.blade.php`  
> **Tema**: Dual-Theme (Full Light Mode & Full Dark Mode via Quad-Ancestor Selectors)  

---

## 1. Filosofi & Arah Desain Visual

Antarmuka User Activity Log dan seluruh ekosistem audit mengusung prinsip **Enterprise Operational Cockpit**:
- **Clean & High Contrast**: Data teks dan angka mudah dibaca (*legible*), kontras tinggi antara teks dan latar belakang.
- **Micro-Gradients Berkelas**: Menggunakan aksen gradien halus pada hero banner, badge ikon, dan border top stat cards tanpa kesan mencolok atau kekanak-kanakan.
- **Zero-Boring Tables**: Tabel data dilengkapi avatar inisial, lencana status bulat (*pill badges*), format waktu terstruktur, dan aksi yang intuitif.
- **Strict Anti-White Leakage in Dark Mode**: Seluruh card, modal, header tabel, dan input wajib mematuhi aturan 5 Quad-Ancestor Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).

---

## 2. Palet Warna & Token Desain (Design Tokens)

### 2.1 Palet Warna Utama (Base Colors)
| Token | Nilai Hex (Light Mode) | Nilai Hex (Dark Mode) | Penggunaan |
|---|---|---|---|
| `--sec-bg-canvas` | `#f8fafc` (Slate 50) | `#0b131f` (Deep Navy) | Latar belakang halaman utama |
| `--sec-bg-card` | `#ffffff` | `#141c26` | Wadah card, panel filter, modal |
| `--sec-border-card`| `#e2e8f0` (Slate 200) | `#253347` | Garis tepi kartu dan sekat tabel |
| `--sec-text-primary`| `#0f172a` (Slate 900) | `#f1f5f9` (Slate 100) | Judul, nama aktor, angka metrik |
| `--sec-text-muted` | `#64748b` (Slate 500) | `#94a3b8` (Slate 400) | Label kecil, timestamp, deskripsi |

---

### 2.2 Gradien Aksen (Accent Gradients)

| Nama Aksen | Nilai Gradien (135°) | Penggunaan Komponen |
|---|---|---|
| **Rose / Orange** | `linear-gradient(135deg, #e11d48, #ea580c)` | Card Total Log, Icon Circle Audit, Border Header Rose |
| **Emerald / Teal** | `linear-gradient(135deg, #059669, #10b981)` | Card Hari Ini, Badge Sukses, Indikator Aktif |
| **Amber / Orange** | `linear-gradient(135deg, #d97706, #f59e0b)` | Card Mutasi / Risiko, Warning Badge |
| **Indigo / Purple**| `linear-gradient(135deg, #4f46e5, #6366f1)` | Card Pengguna / Role, Badge Otorisasi |
| **Hero Background**| `linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%)` | Top Hero Banner Latar Gelap |

---

## 3. Komponen Visual Baku (Reusable Visual Components)

### 3.1 Hero Banner (`.sec-hero-banner`)
```html
<div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
    <div class="sec-hero-glow" aria-hidden="true"></div>
    <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
        <div class="col-lg-7">
            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                <x-custom.badge.live-status color="rose" label="USER ACTIVITY • OPERATIONAL AUDIT" />
                <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2-5 py-1 rounded-pill small">
                    <em class="icon ni ni-shield-check me-1 text-success"></em>Auditability Standard Active
                </span>
            </div>
            <h2 class="text-white fw-bold mb-1" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                Log Aktivitas Pengguna (User Activity Log)
            </h2>
            <p class="text-white-50 mb-0 small">
                Pusat pemantauan rekam jejak operasional, akses dokumen, dan aktivitas aparatur secara transparan.
            </p>
        </div>
        <div class="col-lg-5 text-lg-end">
            <!-- Action links to other audit hubs -->
        </div>
    </div>
</div>
```

---

### 3.2 Stat Cards Beraksen (`.sec-stat-card`)
```html
<div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
    <div class="d-flex align-items-start justify-content-between mb-2">
        <div>
            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Aktivitas</span>
            <div class="d-flex align-items-baseline gap-2 mt-1">
                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                    {{ $totalActivities }}
                </h3>
                <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                    Entri
                </span>
            </div>
        </div>
        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #ea580c);">
            <em class="icon ni ni-history"></em>
        </div>
    </div>
    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
        Domain: <strong class="text-dark">Rekam Operasional</strong>
    </div>
</div>
```

---

### 3.3 Penegakan Standar Titik Live Status (Centered Dot Rule)
Sesuai aturan AGENTS.md, setiap indikator dot di dalam badge status **wajib berposisi vertikal centered sempurna**:
```css
.badge-live-status {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    line-height: 1 !important;
}
.badge-live-status .badge-dot-wrap {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    line-height: 0 !important;
}
```
Dilarang menempatkan dot yang melayang di baseline atau pojok atas teks.
