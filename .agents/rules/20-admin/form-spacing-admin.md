---
name: form-spacing-admin
description: "Bootstrap 5 & DashLite integer spacing standards (strictly bans decimal classes like p-3.5 on admin views) and input sizing rules."
---

# Admin Form Spacing, Field Layout & Padding Rule

Aturan ini WAJIB dipatuhi oleh seluruh AI Agent saat merancang, mengubah, atau membuat antarmuka formulir (form), modal, form group, padding, margin, dan elemen input di panel Admin dan Operasional (`layouts/base.blade.php`).

> [!IMPORTANT]
> ### 📌 CAKUPAN PENEGAKAN (ADMIN SCOPE ONLY)
> Aturan ini berlaku khusus untuk antarmuka **Admin Back-Office, Operasional, dan DashLite / Bootstrap 5** (`layouts/base.blade.php`).
> *(Catatan: Halaman Publik dan Portal Pemohon menggunakan Tailwind CSS secara terpisah dan diperbolehkan menggunakan kelas utilitas desimal Tailwind).*

> [!CAUTION]
> ### 🚨 ATURAN MUTLAK ADMIN: JANGAN PERNAH GUNAKAN TITIK/DESIMAL (`.`) PADA UTILITY CLASS BOOTSTRAP!
> - **DILARANG KERAS MENGGUNAKAN TITIK / DESIMAL (`.`) PADA KELAS BOOTSTRAP**:
>   - ❌ `p-3.5`, `p-2.5`, `p-1.5`, `px-3.5`, `py-2.5`, `py-1.5`
>   - ❌ `mb-3.5`, `mb-2.5`, `mb-1.5`, `mt-1.5`, `me-1.5`, `ms-1.5`
>   - ❌ `gap-3.5`, `gap-2.5`, `gap-1.5`
> - **KONSEKUENSI FATAL:** Di Bootstrap 5, class yang memiliki titik/desimal **TIDAK TERDAFTAR** di file CSS, sehingga browser mengabaikannya dan nilainya jatuh menjadi `0` (jarak menjadi 0px dan elemen saling bertabrakan/sangat rapat).
> - **SELALU GUNAKAN ANGKA BULAT PAS:**
>   - ✅ Padding: `p-3`, `p-4`, `px-3`, `px-4`, `py-2`, `py-3`
>   - ✅ Margin: `mb-3`, `mb-4`, `mt-2`, `mt-3`, `me-2`, `ms-2`
>   - ✅ Gap: `gap-3`, `gap-4` (atau inline `style="gap: 1.5rem !important;"`)

---

## 1. Aturan Padding Kontainer & Card (Card Padding Rule)
1. **DILARANG KERAS menggunakan `p-3.5`, `p-2.5`, atau padding berdesimal di view admin.**
2. **SELALU GUNAKAN ANGKA BULAT PAS:**
   - Gunakan **`p-4`** untuk card utama, service preview card, modal body card, dan alert kontainer utama.
   - Gunakan **`p-3`** untuk tile kecil atau alert ringkas.
3. Card pembungkus form wajib memiliki sudut membulat modern (`rounded-4` atau `rounded-3`).

---

## 2. Aturan Margin Bawah Antar Elemen / Blok Form (Margin Bottom Rule)
1. **DILARANG KERAS menggunakan `mb-3.5`, `mb-2.5`, atau `mb-1.5`**.
2. **WAJIB menggunakan `mb-4`** (atau `mb-3`) untuk pemisah antar-komponen form, card, alert, atau section bertingkat di dalam modal maupun halaman.
3. Untuk margin ikon terhadap teks, gunakan angka bulat pas: **`me-2`** atau **`ms-2`** (BUKAN `me-1.5`).

---

## 3. Aturan Spacing Antar Field Flex (Field Gap Rule)
1. **DILARANG KERAS menggunakan `gap-1`, `gap-2.5`, atau `gap-3.5`** pada kontainer field form bertingkat (`d-flex flex-column`).
2. **WAJIB menggunakan `gap-4` (1.5rem / 24px), `gap-3` (1rem / 16px), atau inline `style="gap: 1.5rem !important;"`** untuk jarak vertikal antar kelompok input/field di dalam form maupun modal.

---

## 4. Aturan Ukuran & Padding Input (Input Sizing & Padding)
1. **Hindari `form-control-sm`** pada formulir utama, modal operasional, atau form transaksi. Gunakan ukuran `form-control` standar yang nyaman dengan padding vertikal bulat: **`py-2 px-3`** (DILARANG `py-2.5`).
2. Border radius input menggunakan **`rounded-3`**.

---

## 5. Aturan Label Input (Label Typography & Spacing)
1. Label input (`<label class="form-label">`) wajib memiliki jarak ke input di bawahnya minimal **`mb-2`** (8px). DILARANG menempelkan label tanpa margin (`mb-0`) atau menggunakan `mb-1.5`.
2. Setiap label yang memiliki ikon prefix atau badge format harus menggunakan **`gap-2`** pada kontainer teks labelnya agar rapi dan simetris.

---

## 6. Aturan Tombol Aksi Formulir (Button Spacing Integration)
1. Kontainer tombol aksi formulir (action bar / modal footer) WAJIB menggunakan **`gap-3`** (contoh: `d-flex align-items-center justify-content-between gap-3`).
2. Di dalam tombol aksi, gunakan padding bulat pas: **`px-4 py-2`** atau **`px-3 py-2`**, dan jarak ikon-teks **`gap-2`** atau **`gap-3`**.

---

## 7. Tabel Ringkasan Do's & Don'ts (Admin View)

| Kategori | ❌ DILARANG DI ADMIN (Desimal `.`) | ✅ WAJIB DI ADMIN (Angka Bulat Pas) |
| :--- | :--- | :--- |
| **Padding Card / Box** | `p-3.5`, `p-2.5`, `p-1.5` | **`p-4`**, **`p-3`** |
| **Padding Button / Input** | `py-2.5`, `py-3.5`, `px-3.5`, `px-2.5` | **`py-2 px-3`**, **`px-4 py-2`**, **`px-3 py-2`** |
| **Margin Bawah Blok/Card** | `mb-3.5`, `mb-2.5`, `mb-1.5` | **`mb-4`**, **`mb-3`** |
| **Margin Ikon** | `me-1.5`, `ms-1.5`, `mt-1.5` | **`me-2`**, **`ms-2`**, **`mt-2`** |
| **Jarak Antar Field Flex** | `gap-3.5`, `gap-2.5`, `gap-1.5` | **`gap-4`**, **`gap-3`**, `style="gap: 1.5rem !important;"` |
| **Margin Label** | `mb-0`, `mb-0.5`, `mb-1.5` | **`mb-2`** |
