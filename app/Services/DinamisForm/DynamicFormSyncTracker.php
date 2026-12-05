<?php

namespace App\Services\DinamisForm;

use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;

class DynamicFormSyncTracker
{
    /**
     * Menandakan apakah pembersihan field/section usang harus dijalankan otomatis.
     */
    public static bool $shouldPrune = true;

    /**
     * Riwayat field yang baru saja dibersihkan (pruned) per formId.
     *
     * @var array<int, array<int, array{id: int, field_key: string, input_name: string}>>
     */
    public static array $lastPrunedFields = [];

    /**
     * Riwayat section yang baru saja dibersihkan (pruned) per formId.
     *
     * @var array<int, array<int, array{id: int, title: string}>>
     */
    public static array $lastPrunedSections = [];

    /**
     * Tracked field IDs keyed by form ID.
     *
     * @var array<int, array<int>>
     */
    public static array $trackedFieldIds = [];

    /**
     * Tracked section IDs keyed by form ID.
     *
     * @var array<int, array<int>>
     */
    public static array $trackedSectionIds = [];

    /**
     * Reset tracker.
     */
    public static function reset(?int $formId = null): void
    {
        if ($formId !== null) {
            unset(
                static::$trackedFieldIds[$formId],
                static::$trackedSectionIds[$formId],
                static::$lastPrunedFields[$formId],
                static::$lastPrunedSections[$formId]
            );
        } else {
            static::$trackedFieldIds = [];
            static::$trackedSectionIds = [];
            static::$lastPrunedFields = [];
            static::$lastPrunedSections = [];
        }
    }

    /**
     * Catat ID field yang aktif di-seed.
     */
    public static function trackFieldId(int $formId, int $fieldId): void
    {
        if (! in_array($fieldId, static::$trackedFieldIds[$formId] ?? [], true)) {
            static::$trackedFieldIds[$formId][] = $fieldId;
        }
    }

    /**
     * Catat ID section yang aktif di-seed.
     */
    public static function trackSectionId(int $formId, int $sectionId): void
    {
        if (! in_array($sectionId, static::$trackedSectionIds[$formId] ?? [], true)) {
            static::$trackedSectionIds[$formId][] = $sectionId;
        }
    }

    /**
     * Ambil field IDs yang tercatat.
     */
    public static function getTrackedFieldIds(?int $formId = null): array
    {
        if ($formId !== null) {
            return static::$trackedFieldIds[$formId] ?? [];
        }

        return static::$trackedFieldIds;
    }

    /**
     * Ambil section IDs yang tercatat.
     */
    public static function getTrackedSectionIds(?int $formId = null): array
    {
        if ($formId !== null) {
            return static::$trackedSectionIds[$formId] ?? [];
        }

        return static::$trackedSectionIds;
    }

    /**
     * Hapus field-field lama yang ada di database untuk formulir ini namun tidak lagi terdapat pada seeder.
     *
     * @return array Array berisi list field yang dihapus: [['id' => int, 'field_key' => string, 'input_name' => string]]
     */
    public static function pruneOrphanedFieldsForForm(int $formId): array
    {
        $trackedFieldIds = static::$trackedFieldIds[$formId] ?? [];
        $sectionIds = FormSection::where('form_id', $formId)->pluck('id')->toArray();

        if (empty($sectionIds)) {
            static::$lastPrunedFields[$formId] = [];

            return [];
        }

        // Ambil semua field hierarchy untuk section-section ini
        $currentParentIds = FormField::whereIn('form_section_id', $sectionIds)->pluck('id')->toArray();
        $allFieldIds = $currentParentIds;

        while (! empty($currentParentIds)) {
            $childIds = FormField::whereIn('parent_field_id', $currentParentIds)->pluck('id')->toArray();
            if (empty($childIds)) {
                break;
            }
            $allFieldIds = array_merge($allFieldIds, $childIds);
            $currentParentIds = $childIds;
        }

        $allFieldIds = array_unique($allFieldIds);
        $orphanedIds = array_values(array_diff($allFieldIds, $trackedFieldIds));

        if (empty($orphanedIds)) {
            static::$lastPrunedFields[$formId] = [];

            return [];
        }

        $orphanedDetails = FormField::whereIn('id', $orphanedIds)
            ->get(['id', 'field_key', 'input_name', 'parent_field_id', 'form_section_id'])
            ->toArray();

        // Hapus child fields terlebih dahulu kemudian parent
        FormField::whereIn('id', $orphanedIds)->whereNotNull('parent_field_id')->delete();
        FormField::whereIn('id', $orphanedIds)->delete();

        static::$lastPrunedFields[$formId] = $orphanedDetails;

        return $orphanedDetails;
    }

    /**
     * Hapus section-section lama yang ada di database untuk formulir ini namun tidak lagi terdapat pada seeder.
     *
     * @return array Array berisi list section yang dihapus: [['id' => int, 'title' => string]]
     */
    public static function pruneOrphanedSectionsForForm(int $formId): array
    {
        $trackedSectionIds = static::$trackedSectionIds[$formId] ?? [];

        if (empty($trackedSectionIds)) {
            static::$lastPrunedSections[$formId] = [];

            return [];
        }

        $orphanedSections = FormSection::where('form_id', $formId)
            ->whereNotIn('id', $trackedSectionIds)
            ->get(['id', 'title']);

        if ($orphanedSections->isEmpty()) {
            static::$lastPrunedSections[$formId] = [];

            return [];
        }

        $deletedDetails = $orphanedSections->toArray();
        FormSection::where('form_id', $formId)
            ->whereNotIn('id', $trackedSectionIds)
            ->delete();

        static::$lastPrunedSections[$formId] = $deletedDetails;

        return $deletedDetails;
    }
}
