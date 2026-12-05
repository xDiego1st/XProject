# DESIGN DIRECTION — MODERN DIGITAL GOVERNMENT PLATFORM
## e-Surat PATEN Kota Pekanbaru: Premium Super App Experience

---

## 1. VISION & PHILOSOPHY

Portal Publik **PATEN (Pelayanan Administrasi Terpadu Kecamatan & Kelurahan Kota Pekanbaru)** dirancang ulang dengan filosofi:

> **"A Dignified Civic Experience — Fast, Transparent, and Trustworthy."**

Desain ini menggabungkan wibawa institusi pemerintahan modern (*Digital Government Sovereignty*) dengan keintiman, kemudahan akses, dan fluiditas platform digital masa depan (*Premium Super App*).

### Referensi Arah Desain:
- **Modern Super App:** Transisi mulus, navigasi mobile yang menempel ke jempol (bottom-driven navigation), aksi cepat 1-tap, dan status visual real-time yang informatif.
- **Premium SaaS Landing Experience:** Tipografi berani, komposisi whitespace yang lapang, micro-interactions yang elegan, dan visual hierarchy yang tegas tanpa kesan semrawut.
- **Contemporary Civic Services (GOV.UK / Singapore Singpass / SatuSehat / Apple HIG):** Kejelasan informasi (clarity over decoration), aksesibilitas tinggi, kontras teks yang nyaman di mata, dan rasa aman yang terpancar dari setiap elemen visual.

---

## 2. KARAKTER DESAIN & MOODBOARD

1. **Clean & Purposeful, Bukan Kosong:**
   - Whitespace digunakan secara strategis untuk mengarahkan fokus mata warga pada tindakan utama: mencari surat, melacak dokumen, membaca persyaratan, dan mengajukan permohonan.
2. **Kedalaman Visual (Layered Depth & Glassmorphism Halus):**
   - Menggunakan soft ambient lighting, border ber-opacity halus (`rgba(255, 255, 255, 0.12)` atau `rgba(15, 23, 42, 0.08)`), serta efek blur backdrop kaca yang ringan (`backdrop-filter: blur(16px)`).
3. **Bukan Template Generik Admin:**
   - Menghilangkan elemen-elemen template generik usang (seperti card berulang-ulang tanpa variasi, drop-shadow kasar, dan warna neon yang berlebihan).
   - Menghadirkan layout editorial: heading yang terstruktur rapi, nomor katalog surat monospaced yang presisi, dan kartu layanan yang memiliki ritme visual dinamis.
4. **Respek Aksesibilitas & Kecepatan:**
   - Memenuhi standar WCAG 2.1 AA (rasio kontras teks minimal 4.5:1).
   - Mengutamakan performa tanpa bloatware JavaScript; seluruh interaksi UI mikro digerakkan oleh CSS hardware-accelerated dan Alpine.js client-side.

---

## 3. ARSITEKTUR DUA TEMA IDENTITAS

Website publik wajib mempertahankan dan mendukung dua tema resmi secara simetris:

```
┌────────────────────────────────────────────────────────┐
│               SISTEM DUA TEMA PATEN                   │
├───────────────────────────┬────────────────────────────┤
│   THEME A: BLUE SUPERAPP  │  THEME B: EMERALD GREEN    │
├───────────────────────────┼────────────────────────────┤
│ • Modern Futuristic Gov   │ • Fresh & Natural Civic    │
│ • Dominant Deep Blue      │ • Dominant Deep Emerald    │
│ • Sky Blue / Cyan Accents │ • Mint / Soft Green Accents│
│ • Tech, Precise, Reliable │ • Dignified, Warm, Natural │
└───────────────────────────┴────────────────────────────┘
```

Kedua tema dibangun di atas token CSS semantik yang identik sehingga setiap view, kartu, tombol, border, dan badge otomatis beradaptasi saat pengguna menukar tema melalui tombol pemilih tema.

