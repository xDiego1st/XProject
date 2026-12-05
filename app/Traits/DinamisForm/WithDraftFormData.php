<?php

namespace App\Traits\DinamisForm;

use Illuminate\Support\Facades\Cache;

trait WithDraftFormData
{
    /*
     * ===============================================================
     *  DRAFT KEY — Unique per user + survey slug
     *  Format: survey_draft_{userId}_{slug}
     * ===============================================================
     */
    protected function draftKey(): string
    {
        $userId = auth()->id() ?? 'guest';
        $slug = $this->slug ?? 'default';

        return "survey_draft_{$userId}_{$slug}";
    }

    /*
     * ===============================================================
     *  SAVE DRAFT
     *  Simpan seluruh formdata ke cache (Redis).
     *  Dipanggil setiap kali formdata berubah:
     *  - via updated() hook (customUpdatedTrigger)
     *  - via addRepeaterRow, removeRepeaterRow, dll
     *  - via executeFieldAction
     * ===============================================================
     */
    public function saveDraft(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        Cache::put($this->draftKey(), [
            'formData' => $this->formdata,
            'updated_at' => now()->toISOString(),
        ], now()->addDays(7));
    }

    /*
     * ===============================================================
     *  LOAD DRAFT
     *  Restore formdata dari cache.
     *  Menggunakan deep merge: draft sebagai prioritas,
     *  tapi formdata yang sudah di-init oleh schema sebagai fallback.
     *  Ini memastikan:
     *  - Field baru dari schema tetap ada
     *  - Nested JSON (repeatable sections/rows) utuh
     *  - Index tidak hilang
     * ===============================================================
     */
    public function loadDraft(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $draft = Cache::get($this->draftKey());

        if (! $draft || ! is_array($draft) || empty($draft['formData'])) {
            return;
        }

        // Deep merge: draft values sebagai prioritas,
        // schema-initialized formdata sebagai struktur base
        $this->formdata = $this->deepMergeDraft(
            $this->formdata,
            $draft['formData']
        );
    }

    /*
     * ===============================================================
     *  DEEP MERGE DRAFT
     *  Menggabungkan draft ke formdata yang sudah ada:
     *  - Indexed array (list): gunakan draft utuh
     *    → untuk repeatable sections, jumlah row bisa berubah
     *  - Associative array: recursive merge
     *    → field baru dari schema tetap ada
     *  - Scalar: gunakan draft value
     * ===============================================================
     */
    protected function deepMergeDraft(array $schema, array $draft): array
    {
        $result = $schema;

        foreach ($draft as $key => $value) {
            if (is_array($value) && isset($result[$key]) && is_array($result[$key])) {
                // Indexed array (list) → gunakan draft utuh
                // Contoh: pendataan_kartu_keluarga[0], [1], ...
                if (array_is_list($value)) {
                    $result[$key] = $value;
                } else {
                    // Associative array → recursive merge
                    $result[$key] = $this->deepMergeDraft($result[$key], $value);
                }
            } else {
                // Scalar value atau key hanya ada di draft → gunakan draft
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /*
     * ===============================================================
     *  CLEAR DRAFT
     *  Hapus draft setelah submit berhasil.
     * ===============================================================
     */
    public function clearDraft(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        Cache::forget($this->draftKey());
    }

    public function resetDraftAndReload(): void
    {
        $this->clearDraft();
        $this->redirect(request()->header('Referer') ?? url()->previous());
    }

    /*
     * ===============================================================
     *  HAS DRAFT
     *  Cek apakah ada draft tersimpan untuk user + slug ini.
     * ===============================================================
     */
    public function hasDraft(): bool
    {
        return Cache::has($this->draftKey());
    }

    /*
     * ===============================================================
     *  DRAFT UPDATED AT
     *  Return timestamp terakhir draft disimpan.
     * ===============================================================
     */
    public function draftUpdatedAt(): ?string
    {
        $draft = Cache::get($this->draftKey());

        return $draft['updated_at'] ?? null;
    }
}
