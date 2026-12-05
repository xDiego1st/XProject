# Extension Module — Opt-In Read-Only AI Copilot (`ai_assistant`)

> **Status Implementasi Terverifikasi: `Implemented — Strictly Opt-In & Read-Only` (Stage 5 — `EXT_AI_ASSISTANT_ENABLED=false` default per `DEC-13`, `PROP-AI-01` & `PROP-AI-02`)**

---

## 1. Gambaran Umum & Prinsip `DEC-13`
- **Extension Class:** `app/Extensions/AiAssistant/AiAssistantExtension.php` (`key = 'ai_assistant'`, `featureFlagKey = 'module.ai_assistant'`).
- **Tier 1 Toggle (Opt-In Ketat):** `EXT_AI_ASSISTANT_ENABLED=false` secara default di `config/platform.php`, `config/ai.php`, dan `.env.example`. Saat nonaktif, workbench `/system/ai-assistant` dan `AiAssistantPolicy` tertutup total (**404/403**) dengan 0 beban runtime pada Core Platform.
- **Migrasi:** `database/migrations/2026_12_05_000016_create_ai_assistant_logs_table.php` (**1 tabel:** `ai_assistant_logs`, `MassPrunable`).

---

## 2. Guardrails Keamanan, Privasi PII & Tata Kelola Token
- **PII Redaction Gateway Wajib (`app/Extensions/AiAssistant/Services/AiPiiRedactionGateway.php`):**
  - Setiap prompt dan konteks melalui penyensoran otomatis sebelum mencapai provider LLM (menghapus alamat email, NIK 16 digit, nomor telepon, Bearer/JWT token, dan pasangan password/secret).
- **Zero Mutation / Strictly Read-Only (`app/Extensions/AiAssistant/Services/AiCopilotService.php`):**
  - **NL Audit Explorer (`PROP-AI-01`):** menerjemahkan pertanyaan bahasa alami menjadi parameter filter allowlist (read-only) untuk `UnifiedAuditExplorer` — tidak pernah mengeksekusi SQL bebas atau mutasi database/IAM.
  - **Form Schema Draft Copilot (`PROP-AI-02`):** menghasilkan draf JSON skema `DynamicForms` untuk ditinjau manusia (*human-in-the-loop*) — tidak pernah mempublikasikan form secara otonom.
  - **Docs Knowledge Copilot (`PROP-AI-02`):** pencarian terindeks pada dokumentasi `docs/`.
  - **Token Budget Governance:** pembatasan kuota token harian per pengguna tercatat di `app/Extensions/AiAssistant/Models/AiAssistantLog.php`.
- **Pluggable Providers (`app/Extensions/AiAssistant/Contracts/AiProviderContract.php`):**
  - `app/Extensions/AiAssistant/Providers/LocalHeuristicAiProvider.php` (deterministik lokal, 0 panggilan jaringan keluar).
  - `app/Extensions/AiAssistant/Providers/HttpCompatibleAiProvider.php` (OpenAI-compatible endpoint dengan `UrlSafetyValidator` SSRF guard).
- **Policy & UI:** `app/Policies/AiAssistantPolicy.php` (`ai.assistant.use`), `app/Livewire/Extensions/AiAssistant/AiCopilotWorkbench.php` (`GET /system/ai-assistant`).

---

## 3. Pengujian
- `tests/Feature/Stage5/Step9AiAssistantExtensionTest.php` — memverifikasi default opt-in mati (404), redaksi PII (`0` data PII bocor ke provider), mode read-only (audit filter, draf form, pencarian docs), dan penegakan batas anggaran token harian.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Core Audit Ledger](../core-audit-ledger/README.md)
- [Product Evolution Roadmap](../../roadmap/product-roadmap.md)
