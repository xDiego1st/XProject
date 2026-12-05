<?php

namespace Tests\Unit\Services;

use App\Models\LetterFormat;
use App\Services\LetterFormat\LetterNumberService;
use Carbon\Carbon;
use Tests\TestCase;

class LetterNumberServiceTest extends TestCase
{
    private LetterNumberService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LetterNumberService;
    }

    public function test_to_roman_month_conversion()
    {
        $this->assertEquals('I', LetterNumberService::toRomanMonth(1));
        $this->assertEquals('II', LetterNumberService::toRomanMonth(2));
        $this->assertEquals('III', LetterNumberService::toRomanMonth(3));
        $this->assertEquals('IV', LetterNumberService::toRomanMonth(4));
        $this->assertEquals('V', LetterNumberService::toRomanMonth(5));
        $this->assertEquals('VI', LetterNumberService::toRomanMonth(6));
        $this->assertEquals('VII', LetterNumberService::toRomanMonth(7));
        $this->assertEquals('VIII', LetterNumberService::toRomanMonth(8));
        $this->assertEquals('IX', LetterNumberService::toRomanMonth(9));
        $this->assertEquals('X', LetterNumberService::toRomanMonth(10));
        $this->assertEquals('XI', LetterNumberService::toRomanMonth(11));
        $this->assertEquals('XII', LetterNumberService::toRomanMonth(12));
    }

    public function test_compile_pattern_replaces_tokens_correctly()
    {
        $format = new LetterFormat([
            'code' => 'SK',
            'pattern' => '{PREFIX}/SK/{ROMAN_MONTH}/{TAHUN}/{SEQ:4}',
            'default_prefix' => 'SETDA',
            'padding_length' => 4,
        ]);

        $date = Carbon::create(2026, 11, 1, 10, 0, 0);
        $compiled = $this->service->compilePattern($format, 42, $date);

        $this->assertEquals('SETDA/SK/XI/2026/0042', $compiled);
    }

    public function test_preview_does_not_increment_counter()
    {
        $format = LetterFormat::updateOrCreate(
            ['code' => 'SK_TEST'],
            [
                'name' => 'Format Standar SK Test',
                'pattern' => '{PREFIX}/SK/{ROMAN_MONTH}/{TAHUN}/{SEQ:4}',
                'default_prefix' => 'SETDA',
                'current_sequence' => 10,
                'padding_length' => 4,
                'reset_frequency' => 'yearly',
                'is_active' => true,
            ]
        );

        $preview = $this->service->preview(
            $format->pattern,
            $format->default_prefix,
            11,
            Carbon::create(2026, 11, 1)
        );

        $this->assertEquals('SETDA/SK/XI/2026/0011', $preview);
        $this->assertEquals(10, $format->fresh()->current_sequence);

        $format->delete();
    }

    public function test_generate_increments_sequence_atomically()
    {
        $format = LetterFormat::updateOrCreate(
            ['code' => 'SPT_TEST'],
            [
                'name' => 'Format Standar SPT Test',
                'pattern' => '{SEQ:3}/SPT/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
                'default_prefix' => 'SETDA',
                'current_sequence' => 5,
                'padding_length' => 3,
                'reset_frequency' => 'never',
                'is_active' => true,
            ]
        );

        $generated = $this->service->generate('SPT_TEST', Carbon::create(2026, 11, 1));
        $this->assertEquals('006/SPT/SETDA/XI/2026', $generated);
        $this->assertEquals(6, $format->fresh()->current_sequence);

        $format->delete();
    }
}
