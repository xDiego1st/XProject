# Extension Module — Document Numbering (`document_numbering`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`document_numbering`** mengelola template pola penomoran surat/dokumen dan menghasilkan nomor urut atomik yang aman terhadap kondisi balapan (*race-condition safe*) menggunakan `DB::transaction` + `lockForUpdate()`, dengan kebijakan reset otomatis tahunan, bulanan, atau tanpa reset.

- **Tier 1 Gate:** `EXT_DOCUMENT_NUMBERING_ENABLED` (`config/platform.php:80-83`, default `true`)
- **Tier 2 Gate:** `module.document_numbering` (`routes/web.php:150`, `config/sidebar.php:98-100`)
- **Extension Class:** `App\Extensions\DocumentNumbering\DocumentNumberingExtension`
- **Status Implementasi:** **Implemented**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension & Policy** | `app/Extensions/DocumentNumbering/DocumentNumberingExtension.php`, `app/Policies/LetterFormatPolicy.php` (cek Tier 1 + Tier 2; `letter-formats.view`, `letter-formats.manage`) |
| **Service & UI** | `app/Services/LetterFormat/LetterNumberService.php`, `app/Livewire/System/LetterFormat/LetterFormatIndex.php` (`GET /system/letter-formats`) |
| **Model, Table & Seeder** | `App\Models\LetterFormat` (`AuditableModel`), tabel `letter_formats` (`database/migrations/extensions/document_numbering/0001_01_16_000000_create_letter_formats_table.php`), `database/seeders/LetterFormatSeeder.php` (4 format: `SK`, `SPT`, `SKL`, `BA`) |

---

## 3. Temuan Teknis & Risiko Terverifikasi
1. **[HIGH OPS HAZARD] Seeder Mereset Counter ke `0` (`database/seeders/LetterFormatSeeder.php`):** `updateOrCreate` menyertakan `'current_sequence' => 0`, sehingga menjalankan ulang seeder di staging/produksi **mereset seluruh penghitung nomor surat ke 0** dan memicu duplikasi nomor dokumen!
2. **[CRITICAL INHERITED RISK] `WithCustomTraits::setProperty()`:** `LetterFormatIndex` menggunakan `WithCustomTraits`, mewarisi listener `#[On('setProperty')]` yang dapat menimpa properti `#[Locked]`.
3. **Penamaan Tidak Seragam:** Kunci ekstensi bernama `document_numbering`, namun tabel/model/service/route masih memakai nama lama `letter_formats` / `LetterFormat` / `LetterNumberService`.

---

## 4. Dokumen Terkait
- [Module Catalog](../module-catalog.md)
- [Data Integrity Audit](../../database/data-integrity.md)
