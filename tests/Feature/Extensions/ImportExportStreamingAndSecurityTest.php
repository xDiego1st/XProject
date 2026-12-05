<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\ImportExport\Adapters\UserImportAdapter;
use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\ImportExport\ImportExportExtension;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportFileService;
use App\Extensions\ImportExport\Services\ImportReportExportService;
use App\Http\Controllers\Internal\GenericImportDownloadController;
use App\Jobs\Tracked\ExecuteGenericImportJob;
use App\Jobs\Tracked\PrepareImportStagingJob;
use App\Livewire\Extensions\Import\ImportHistoryModal;
use App\Livewire\Extensions\Import\UniversalImportWizard;
use App\Models\User;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use ZipArchive;

class ImportExportStreamingAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('private');
        Storage::fake('public');

        app(ImportExportExtension::class)->boot();
    }

    public function test_extension_registers_manifest_on_private_disk_and_boots_user_adapter(): void
    {
        $extension = app(ImportExportExtension::class);

        $this->assertSame('import_export', $extension->key());

        $registry = app(ImportAdapterRegistry::class);
        $this->assertTrue($registry->has('users'));
        $this->assertInstanceOf(UserImportAdapter::class, $registry->resolve('users'));

        $manifestRegistry = app(RegisteredFileManifestRegistry::class);
        $extension->registerFileManifests($manifestRegistry);

        $this->assertTrue($manifestRegistry->has('extensions.import_export.files'));
        $this->assertContains('import_export.execute', $extension->permissions()[2] ?? []);
    }

    public function test_streaming_xlsx_writer_sanitizes_formula_injection_and_uses_private_disk_with_bounded_memory(): void
    {
        $sanitizer = new FormulaInjectionSanitizer;

        $payloads = [
            "=CMD|' /C calc'!A0",
            '+1+1',
            '-1',
            '@SUM(1,1)',
            "\t=1",
            "\r=1",
        ];

        foreach ($payloads as $payload) {
            $escaped = $sanitizer->escapeForSpreadsheetExport($payload);
            $this->assertStringStartsWith("'", $escaped);
            $this->assertSame("'".$payload, $escaped);
        }

        $relPath = 'exports/security-check.xlsx';
        $setup = StreamingXlsxWriter::forPrivateDisk($relPath, 'Uji Keamanan');
        /** @var StreamingXlsxWriter $writer */
        $writer = $setup['writer'];

        $writer->openSheet(
            headers: ['Payload', 'Safe'],
            widths: [30, 20],
            alignments: ['left', 'left'],
            referenceLabel: 'Test Ref'
        );

        foreach ($payloads as $idx => $payload) {
            $writer->writeRow([$payload, 'Normal '.$idx]);
        }
        $writer->writeCell('A'.(count($payloads) + 6), '=HYPERLINK("http://evil.example","Click")');

        $baselineMemory = memory_get_usage(true);
        for ($i = 0; $i < 2500; $i++) {
            $writer->writeRow(['=1+1', 'Row '.$i]);
        }
        $memoryDeltaMb = (memory_get_usage(true) - $baselineMemory) / 1048576;

        $absPath = $writer->finish();

        $this->assertFileExists($absPath);
        $this->assertContains($setup['disk'], ['private', 'local']);
        $this->assertTrue(Storage::disk($setup['disk'])->exists($relPath));
        $this->assertFalse(Storage::disk('public')->exists($relPath));
        $this->assertLessThan(20.0, $memoryDeltaMb, 'Streaming writer memory delta should remain tightly bounded.');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($absPath) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertIsString($sheetXml);
        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $sheetXml);
        $this->assertStringContainsString("'+1+1", $sheetXml);
        $this->assertStringContainsString("'-1", $sheetXml);
        $this->assertStringContainsString("'@SUM(1,1)", $sheetXml);
        $this->assertStringContainsString("'=HYPERLINK(", $sheetXml);

        $this->expectException(InvalidArgumentException::class);
        StreamingXlsxWriter::resolvePrivateDisk('public');
    }

    public function test_cross_owner_import_job_access_download_and_locked_properties_are_blocked(): void
    {
        $permExec = Permission::findOrCreate('import_export.execute', 'web');
        $permUserCreate = Permission::findOrCreate('user.create', 'web');
        $operatorRole = Role::findOrCreate('OPERATOR', 'web');
        $operatorRole->givePermissionTo([$permExec, $permUserCreate]);

        $owner = User::factory()->create();
        $owner->assignRole($operatorRole);

        $intruder = User::factory()->create();
        $intruder->assignRole($operatorRole);

        $job = ImportJob::create([
            'job_uuid' => (string) Str::uuid(),
            'adapter_key' => 'users',
            'status' => ImportJobStatus::Ready->value,
            'lookup_overrides' => [
                '_meta' => [
                    'strategy' => ImportStrategy::Upsert->value,
                    'schema_fingerprint' => app(UserImportAdapter::class)->fieldSchema()->fingerprint(),
                    'error_report_path' => 'exports/owner-secret-report.xlsx',
                ],
            ],
            'created_by' => $owner->id,
        ]);

        Storage::disk('private')->put('exports/owner-secret-report.xlsx', 'dummy-xlsx-bytes');

        $this->assertTrue(Gate::forUser($owner)->allows('update', $job));
        $this->assertFalse(Gate::forUser($intruder)->allows('view', $job));
        $this->assertFalse(Gate::forUser($intruder)->allows('update', $job));
        $this->assertFalse(Gate::forUser($intruder)->allows('delete', $job));

        // Download controller denies cross-owner access with 403 and allows owner from private disk
        $controller = app(GenericImportDownloadController::class);

        $this->actingAs($intruder);
        $reqIntruder = Request::create('/internal/imports/download', 'GET');
        $reqIntruder->setUserResolver(static fn () => $intruder);
        try {
            $controller->download($reqIntruder, $job->job_uuid, 'error-report');
            $this->fail('Expected AuthorizationException(403) for cross-owner download.');
        } catch (AuthorizationException|HttpException $e) {
            if ($e instanceof HttpException) {
                $this->assertSame(403, $e->getStatusCode());
            } else {
                $this->assertTrue(true);
            }
        }

        $this->actingAs($owner);
        $reqOwner = Request::create('/internal/imports/download', 'GET');
        $reqOwner->setUserResolver(static fn () => $owner);
        $response = $controller->download($reqOwner, $job->job_uuid, 'error-report');
        $this->assertInstanceOf(BinaryFileResponse::class, $response);

        // #[Locked] property tampering in UniversalImportWizard is rejected
        $this->actingAs($intruder);
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(UniversalImportWizard::class, ['adapter' => 'users'])
            ->set('importJobId', $job->id);
    }

    public function test_prepare_and_execute_user_import_jobs_import_cleanly_preserve_existing_password_and_scrub_secrets(): void
    {
        $adminRole = Role::findOrCreate('SUPER-ADMIN', 'web');
        Role::findOrCreate('USER', 'web');

        $actor = User::factory()->create();
        $actor->assignRole($adminRole);

        $existingPasswordHash = Hash::make('ExistingSecret#2026');
        $existingUser = User::factory()->create([
            'name' => 'Old Name',
            'username' => 'existing_user_01',
            'email' => 'existing01@example.com',
            'password' => $existingPasswordHash,
        ]);

        $csvPath = sys_get_temp_dir().'/import_users_'.Str::random(8).'.csv';
        file_put_contents($csvPath, implode("\n", [
            'Nama Lengkap,Username,Email,No HP,Alamat,Password,Status',
            'Existing Updated,existing_user_01,existing01@example.com,081234567890,Jl Merdeka 1,ShouldNotOverwrite!1,active',
            'New Imported User,new_user_02,new02@example.com,081987654321,Jl Sudirman 2,StrongPass#99,active',
        ]));

        try {
            $job = ImportJob::create([
                'job_uuid' => (string) Str::uuid(),
                'adapter_key' => 'users',
                'status' => ImportJobStatus::Uploaded->value,
                'lookup_overrides' => [
                    '_meta' => [
                        'strategy' => ImportStrategy::Upsert->value,
                        'strict_atomic' => false,
                        'schema_fingerprint' => app(UserImportAdapter::class)->fieldSchema()->fingerprint(),
                        'scope_key' => 'global',
                    ],
                ],
                'created_by' => $actor->id,
            ]);

            $file = app(ImportFileService::class)->storeLocalPathForTestingOrCli($job, $csvPath, 'users-batch.csv');
            $this->assertSame('private', $file->disk);
            $this->assertTrue(Storage::disk('private')->exists($file->file_path));
            $this->assertFalse(Storage::disk('public')->exists($file->file_path));

            $mappings = [
                'A' => ['action' => 'MAP', 'target_field_key' => 'name', 'source_header' => 'Nama Lengkap', 'column_index' => 1],
                'B' => ['action' => 'MAP', 'target_field_key' => 'username', 'source_header' => 'Username', 'column_index' => 2],
                'C' => ['action' => 'MAP', 'target_field_key' => 'email', 'source_header' => 'Email', 'column_index' => 3],
                'D' => ['action' => 'MAP', 'target_field_key' => 'phone_e164', 'source_header' => 'No HP', 'column_index' => 4],
                'E' => ['action' => 'MAP', 'target_field_key' => 'alamat', 'source_header' => 'Alamat', 'column_index' => 5],
                'F' => ['action' => 'MAP', 'target_field_key' => 'password', 'source_header' => 'Password', 'column_index' => 6],
                'G' => ['action' => 'MAP', 'target_field_key' => 'status_account', 'source_header' => 'Status', 'column_index' => 7],
            ];

            PrepareImportStagingJob::dispatchSync($job->id, $actor->id, $mappings);
            $job->refresh();

            $this->assertSame(2, (int) $job->total_rows);
            $this->assertSame(2, (int) $job->valid_rows);
            $this->assertSame(ImportJobStatus::Ready->value, $job->status);

            ExecuteGenericImportJob::dispatchSync($job->id, $actor->id);
            $job->refresh();

            $this->assertSame(ImportJobStatus::Completed->value, $job->status);

            // Existing user updated but existing password NEVER overwritten
            $existingUser->refresh();
            $this->assertSame('Existing Updated', $existingUser->name);
            $this->assertSame($existingPasswordHash, $existingUser->password);
            $this->assertSame('+6281234567890', $existingUser->phone_e164);

            // New user inserted with hashed password & normalized phone_e164
            $newUser = User::where('username', 'new_user_02')->first();
            $this->assertNotNull($newUser);
            $this->assertSame('+6281987654321', $newUser->phone_e164);
            $this->assertTrue(Hash::check('StrongPass#99', $newUser->password));

            // Cross-DB secret scrubbing removed __encrypted_password from staging rows
            $rows = ImportStagingRow::where('import_job_id', $job->id)->get();
            foreach ($rows as $row) {
                $norm = (array) $row->normalized_data;
                $this->assertArrayNotHasKey('__encrypted_password', $norm);
            }

            // Export report generated strictly on private disk
            $reportRel = app(ImportReportExportService::class)->generateErrorReport($job);
            $this->assertTrue(Storage::disk('private')->exists($reportRel));
            $this->assertFalse(Storage::disk('public')->exists($reportRel));
        } finally {
            @unlink($csvPath);
        }
    }

    public function test_wizard_and_history_modal_render_cleanly_without_route_errors(): void
    {
        $adminRole = Role::findOrCreate('SUPER-ADMIN', 'web');
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin);

        Livewire::test(UniversalImportWizard::class, ['adapter' => 'users'])
            ->assertStatus(200)
            ->call('openWizard')
            ->assertSet('isOpen', true)
            ->assertSee('Universal Import');

        Livewire::test(ImportHistoryModal::class, ['adapter' => 'users'])
            ->assertStatus(200)
            ->call('openModal')
            ->assertSet('isOpen', true)
            ->assertSee('Riwayat');
    }

    public function test_user_list_view_uses_universal_import_wizard_and_legacy_component_is_removed(): void
    {
        $blade = file_get_contents(resource_path('views/livewire/data/table-user-list.blade.php'));
        $this->assertIsString($blade);
        $this->assertStringContainsString('<livewire:extensions.import.universal-import-wizard adapter="users"', $blade);
        $this->assertStringNotContainsString('table-import-excel', $blade);
        $this->assertFileDoesNotExist(app_path('Livewire/Data/TableImportExcel.php'));
        $this->assertFileDoesNotExist(resource_path('views/livewire/data/table-import-excel.blade.php'));
    }

    public function test_universal_import_wizard_renders_inline_reusable_shell_and_completes_every_step(): void
    {
        $adminRole = Role::findOrCreate('SUPER-ADMIN', 'web');
        Role::findOrCreate('USER', 'web');
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin);

        // Step 0 -> Step 1: Open inline reusable wizard (NOT modal backdrop)
        $wizard = Livewire::test(UniversalImportWizard::class, ['adapter' => 'users'])
            ->assertStatus(200)
            ->assertSet('isOpen', false)
            ->call('openWizard')
            ->assertSet('isOpen', true)
            ->assertSet('currentStep', 1)
            ->assertSee('Universal Import Engine')
            ->assertSee('Seret & Lepaskan Berkas Excel / CSV');

        $htmlStep1 = $wizard->html();
        $this->assertStringContainsString('iw-shell-card', $htmlStep1);
        $this->assertStringContainsString('iw-stepper', $htmlStep1);
        $this->assertStringContainsString('iw-dropzone', $htmlStep1);
        $this->assertStringNotContainsString('role="dialog"', $htmlStep1);

        // Step 1 -> Step 2: Upload valid CSV file
        $csvContent = "Nama,Email,Username\nBudi Wizard,budi.wizard@example.test,budiwizard\nSiti Wizard,siti.wizard@example.test,sitiwizard\n";
        $uploadedFile = UploadedFile::fake()->createWithContent('users-e2e.csv', $csvContent);

        $wizard
            ->set('uploadedFiles', [$uploadedFile])
            ->assertSet('currentStep', 2)
            ->assertSee('Pilih Worksheet');

        // Step 2 -> Step 3: Confirm structure & auto-map columns
        $wizard
            ->call('confirmStructureAndProceed')
            ->assertSet('currentStep', 3)
            ->assertSee('Pemetaan Kolom');

        // Step 3 -> Step 5 (users adapter skips lookup step 4): Validate & build staging
        $wizard
            ->call('validateAndBuildStaging')
            ->assertSet('currentStep', 5)
            ->assertSee('Budi Wizard')
            ->assertSee('Siti Wizard');

        // Step 5: Run Dry-Run Simulation
        $wizard
            ->call('runDryRunSimulation')
            ->assertSet('currentStep', 5);

        // Step 5 -> Step 6: Proceed to Strategy step
        $wizard
            ->call('proceedToStrategyStep')
            ->assertSet('currentStep', 6)
            ->assertSee('Strategi Eksekusi');

        // Step 6 -> Step 7/8: Start Execution (sync queue completes to Step 8)
        $wizard
            ->call('startExecution')
            ->assertSet('currentStep', 8)
            ->assertSee('Laporan');

        $this->assertDatabaseHas('users', ['email' => 'budi.wizard@example.test']);
        $this->assertDatabaseHas('users', ['email' => 'siti.wizard@example.test']);

        // Close inline wizard cleanly
        $wizard
            ->call('closeWizard')
            ->assertSet('isOpen', false);
    }
}
