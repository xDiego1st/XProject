<?php

namespace Database\Seeders\Concerns;

use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;
use App\Services\DinamisForm\DynamicFormSyncTracker;
use Illuminate\Support\Str;

trait SeedsDinamisForm
{
    /**
     * Menandakan apakah pembersihan field/section usang harus dijalankan otomatis.
     */
    public static bool $shouldPrune = true;

    /**
     * Jalankan pembersihan jika flag aktif.
     */
    public static function pruneIfConfigured(int $formId): void
    {
        if (DynamicFormSyncTracker::$shouldPrune && static::$shouldPrune) {
            static::pruneOrphanedFieldsForForm($formId);
            static::pruneOrphanedSectionsForForm($formId);
        }
    }

    /**
     * Reset tracker.
     */
    public static function resetTracking(?int $formId = null): void
    {
        DynamicFormSyncTracker::reset($formId);
    }

    /**
     * Ambil seluruh ID field yang di-seed pada eksekusi saat ini.
     *
     * @return array<int>|array<int, array<int>>
     */
    public static function getTrackedFieldIds(?int $formId = null): array
    {
        return DynamicFormSyncTracker::getTrackedFieldIds($formId);
    }

    /**
     * Ambil seluruh ID section yang di-seed pada eksekusi saat ini.
     *
     * @return array<int>|array<int, array<int>>
     */
    public static function getTrackedSectionIds(?int $formId = null): array
    {
        return DynamicFormSyncTracker::getTrackedSectionIds($formId);
    }

    /**
     * Catat ID field secara manual jika diperlukan.
     */
    public static function trackFieldId(int $formId, int $fieldId): void
    {
        DynamicFormSyncTracker::trackFieldId($formId, $fieldId);
    }

    /**
     * Catat ID section secara manual jika diperlukan.
     */
    public static function trackSectionId(int $formId, int $sectionId): void
    {
        DynamicFormSyncTracker::trackSectionId($formId, $sectionId);
    }

    /**
     * Helper untuk memasukkan data fields secara hierarkis persis seperti FormSeeder.php
     */
    protected function seedFields(
        array $fields,
        ?int $sectionId = null,
        ?int $parentId = null,
        int $orderStart = 1,
        ?string $sectionSlug = null,
        ?int $formId = null
    ): void {
        $order = $orderStart;

        if ($sectionId) {
            $section = FormSection::find($sectionId);
            if ($section) {
                if (! $sectionSlug) {
                    $sectionSlug = Str::slug($section->title, '_');
                }
                $formId = $formId ?? $section->form_id;
                if ($formId) {
                    DynamicFormSyncTracker::trackSectionId($formId, $sectionId);
                }
            }
        } elseif ($parentId && ! $formId) {
            $parent = FormField::with('section')->find($parentId);
            $formId = $parent?->section?->form_id;
        }

        foreach ($fields as $item) {
            $fieldData = $item['field'];

            $layoutConfig = $fieldData['layout_config'] ?? ['width_percentage' => 50, 'margin_bottom' => 3];
            if (! empty($fieldData['placeholder'])) {
                $layoutConfig['placeholder'] = $fieldData['placeholder'];
            }
            $isReactive = $fieldData['is_reactive'] ?? ($layoutConfig['is_reactive'] ?? false);
            if ($isReactive) {
                $layoutConfig['is_reactive'] = true;
            }

            $maxFiles = $fieldData['max_files'] ?? ($layoutConfig['max_files'] ?? ($fieldData['max_rows'] ?? null));
            if ($maxFiles !== null && is_numeric($maxFiles)) {
                $layoutConfig['max_files'] = (int) $maxFiles;
            }

            $field = FormField::updateOrCreate(
                [
                    'field_key' => $fieldData['field_key'],
                    'form_section_id' => $sectionId,
                    'parent_field_id' => $parentId,
                ],
                [
                    'form_section_id' => $sectionId,
                    'parent_field_id' => $parentId,
                    'input_name' => $fieldData['input_name'],
                    'rules' => $fieldData['rules'] ?? null,
                    'input_type' => $fieldData['input_type'],
                    'field_type' => $fieldData['field_type'] ?? 'string',
                    'input_desc' => $fieldData['input_desc'] ?? null,
                    'placeholder' => $fieldData['placeholder'] ?? null,
                    'is_repeatable' => $fieldData['is_repeatable'] ?? false,
                    'min_rows' => $fieldData['min_rows'] ?? null,
                    'max_rows' => $maxFiles ? (int) $maxFiles : ($fieldData['max_rows'] ?? null),
                    'is_searchable' => $fieldData['is_searchable'] ?? false,
                    'options' => $fieldData['options'] ?? null,
                    'layout_config' => $layoutConfig,
                    'custom_conditions' => $fieldData['custom_conditions'] ?? null,
                    'action_buttons' => $fieldData['action_buttons'] ?? null,
                    'depends_on' => $fieldData['depends_on'] ?? null,
                    'ordering' => $order++,
                ]
            );

            if ($formId) {
                DynamicFormSyncTracker::trackFieldId($formId, $field->id);
            }

            // Rekursif jika ada children sub-fields
            if (! empty($item['children']) && is_array($item['children'])) {
                $this->seedFields(
                    $item['children'],
                    null,
                    $field->id,
                    1,
                    $sectionSlug,
                    $formId
                );
            }
        }
    }

    /**
     * Hapus field-field lama yang ada di database untuk formulir ini namun tidak lagi terdapat pada seeder.
     *
     * @return array Array berisi list field yang dihapus: [['id' => int, 'field_key' => string, 'input_name' => string]]
     */
    public static function pruneOrphanedFieldsForForm(int $formId): array
    {
        return DynamicFormSyncTracker::pruneOrphanedFieldsForForm($formId);
    }

    /**
     * Hapus section-section lama yang ada di database untuk formulir ini namun tidak lagi terdapat pada seeder.
     *
     * @return array Array berisi list section yang dihapus: [['id' => int, 'title' => string]]
     */
    public static function pruneOrphanedSectionsForForm(int $formId): array
    {
        return DynamicFormSyncTracker::pruneOrphanedSectionsForForm($formId);
    }
}
