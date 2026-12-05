<?php

namespace App\Services\DinamisForm;

use Faker\Factory as FakerFactory;
use Faker\Generator as FakerGenerator;
use Illuminate\Support\Str;

class DynamicFormAutoFillService
{
    /**
     * Bounding box koordinat default aplikasi
     */
    const DEFAULT_LAT = -6.2088;

    const DEFAULT_LNG = 106.8456;

    /**
     * Maksimum kedalaman rekursi untuk mencegah circular loops
     */
    const MAX_RECURSION_DEPTH = 10;

    /**
     * Cek apakah lingkungan diizinkan (Hanya Local dan Testing)
     */
    public static function isAllowed(): bool
    {
        $env = config('app.env') ?: app()->environment();

        return in_array($env, ['local', 'testing']);
    }

    /**
     * Dapatkan instance Faker Indonesia
     */
    public static function getFaker(): FakerGenerator
    {
        $locale = config('dinamis-form.autofill.faker_locale', 'id_ID');

        return FakerFactory::create($locale);
    }

    /**
     * Alias untuk generateValueForField
     */
    public static function generateFieldValue(
        string $fieldName,
        array $fieldDetail,
        FakerGenerator $faker,
        array $rules = [],
        array $currentFormData = [],
        string $sectionSlug = ''
    ): mixed {
        return static::generateValueForField($fieldName, $fieldDetail, $faker, $rules, $currentFormData, $sectionSlug);
    }

    /**
     * Pembangkitan nilai dummy cerdas berdasarkan metadata field
     */
    public static function generateValueForField(
        string $fieldName,
        array $fieldDetail,
        FakerGenerator $faker,
        array $rules = [],
        array $currentFormData = [],
        string $sectionSlug = ''
    ): mixed {
        // 0. Skip layout blocks
        $type = $fieldDetail['type'] ?? $fieldDetail['input_type'] ?? 'text';
        if (in_array($type, ['heading', 'description_block'], true)) {
            return null;
        }

        // 0b. Cek konfigurasi eksplisit dari seeder / schema builder (layout_config.autofill)
        $autofillConfig = $fieldDetail['layout_config']['autofill'] ?? ($fieldDetail['autofill'] ?? []);
        if (isset($autofillConfig['default'])) {
            return $autofillConfig['default'];
        }

        $key = Str::lower($fieldName);
        $label = $fieldDetail['label'] ?? $fieldDetail['input_name'] ?? $fieldName;
        $parsedRules = DynamicFormRuleParser::parse($rules);

        // 1. SELECT / SELECT2 / RADIO
        if (in_array($type, ['select', 'select2', 'radio', 'radio_inline'], true)) {
            $options = self::extractOptions($fieldDetail, $currentFormData, $sectionSlug, $fieldName);
            if (! empty($options)) {
                // A. Prioritaskan nilai preferred dari seeder jika dideklarasikan
                if (! empty($autofillConfig['preferred_value'])) {
                    $preferred = $autofillConfig['preferred_value'];
                    foreach ($options as $opt) {
                        $val = is_array($opt) ? ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '') : $opt;
                        if ((string) $val === (string) $preferred) {
                            return $val;
                        }
                    }
                }

                // B. Analisis Afirmasi Cerdas berbasis Kamus Konfigurasi (Smart Consent Resolver)
                $affirmativeKeywords = config('dinamis-form.autofill.affirmative_keywords', [
                    'ya',
                    'yes',
                    'setuju',
                    'agree',
                    'bersedia',
                    'ada',
                    'aktif',
                    'active',
                    'sendiri',
                    'milik sendiri',
                ]);
                foreach ($options as $opt) {
                    $val = is_array($opt) ? ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '') : $opt;
                    $valLower = trim(Str::lower((string) $val));
                    foreach ($affirmativeKeywords as $kw) {
                        $kwLower = trim(Str::lower($kw));
                        if (strlen($kwLower) <= 3) {
                            if ($valLower === $kwLower || preg_match('/\b'.preg_quote($kwLower, '/').'\b/iu', $valLower)) {
                                return $val;
                            }
                        } else {
                            if (Str::contains($valLower, $kwLower)) {
                                return $val;
                            }
                        }
                    }
                }

                $picked = $options[array_rand($options)];

                return is_array($picked) ? ($picked['value'] ?? $picked['id'] ?? $picked['label'] ?? '') : $picked;
            }

            return 'Pilihan Utama';
        }

        // 2. CHECKBOX / MULTI_SELECT / SELECT2_MULTIPLE
        if (in_array($type, ['checkbox', 'multi_select', 'select2_multiple'], true)) {
            $options = self::extractOptions($fieldDetail, $currentFormData, $sectionSlug, $fieldName);
            if (! empty($options)) {
                $count = min(count($options), 2);
                $keys = (array) array_rand($options, $count);
                $values = [];
                foreach ($keys as $k) {
                    $opt = $options[$k];
                    $values[] = is_array($opt) ? ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '') : $opt;
                }

                return $values;
            }

            return ['Opsi 1'];
        }

        // 3. TOGGLE / CHECKBOX SINGLE / BOOLEAN / ACCEPTED RULE
        if (in_array($type, ['toggle', 'checkbox_single', 'boolean', 'switch'], true) || $parsedRules['is_accepted'] || $parsedRules['is_boolean']) {
            return true;
        }

        // 4. MAP / GPS KOORDINAT (Mengambil konfigurasi default coordinates dari config)
        if (in_array($type, ['coordinate', 'map', 'map_v2', 'map_picker', 'map_picker_v2'], true) || Str::contains($key, ['koordinat', 'titik_lokasi', 'gps_coordinate', 'share_location'])) {
            $baseLat = config('dinamis-form.autofill.default_coordinates.latitude', self::DEFAULT_LAT);
            $baseLng = config('dinamis-form.autofill.default_coordinates.longitude', self::DEFAULT_LNG);
            $lat = round($baseLat + (mt_rand(-300, 300) / 10000), 6);
            $lng = round($baseLng + (mt_rand(-300, 300) / 10000), 6);

            return "{$lat}, {$lng}";
        }

        // 5. ATURAN DIGITS EKSPLISIT
        if ($parsedRules['digits'] !== null && $parsedRules['digits'] > 0) {
            $len = $parsedRules['digits'];
            if ($len === 16) {
                $prefix = (string) mt_rand(1000, 9999);
                $mid = str_pad((string) mt_rand(1, 99), 2, '0', STR_PAD_LEFT);
                $datePart = $faker->dateTimeBetween('-50 years', '-20 years')->format('dmy');
                $random4 = str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

                return $prefix.$mid.$datePart.$random4;
            }
            if ($len === 3) {
                return str_pad((string) mt_rand(1, 25), 3, '0', STR_PAD_LEFT);
            }

            return (string) mt_rand((int) pow(10, $len - 1), (int) pow(10, $len) - 1);
        }

        // 6. FILE / CAMERA / PHOTO / IMAGE / DOKUMEN / SIGNATURE
        if (in_array($type, ['file', 'camera', 'photo', 'image', 'dokumen', 'signature'], true) ||
                Str::contains($key, ['foto_', 'file_', 'dokumen_', 'lampiran_', 'surat_', 'bukti_'])) {
            $resolved = DynamicFormDummyMediaService::getOrGenerateDummyForField($key, $type, $rules, $fieldDetail);

            if ($resolved['is_image']) {
                return $resolved['base64'] ?? $resolved['filename'];
            }

            return $resolved['filename'];
        }

        // 7. ATURAN IN (Whitelist opsi langsung dari validation rule)
        if (! empty($parsedRules['in_options'])) {
            return $parsedRules['in_options'][array_rand($parsedRules['in_options'])];
        }

        // 7. IDENTIFIER 16 DIGIT (Fallback berbasis nama field jika tidak ada digits)
        if (Str::contains($key, ['nik', 'no_ktp', 'nomor_ktp', 'nomor_induk', 'no_kk', 'nomor_kk', 'kartu_keluarga'])) {
            $prefix = (string) mt_rand(1000, 9999);
            $mid = str_pad((string) mt_rand(1, 99), 2, '0', STR_PAD_LEFT);
            $datePart = $faker->dateTimeBetween('-50 years', '-20 years')->format('dmy');
            $random4 = str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

            return $prefix.$mid.$datePart.$random4;
        }

        // 8. SHORT NUMERIC CODE (3 Digit zero-padded)
        if ($key === 'rt' || Str::endsWith($key, ['_rt', '.rt']) || $key === 'rw' || Str::endsWith($key, ['_rw', '.rw'])) {
            return str_pad((string) mt_rand(1, 25), 3, '0', STR_PAD_LEFT);
        }

        // 9. NOMOR TELEPON
        if ($type === 'phone' || Str::contains($key, ['no_wa', 'whatsapp', 'telepon', 'phone', 'telp', 'hp', 'kontak'])) {
            $prefixes = ['0812', '0813', '0821', '0822', '0852', '0853'];
            $prefix = $prefixes[array_rand($prefixes)];

            return $prefix.mt_rand(10000000, 99999999);
        }

        // 10. EMAIL & URL
        if ($type === 'email' || $parsedRules['is_email'] || Str::contains($key, ['email', 'surel'])) {
            return 'user.'.Str::slug($faker->firstName(), '').mt_rand(10, 99).'@example.test';
        }
        if ($type === 'url' || $parsedRules['is_url']) {
            return 'https://example.test/'.Str::slug($key, '-');
        }

        // 11. PASSWORD
        if ($type === 'password' || Str::contains($key, ['password', 'sandi'])) {
            return 'Password#2026';
        }

        // 12. TANGGAL / WAKTU (Mendukung date constraint past/future)
        if ($type === 'date' || Str::contains($key, ['tanggal', 'tgl_'])) {
            if ($parsedRules['date_constraint'] === 'past') {
                return now()->subDays(mt_rand(30, 720))->format('Y-m-d');
            }
            if ($parsedRules['date_constraint'] === 'future') {
                return now()->addDays(mt_rand(1, 7))->format('Y-m-d');
            }

            return now()->addDays(mt_rand(1, 5))->format('Y-m-d');
        }
        if ($type === 'time' || Str::contains($key, ['jam', 'pukul', 'waktu'])) {
            $hours = ['08:30', '09:00', '10:00', '11:00', '13:30', '14:00', '15:00'];

            return $hours[array_rand($hours)];
        }
        if (in_array($type, ['datetime', 'datetime-local'], true)) {
            return now()->addDays(1)->setTime(9, 0)->format('Y-m-d\TH:i');
        }

        // 13. NUMBER / NUMERIK (Mendukung seeder range & parsed min/max rules)
        if ($type === 'number' || $parsedRules['is_numeric'] || Str::contains($key, ['jumlah_', 'kapasitas', 'luas', 'lantai', 'jarak', 'qty'])) {
            // A. Gunakan range dari seeder jika ada
            if (! empty($autofillConfig['range']) && is_array($autofillConfig['range']) && count($autofillConfig['range']) === 2) {
                return (string) mt_rand($autofillConfig['range'][0], $autofillConfig['range'][1]);
            }

            // B. Gunakan batasan dari Laravel Rules (min:A|max:B)
            if ($parsedRules['min'] !== null || $parsedRules['max'] !== null) {
                $min = (int) ($parsedRules['min'] ?? 1);
                $max = (int) ($parsedRules['max'] ?? ($min + 4));

                return (string) mt_rand(min($min, $max), max($min, $max));
            }

            return (string) mt_rand(1, 10);
        }

        // 13. NAMA LENGKAP / PEMOHON
        if (Str::contains($key, ['nama_pemohon', 'nama_pelanggan', 'nama_lengkap', 'nama_pemilik', 'nama_pj']) || $key === 'nama' || $key === 'name') {
            return $faker->name();
        }

        // 14. ALAMAT JALAN & LOKASI
        if (Str::contains($key, ['alamat', 'lokasi', 'patokan', 'jalan'])) {
            $street = $faker->streetName();

            return "Jl. {$street} No. ".mt_rand(1, 80);
        }

        // 15. DESKRIPSI / KETERANGAN / CATATAN
        if ($type === 'textarea' || Str::contains($key, ['catatan', 'keterangan', 'keluhan', 'detail_kebutuhan', 'deskripsi'])) {
            return 'Contoh isian teks panjang untuk pengujian formulir dinamis.';
        }

        // 16. OPTIONAL LOOKUP PROVIDER (jika dikonfigurasi di aplikasi turunan)
        $lookupProvider = config('dinamis-form.autofill.lookup_provider');
        if ($lookupProvider && class_exists($lookupProvider) && method_exists($lookupProvider, 'resolveSampleForField')) {
            $resolved = $lookupProvider::resolveSampleForField($key, $fieldDetail);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        // Default Fallback
        return 'Contoh '.Str::of($label)->replace('_', ' ')->title();
    }

    /**
     * Ekstrak opsi dari field detail (array, comma-separated string, grouped/nested options dsb.)
     */
    public static function extractOptions(
        array $fieldDetail,
        array $currentFormData = [],
        string $sectionSlug = '',
        string $fieldName = ''
    ): array {
        // 1. Ambil opsi mentah dari data_select atau options
        $rawOptions = $fieldDetail['data_select'] ?? ($fieldDetail['options'] ?? null);

        if (empty($rawOptions)) {
            return [];
        }

        // 2. String format (koma)
        if (is_string($rawOptions)) {
            $parts = explode(',', $rawOptions);
            $mapped = [];
            foreach ($parts as $p) {
                $trimmed = trim($p);
                if ($trimmed !== '') {
                    $mapped[] = ['value' => $trimmed, 'label' => $trimmed];
                }
            }

            return $mapped;
        }

        if (! is_array($rawOptions)) {
            return [];
        }

        // 3. Deteksi apakah opsi berupa associative dictionary / opsi bersarang yang tergantung field lain
        $firstKey = array_key_first($rawOptions);
        $isNested = is_string($firstKey) && ! is_numeric($firstKey);

        if ($isNested) {
            $dependsOn = $fieldDetail['depends_on'] ?? null;
            $parentVal = null;

            // A. Cari parent value via depends_on path
            if (! empty($dependsOn)) {
                $parentVal = data_get($currentFormData, $dependsOn)
                    ?? data_get($currentFormData, "{$sectionSlug}.{$dependsOn}");

                if ($parentVal === null) {
                    $parts = explode('.', $dependsOn);
                    $depField = end($parts);
                    $parentVal = data_get($currentFormData, "{$sectionSlug}.{$depField}")
                        ?? data_get($currentFormData, $depField);
                }
            }

            // B. Cari nilai pada sibling seksi jika belum ditemukan
            if ($parentVal === null && ! empty($sectionSlug) && isset($currentFormData[$sectionSlug]) && is_array($currentFormData[$sectionSlug])) {
                $validCategories = array_keys($rawOptions);
                foreach ($currentFormData[$sectionSlug] as $sKey => $sVal) {
                    if ($sKey !== $fieldName && is_string($sVal) && in_array($sVal, $validCategories, true)) {
                        $parentVal = $sVal;
                        break;
                    }
                }
            }

            // C. Jika parent value cocok dengan salah satu kategori opsi bersarang
            if ($parentVal !== null && isset($rawOptions[$parentVal]) && is_array($rawOptions[$parentVal])) {
                return $rawOptions[$parentVal];
            }

            // D. Fallback: jika parent value belum terisi, pilih salah satu kategori agar opsi tidak kosong
            $firstCategory = reset($rawOptions);
            if (is_array($firstCategory)) {
                return $firstCategory;
            }
        }

        return $rawOptions;
    }

    /**
     * Mengisi satu seksi secara menyeluruh termasuk seluruh child & repeater bertingkat
     */
    public static function fillSection(
        string $sectionName,
        array $sectionData,
        array $fieldDetails,
        array $currentFormData,
        FakerGenerator $faker,
        array $lockedFields = [],
        int $depth = 1
    ): array {
        if ($depth > self::MAX_RECURSION_DEPTH) {
            return $currentFormData;
        }

        $sectionSlug = Str::snake($sectionName);
        $isRepeatable = (bool) ($sectionData['repeatable'] ?? $sectionData['is_repeatable'] ?? false);
        $fields = $sectionData['fields'] ?? [];

        // Inisialisasi struktur seksi di formdata jika belum ada
        if (! isset($currentFormData[$sectionSlug])) {
            $currentFormData[$sectionSlug] = $isRepeatable ? [[]] : [];
        }

        // REPEATABLE SECTION: formdata[sectionSlug][i][fieldKey]
        if ($isRepeatable) {
            $rows = is_array($currentFormData[$sectionSlug]) && count($currentFormData[$sectionSlug]) > 0
                ? $currentFormData[$sectionSlug]
                : [[]];

            foreach ($rows as $i => $row) {
                foreach ($fields as $fieldKey => $rules) {
                    if (in_array($fieldKey, $lockedFields, true)) {
                        continue;
                    }

                    $detail = $fieldDetails[$fieldKey] ?? ['type' => 'text', 'label' => $fieldKey];
                    $type = $detail['type'] ?? 'text';

                    $isRepeater = in_array($type, ['json', 'repeater', 'nested_repeater', 'table_repeater']) ||
                        ! empty($detail['children']) ||
                        ! empty($detail['sub_fields']) ||
                        ! empty($detail['subfields']);

                    // Cek jika field adalah JSON / REPEATER BERTINGKAT
                    if ($isRepeater) {
                        $existingChildRows = data_get($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}", []);
                        $filledChildRows = self::fillNestedRepeaterRows(
                            $detail,
                            $existingChildRows,
                            $faker,
                            $lockedFields,
                            $depth + 1
                        );
                        data_set($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}", $filledChildRows);
                    } else {
                        // Leaf Field
                        $existingVal = data_get($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}");
                        if ($existingVal === null || $existingVal === '' || $existingVal === []) {
                            $rowFormData = data_get($currentFormData, "{$sectionSlug}.{$i}", []);
                            $val = self::generateValueForField($fieldKey, $detail, $faker, (array) $rules, $rowFormData, "{$sectionSlug}.{$i}");
                            if ($val !== null) {
                                data_set($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}", $val);
                            }
                        }
                    }
                }
            }

            // PASS 2 (Repeatable): Sinkronisasi nilai opsi dependen terhadap pilihan parent final
            $rows = is_array($currentFormData[$sectionSlug]) ? $currentFormData[$sectionSlug] : [];
            foreach ($rows as $i => $row) {
                foreach ($fields as $fieldKey => $rules) {
                    if (in_array($fieldKey, $lockedFields, true)) {
                        continue;
                    }
                    $detail = $fieldDetails[$fieldKey] ?? [];
                    $type = $detail['type'] ?? 'text';
                    if (! in_array($type, ['select', 'select2'], true)) {
                        continue;
                    }
                    $rawOptions = $detail['data_select'] ?? ($detail['options'] ?? null);
                    $isNested = is_array($rawOptions) && is_string(array_key_first($rawOptions));
                    if ($isNested || ! empty($detail['depends_on'])) {
                        $rowFormData = data_get($currentFormData, "{$sectionSlug}.{$i}", []);
                        $validOptions = self::extractOptions($detail, $rowFormData, "{$sectionSlug}.{$i}", $fieldKey);
                        if (! empty($validOptions)) {
                            $currentVal = data_get($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}");
                            $isValid = false;
                            foreach ($validOptions as $opt) {
                                $v = is_array($opt) ? ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '') : $opt;
                                if ((string) $v === (string) $currentVal && $currentVal !== '' && $currentVal !== null) {
                                    $isValid = true;
                                    break;
                                }
                            }
                            if (! $isValid) {
                                $newVal = self::generateValueForField($fieldKey, $detail, $faker, (array) $rules, $rowFormData, "{$sectionSlug}.{$i}");
                                data_set($currentFormData, "{$sectionSlug}.{$i}.{$fieldKey}", $newVal);
                            }
                        }
                    }
                }
            }
        }
        // NON-REPEATABLE SECTION: formdata[sectionSlug][fieldKey]
        else {
            foreach ($fields as $fieldKey => $rules) {
                if (in_array($fieldKey, $lockedFields, true)) {
                    continue;
                }

                $detail = $fieldDetails[$fieldKey] ?? ['type' => 'text', 'label' => $fieldKey];
                $type = $detail['type'] ?? 'text';

                $isRepeater = in_array($type, ['json', 'repeater', 'nested_repeater', 'table_repeater']) ||
                    ! empty($detail['children']) ||
                    ! empty($detail['sub_fields']) ||
                    ! empty($detail['subfields']);

                // Cek jika field adalah JSON / REPEATER BERTINGKAT
                if ($isRepeater) {
                    $existingChildRows = data_get($currentFormData, "{$sectionSlug}.{$fieldKey}", []);
                    $filledChildRows = self::fillNestedRepeaterRows(
                        $detail,
                        $existingChildRows,
                        $faker,
                        $lockedFields,
                        $depth + 1
                    );
                    data_set($currentFormData, "{$sectionSlug}.{$fieldKey}", $filledChildRows);
                } else {
                    // Leaf Field
                    $existingVal = data_get($currentFormData, "{$sectionSlug}.{$fieldKey}");
                    if ($existingVal === null || $existingVal === '' || $existingVal === []) {
                        $val = self::generateValueForField($fieldKey, $detail, $faker, (array) $rules, $currentFormData, $sectionSlug);
                        if ($val !== null) {
                            data_set($currentFormData, "{$sectionSlug}.{$fieldKey}", $val);
                        }
                    }
                }
            }

            // PASS 2 (Non-Repeatable): Sinkronisasi nilai opsi dependen terhadap pilihan parent final
            foreach ($fields as $fieldKey => $rules) {
                if (in_array($fieldKey, $lockedFields, true)) {
                    continue;
                }
                $detail = $fieldDetails[$fieldKey] ?? [];
                $type = $detail['type'] ?? 'text';
                if (! in_array($type, ['select', 'select2'], true)) {
                    continue;
                }
                $rawOptions = $detail['data_select'] ?? ($detail['options'] ?? null);
                $isNested = is_array($rawOptions) && is_string(array_key_first($rawOptions));
                if ($isNested || ! empty($detail['depends_on'])) {
                    $validOptions = self::extractOptions($detail, $currentFormData, $sectionSlug, $fieldKey);
                    if (! empty($validOptions)) {
                        $currentVal = data_get($currentFormData, "{$sectionSlug}.{$fieldKey}");
                        $isValid = false;
                        foreach ($validOptions as $opt) {
                            $v = is_array($opt) ? ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '') : $opt;
                            if ((string) $v === (string) $currentVal && $currentVal !== '' && $currentVal !== null) {
                                $isValid = true;
                                break;
                            }
                        }
                        if (! $isValid) {
                            $newVal = self::generateValueForField($fieldKey, $detail, $faker, (array) $rules, $currentFormData, $sectionSlug);
                            data_set($currentFormData, "{$sectionSlug}.{$fieldKey}", $newVal);
                        }
                    }
                }
            }
        }

        return $currentFormData;
    }

    /**
     * Mengisi deretan baris repeater bertingkat secara rekursif (Level 1, 2, 3.. N)
     */
    public static function fillNestedRepeaterRows(
        array $repeaterFieldDetail,
        mixed $existingRows,
        FakerGenerator $faker,
        array $lockedFields = [],
        int $depth = 1
    ): array {
        if ($depth > self::MAX_RECURSION_DEPTH) {
            return is_array($existingRows) ? $existingRows : [];
        }

        $children = $repeaterFieldDetail['children'] ?? (
            $repeaterFieldDetail['sub_fields'] ?? (
                $repeaterFieldDetail['subfields'] ?? []
            )
        );

        if (empty($children)) {
            return is_array($existingRows) && count($existingRows) > 0 ? $existingRows : [[]];
        }

        // Pastikan ada minimal 1 baris
        $rows = is_array($existingRows) && count($existingRows) > 0 ? $existingRows : [[]];

        foreach ($rows as $rowIndex => $rowData) {
            foreach ($children as $childKey => $childConfig) {
                $childDetail = is_array($childConfig) ? $childConfig : (array) $childConfig;
                $childType = $childDetail['type'] ?? 'text';

                $isChildRepeater = in_array($childType, ['json', 'repeater', 'nested_repeater', 'table_repeater']) ||
                    ! empty($childDetail['children']) ||
                    ! empty($childDetail['sub_fields']) ||
                    ! empty($childDetail['subfields']);

                // REKURSI: Jika anak dari repeater adalah repeater lagi (Nested-Nested-Nested)
                if ($isChildRepeater) {
                    $existingNestedRows = $rowData[$childKey] ?? [];
                    $filledNestedRows = self::fillNestedRepeaterRows(
                        $childDetail,
                        $existingNestedRows,
                        $faker,
                        $lockedFields,
                        $depth + 1
                    );
                    $rows[$rowIndex][$childKey] = $filledNestedRows;
                } else {
                    // Leaf subfield
                    $currentSubVal = $rowData[$childKey] ?? null;
                    if ($currentSubVal === null || $currentSubVal === '' || $currentSubVal === []) {
                        $subRules = (array) ($childDetail['rules'] ?? []);
                        $val = self::generateValueForField($childKey, $childDetail, $faker, $subRules);
                        if ($val !== null) {
                            $rows[$rowIndex][$childKey] = $val;
                        }
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Mengisi seluruh seksi di formulir sekaligus (All Sections)
     */
    public static function fillAllSections(
        array $fields,
        array $fieldDetails,
        array $currentFormData,
        FakerGenerator $faker,
        array $lockedFields = []
    ): array {
        foreach ($fields as $sectionName => $sectionData) {
            $currentFormData = self::fillSection(
                $sectionName,
                $sectionData,
                $fieldDetails,
                $currentFormData,
                $faker,
                $lockedFields,
                1
            );
        }

        return $currentFormData;
    }

    /**
     * Mengisi formulir Booking Layanan Publik (Booking/Index)
     */
    public static function fillPublicBooking(
        array $selectedServiceSchema,
        array $currentFormData,
        FakerGenerator $faker
    ): array {
        foreach ($selectedServiceSchema as $fieldObj) {
            $field = is_array($fieldObj) ? $fieldObj : (array) $fieldObj;
            $name = $field['name'] ?? null;
            if (! $name) {
                continue;
            }

            $currentVal = $currentFormData[$name] ?? null;
            if ($currentVal === null || $currentVal === '' || $currentVal === []) {
                $fieldRules = $field['rules'] ?? [];
                $val = self::generateValueForField($name, $field, $faker, is_array($fieldRules) ? $fieldRules : explode('|', (string) $fieldRules));
                if ($val !== null) {
                    $currentFormData[$name] = $val;
                }
            }
        }

        return $currentFormData;
    }
}
