# Extension Module — Unified Document Generation (`document_generation`)

> **Status Implementasi Terverifikasi: `Implemented` (Stage 4 — `EXT_DOCUMENT_GENERATION_ENABLED=true` default, `PROP-BIZ-02`)**

---

## 1. Gambaran Umum & Kontrol 2-Lapis
- **Extension Class:** `app/Extensions/DocumentGeneration/DocumentGenerationExtension.php` (`key = 'document_generation'`, `featureFlagKey = 'module.document_generation'`).
- **Tier 1 Toggle:** `EXT_DOCUMENT_GENERATION_ENABLED=true` di `config/platform.php`.
- **Migrasi:** `database/migrations/extensions/document_generation/2026_12_05_000013_create_document_generation_tables.php` (**2 tabel:** `document_templates`, `generated_documents`).

---

## 2. Pipeline Penerbitan & Keamanan
- **Models:**
  - `app/Extensions/DocumentGeneration/Models/DocumentTemplate.php`
  - `app/Extensions/DocumentGeneration/Models/GeneratedDocument.php`
- **Service:** `app/Extensions/DocumentGeneration/Services/DocumentGenerationService.php` — menyatukan:
  1. Sanitasi HTML template via `HtmlNoticeSanitizer` (anti-XSS / tanpa remote fetch).
  2. Penomoran surat atomik via `LetterNumberService` (`document_numbering`).
  3. Penyematan gambar tanda tangan digital privat (`digital_signature`) dalam bentuk data-URI base64 lokal tanpa mengekspos path disk.
  4. Penyimpanan keluaran pada Private Media Vault (`private` disk) + pendaftaran `RegisteredFileManifestRegistry` (anti-orphan quarantine).
  5. Pembuatan hash verifikasi `SHA-256` unik untuk halaman verifikasi publik bebas PII.
- **Controller & Routes:**
  - `app/Http/Controllers/Extensions/DocumentDownloadController.php`:
    - `GET /internal/documents/{document}/download` (terproteksi `DocumentGenerationPolicy`).
    - `GET /documents/verify/{hash}` (halaman verifikasi publik *leak-safe* — hanya menampilkan keabsahan, nomor, judul, dan waktu terbit tanpa PII).
- **Policy & UI:** `app/Policies/DocumentGenerationPolicy.php` (`documents.view`, `documents.manage`), `app/Livewire/Extensions/DocumentGeneration/DocumentCenter.php` (`GET /system/documents`).

---

## 3. Pengujian
- `tests/Feature/Stage4/Step7DocumentGenerationAndReportingTest.php`.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Document Numbering Extension](../ext-document-numbering/README.md)
- [Digital Signature Extension](../ext-digital-signature/README.md)
