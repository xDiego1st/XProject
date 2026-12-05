---
name: public-design-system
description: "Design system rules, typography, Bootstrap 5 integer spacing standards (strictly bans decimal utilities like p-2.5), and modal scroll standards for Public and User portals."
---

# Public Portal Design System Standard

Standards for public-facing citizen pages (`layouts/public.blade.php`) and authenticated citizen booking pages (`layouts/base-user.blade.php`).

---

## 1. Stack & Architecture Authority
- **Frameworks**: **Bootstrap 5** (via `front-assets/css/bootstrap.min.css`), Scoped Public CSS (`resources/css/custom-style-public.css`), and **Alpine.js**.
- **Typography**: 
  - Primary body text: Google Font `Inter` (`font-sans`).
  - Headings & display accents: Google Font `Outfit` (`font-display`).
- **Responsive Navigation**: Public mobile views feature a bottom navigation bar (`mobile-bottom-nav`) and collapsible mobile drawer.

---

## 2. Public Portal Styling Conventions

### A. Zero Decimal Class Rule (Aturan Larangan Mutlak Kelas Desimal)
Halaman publik dan wizard booking warga menggunakan **Bootstrap 5**, BUKAN Tailwind utility classes untuk spacing.
1. **DILARANG KERAS** menggunakan kelas utilitas dengan titik desimal seperti:
   - Padding: `p-2.5`, `p-3.5`, `p-1.5`, `px-2.5`, `py-2.5`, `px-1.5`, `py-1.5`, `py-0.5`
   - Margin: `m-2.5`, `mb-2.5`, `mt-2.5`, `mt-0.5`, `mb-1.5`, `me-1.5`, `ms-0.5`
   - Flex/Grid Gap: `gap-2.5`, `gap-1.5`, `gap-3.5`
   *Alasan: Kelas desimal tersebut TIDAK TERDEFINISI di Bootstrap 5 sehingga diabaikan browser (computed value 0).*
2. **WAJIB** menggunakan kelas integer resmi Bootstrap 5:
   - Padding: `p-0`, `p-1`, `p-2`, `p-3`, `p-4`, `p-5`
   - Directional Padding: `px-1` sampai `px-5`, `py-1` sampai `py-5`, `pt-1` sampai `pt-5`, dll.
   - Margin: `m-0` sampai `m-5`, `mb-1` sampai `mb-5`, `mt-1` sampai `mt-5`, dll.
   - Gap: `gap-1`, `gap-2`, `gap-3`, `gap-4`, `gap-5`
3. Jika membutuhkan padding/margin presisi sub-pixel atau ukuran mikro khusus (misal `font-size: 11.5px`), gunakan inline style eksplisit (`style="padding: 10px;"` atau `style="margin-bottom: 6px;"`) atau selektor kustom di `custom-style-public.css`.

### B. Citizen Booking Wizard (`/superapp/booking`)
- Menggunakan multi-step wizard dengan kartu layanan dan form dinamis.
- Step indicator cards: Pertahankan pemisahan visual yang rapi, aksen badge aktif, dan kontras teks minimal 4.5:1.

### C. Smooth Scroll & Modal Scroll Isolation (Lenis Safe)
- Lenis Smooth Scroll berjalan secara global pada `public.blade.php`.
- **DILARANG** menambahkan `height: 100vh !important` pada `body` saat modal terbuka karena akan meremukkan tinggi dokumen dan memaksa browser mereset posisi scroll ke 0 (paling atas).
- Seluruh modal wajib memiliki isolasi scroll (lihat `modal-scroll-lenis.md`).

---

## 3. UI UX Pro Max Integration for Public Views
When using UI UX Pro Max to generate or review public UI:
- Query using: `--stack html-bootstrap5` or `--stack html`
- Example:
  ```bash
  python3 .agents/skills/ui-ux-pro-max/scripts/search.py "service booking wizard" --stack html-bootstrap5
  ```
