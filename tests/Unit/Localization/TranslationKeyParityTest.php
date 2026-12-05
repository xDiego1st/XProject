<?php

declare(strict_types=1);

namespace Tests\Unit\Localization;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TranslationKeyParityTest extends TestCase
{
    public function test_id_and_en_php_translation_files_have_identical_nested_keys(): void
    {
        $idFiles = glob(lang_path('id/*.php')) ?: [];
        $enFiles = glob(lang_path('en/*.php')) ?: [];

        $idNames = array_map('basename', $idFiles);
        $enNames = array_map('basename', $enFiles);

        sort($idNames);
        sort($enNames);

        $this->assertSame($enNames, $idNames, 'Indonesian and English lang/ directories must contain identical PHP group files.');

        foreach ($idNames as $filename) {
            $idData = require lang_path("id/{$filename}");
            $enData = require lang_path("en/{$filename}");

            $idFlat = $this->flattenKeys($idData);
            $enFlat = $this->flattenKeys($enData);

            $missingInId = array_values(array_diff($enFlat, $idFlat));
            $missingInEn = array_values(array_diff($idFlat, $enFlat));

            $this->assertSame([], $missingInId, "Keys missing in lang/id/{$filename}: ".implode(', ', $missingInId));
            $this->assertSame([], $missingInEn, "Keys missing in lang/en/{$filename}: ".implode(', ', $missingInEn));
        }
    }

    public function test_id_and_en_json_dictionaries_are_valid_and_have_key_parity(): void
    {
        $idPath = lang_path('id.json');
        $enPath = lang_path('en.json');

        $this->assertFileExists($idPath);
        $this->assertFileExists($enPath);

        $idJson = json_decode((string) file_get_contents($idPath), true, 512, JSON_THROW_ON_ERROR);
        $enJson = json_decode((string) file_get_contents($enPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($idJson);
        $this->assertIsArray($enJson);

        $idKeys = array_keys($idJson);
        $enKeys = array_keys($enJson);

        $this->assertSame([], array_values(array_diff($enKeys, $idKeys)), 'Keys missing in lang/id.json');
        $this->assertSame([], array_values(array_diff($idKeys, $enKeys)), 'Keys missing in lang/en.json');

        foreach ($idJson as $key => $value) {
            $this->assertIsString($value);
            $this->assertNotSame('', trim($value), "Empty Indonesian translation for JSON key [{$key}]");
        }

        foreach ($enJson as $key => $value) {
            $this->assertIsString($value);
            $this->assertNotSame('', trim($value), "Empty English translation for JSON key [{$key}]");
        }
    }

    public function test_laravel_13_validation_rules_never_leak_raw_translation_keys_in_id_or_en(): void
    {
        $previousLocale = App::getLocale();

        try {
            foreach (['id', 'en'] as $locale) {
                App::setLocale($locale);

                $validator = Validator::make(
                    [
                        'email' => '',
                        'code' => 'not-a-ulid',
                        'digits' => '123456',
                    ],
                    [
                        'email' => 'required',
                        'code' => 'ulid',
                        'digits' => 'max_digits:3',
                    ]
                );

                foreach (['email', 'code', 'digits'] as $field) {
                    $message = $validator->errors()->first($field);
                    $this->assertNotSame('', $message);
                    $this->assertStringNotContainsString('validation.', $message, "Raw validation key leaked in locale [{$locale}] for field [{$field}]: {$message}");
                }

                $this->assertStringNotContainsString('validation.', __('validation.current_password'));
                $this->assertStringNotContainsString('validation.', __('validation.enum'));
            }

            App::setLocale('id');
            $this->assertSame('&laquo; Sebelumnya', __('pagination.previous'));
            $this->assertSame('Selanjutnya &raquo;', __('pagination.next'));

            App::setLocale('en');
            $this->assertSame('&laquo; Previous', __('pagination.previous'));
            $this->assertSame('Next &raquo;', __('pagination.next'));
        } finally {
            App::setLocale($previousLocale);
        }
    }

    /**
     * @param  array<string|int, mixed>  $array
     * @return list<string>
     */
    private function flattenKeys(array $array, string $prefix = ''): array
    {
        $keys = [];
        foreach ($array as $k => $v) {
            $full = $prefix === '' ? (string) $k : "{$prefix}.{$k}";
            if (is_array($v) && $v !== []) {
                $keys = array_merge($keys, $this->flattenKeys($v, $full));
            } else {
                $keys[] = $full;
            }
        }

        return $keys;
    }
}
