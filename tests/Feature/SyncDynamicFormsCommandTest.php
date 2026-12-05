<?php

namespace Tests\Feature;

use Database\Seeders\FormSeeder;
use Tests\TestCase;

class SyncDynamicFormsCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new FormSeeder)->run();
    }

    public function test_can_sync_all_dynamic_forms_successfully(): void
    {
        $this
            ->artisan('forms:update')
            ->expectsOutputToContain('Target sinkronisasi: Seluruh formulir dinamis')
            ->expectsOutputToContain('data-warga-pku')
            ->expectsOutputToContain('Sinkronisasi formulir dinamis selesai')
            ->assertSuccessful();
    }

    public function test_can_sync_specific_form_using_form_option(): void
    {
        $this
            ->artisan('forms:sync', ['--form' => 'data-warga-pku'])
            ->expectsOutputToContain('Target sinkronisasi: data-warga-pku')
            ->expectsOutputToContain('Pendataan Terpadu & Formulir Dinamis')
            ->expectsOutputToContain('Sinkronisasi formulir dinamis selesai')
            ->assertSuccessful();
    }

    public function test_fails_gracefully_when_unknown_form_slug_is_provided(): void
    {
        $this
            ->artisan('forms:update', ['--form' => 'form-tidak-ditemukan'])
            ->expectsOutputToContain("Formulir dengan slug 'form-tidak-ditemukan' tidak ditemukan dalam registry!")
            ->expectsOutputToContain('data-warga-pku')
            ->assertFailed();
    }

    public function test_all_command_aliases_work_identically(): void
    {
        $this
            ->artisan('forms:sync', ['--form' => 'data-warga-pku'])
            ->assertSuccessful();

        $this
            ->artisan('forms:refresh', ['--form' => 'data-warga-pku'])
            ->assertSuccessful();

        $this
            ->artisan('dinamis-form:update', ['--form' => 'data-warga-pku'])
            ->assertSuccessful();

        $this
            ->artisan('dinamis-form:sync', ['--form' => 'data-warga-pku'])
            ->assertSuccessful();
    }
}
