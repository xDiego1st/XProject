<?php

namespace App\Classes;

interface ImportDefinition
{
    public function startRow(): int;

    public function columnMap(): array;

    public function rules(): array;

    public function model(): string;

    public function label(): string;

    public function preTransform(array $row): array;

    public function transform(array $row): array;

    public function findExisting(array $row): ?object;

    public function diffFields(): array;

    public function fieldLabels(): array;

    public function customValidate(
        array $rows,
        array &$errors
    ): void;

    /** Kolom wilayah yang digunakan untuk deteksi skip (data identik). */
    public function comparableFields(): array;

    /** Generate plain-text password untuk data baru. */
    public function generatePlainPassword(array $row): string;

    /** Bangun detail perubahan field antara row import vs data existing. */
    public function buildChangedFields(array $row, array $existingData): array;
}
