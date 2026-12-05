<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\ImportExport\ImportExportExtension;
use App\Extensions\ImportExport\Models\ImportFile;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Livewire\Extensions\Import\ImportHistoryModal;
use App\Livewire\Extensions\Import\UniversalImportWizard;
use App\Livewire\System\AccessKeyManagement\AccessKeyList;
use App\Livewire\System\LetterFormat\LetterFormatIndex;
use App\Models\LetterFormat;
use App\Models\User;
use App\Services\System\AccessKeyService;
use Database\Seeders\RolesAndPermissionsSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class Phase7BoundaryRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
        Storage::fake('private');
        Storage::fake('public');

        app(ImportExportExtension::class)->boot();
    }

    public function test_streaming_xlsx_writer_escapes_formula_payloads_preceded_by_control_characters(): void
    {
        $setup = StreamingXlsxWriter::forPrivateDisk('exports/control-char-probe.xlsx', 'Security Probe', 'private');
        /** @var StreamingXlsxWriter $writer */
        $writer = $setup['writer'];

        $payloads = [
            "\x00=CMD|' /C calc'!A0",
            "\x0B=1+1",
            "\x1F+1+1",
            "\t=1",
            "\r=1",
            '-2+3',
        ];

        $writer->openSheet(['WriteRow', 'WriteCell']);
        foreach ($payloads as $idx => $payload) {
            $writer->writeRow([$payload, 'ok']);
            $writer->writeCell('B'.($idx + 9), $payload);
        }

        $absPath = $writer->finish();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($absPath) === true);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertIsString($xml);

        $dom = new DOMDocument;
        $this->assertTrue($dom->loadXML($xml));
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        foreach ($payloads as $idx => $payload) {
            $rowNum = $idx + 9;
            $rowCell = $xpath->query("//s:c[@r='A{$rowNum}']/s:is/s:t")->item(0)?->textContent ?? '';
            $explicitCell = $xpath->query("//s:c[@r='B{$rowNum}']/s:is/s:t")->item(0)?->textContent ?? '';

            $this->assertStringStartsWith("'", $rowCell, "writeRow() failed to escape payload index {$idx}");
            $this->assertStringStartsWith("'", $explicitCell, "writeCell() failed to escape payload index {$idx}");
        }
    }

    public function test_streaming_xlsx_writer_streams_50000_rows_within_memory_budget_on_private_disk(): void
    {
        $relPath = 'exports/benchmark-50k.xlsx';
        $setup = StreamingXlsxWriter::forPrivateDisk($relPath, 'Benchmark 50k', 'private');
        /** @var StreamingXlsxWriter $writer */
        $writer = $setup['writer'];

        $writer->openSheet(['ID', 'Name', 'Email', 'Formula', 'Notes'], [10, 25, 30, 25, 25]);

        $peakBefore = memory_get_peak_usage(false);
        for ($i = 1; $i <= 50000; $i++) {
            $writer->writeRow([
                $i,
                "User {$i}",
                "user{$i}@example.com",
                "=1+{$i}",
                "Row {$i}",
            ]);
        }
        $absPath = $writer->finish();
        $peakDeltaMb = (memory_get_peak_usage(false) - $peakBefore) / 1048576;

        $this->assertLessThan(32.0, $peakDeltaMb);
        $this->assertFileExists($absPath);
        $this->assertTrue(Storage::disk('private')->exists($relPath));
        $this->assertFalse(Storage::disk('public')->exists($relPath));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($absPath) === true);
        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $zip->close();
    }

    public function test_universal_import_wizard_blocks_active_file_id_tampering_and_cross_owner_resume(): void
    {
        $owner = User::factory()->create(['status_account' => true]);
        $owner->syncRoles(['ADMIN']);

        $intruder = User::factory()->create(['status_account' => true]);
        $intruder->syncRoles(['ADMIN']);

        $job = ImportJob::create([
            'job_uuid' => (string) Str::uuid(),
            'adapter_key' => 'users',
            'status' => ImportJobStatus::Uploaded->value,
            'lookup_overrides' => ['_meta' => ['strategy' => ImportStrategy::Upsert->value]],
            'created_by' => $owner->id,
        ]);

        $file = ImportFile::create([
            'import_job_id' => $job->id,
            'disk' => 'private',
            'file_path' => 'imports/users/owner-file.csv',
            'original_name' => 'owner-file.csv',
            'sheet_name' => 'Sheet1',
            'header_row' => 1,
            'detected_headers' => [],
            'row_count' => 1,
        ]);

        Livewire::actingAs($intruder)
            ->test(UniversalImportWizard::class, ['adapter' => 'users'])
            ->call('loadExistingJob', $job->id)
            ->assertForbidden();

        Livewire::actingAs($intruder)
            ->test(ImportHistoryModal::class, ['adapter' => 'users'])
            ->call('resumeJob', $job->id)
            ->assertForbidden();

        Livewire::actingAs($intruder)
            ->test(ImportHistoryModal::class, ['adapter' => 'users'])
            ->call('reprocessJob', $job->id)
            ->assertForbidden();

        Livewire::actingAs($intruder)
            ->test(ImportHistoryModal::class, ['adapter' => 'users'])
            ->call('deleteJob', $job->id)
            ->assertForbidden();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($intruder)
            ->test(UniversalImportWizard::class, ['adapter' => 'users'])
            ->set('activeFileId', $file->id);
    }

    public function test_letter_format_save_rejects_case_insensitive_duplicate_code_with_validation_error(): void
    {
        $superAdmin = User::factory()->create(['status_account' => true]);
        $superAdmin->syncRoles(['SUPER-ADMIN']);

        LetterFormat::create([
            'name' => 'Surat Keputusan',
            'code' => 'SK',
            'pattern' => '{SEQ:3}/SK/{TAHUN}',
            'default_prefix' => 'INSTANSI',
            'padding_length' => 3,
            'reset_frequency' => 'yearly',
            'current_sequence' => 0,
            'is_active' => true,
            'created_by' => $superAdmin->id,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(LetterFormatIndex::class)
            ->call('openCreateModal')
            ->set('name', 'Duplicate Lowercase SK')
            ->set('code', 'sk')
            ->set('pattern', '{SEQ:3}/SK/{TAHUN}')
            ->call('saveFormat')
            ->assertHasErrors(['code']);
    }

    public function test_access_key_list_blocks_locked_editing_token_id_wildcard_edit_and_cross_owner_bulk_delete(): void
    {
        $adminA = User::factory()->create(['status_account' => true]);
        $adminA->syncRoles(['ADMIN']);

        $adminB = User::factory()->create(['status_account' => true]);
        $adminB->syncRoles(['ADMIN']);

        $service = app(AccessKeyService::class);
        $tokenA = $service->generateToken($adminA, 'Admin A Key', ['read'], now()->addDays(5), $adminA)->accessToken;
        $tokenB = $service->generateToken($adminB, 'Admin B Key', ['read'], now()->addDays(5), $adminB)->accessToken;

        // Non-SUPER-ADMIN cannot escalate own token to wildcard ['*'] via create or edit
        Livewire::actingAs($adminA)
            ->test(AccessKeyList::class)
            ->set('newTokenName', 'Wildcard Create Attempt')
            ->set('newTokenAbilities', ['*'])
            ->call('createToken')
            ->assertHasErrors(['newTokenAbilities']);

        Livewire::actingAs($adminA)
            ->test(AccessKeyList::class)
            ->call('editToken', $tokenA->id)
            ->set('editTokenAbilities', ['*'])
            ->call('updateToken')
            ->assertHasErrors(['editTokenAbilities']);

        // Cross-owner bulk delete does not delete Admin B's token
        Livewire::actingAs($adminA)
            ->test(AccessKeyList::class)
            ->set('selected', [(string) $tokenB->id])
            ->set('bulkAction', 'delete')
            ->call('bulkButton');

        $this->assertNotNull(PersonalAccessToken::find($tokenB->id));

        // #[Locked] editingTokenId cannot be mutated by client
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($adminA)
            ->test(AccessKeyList::class)
            ->set('editingTokenId', $tokenB->id);
    }
}
