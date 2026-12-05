<?php

declare(strict_types=1);

namespace Tests\Feature\Stage4;

use App\Extensions\DocumentGeneration\Models\DocumentTemplate;
use App\Extensions\DocumentGeneration\Services\DocumentGenerationService;
use App\Extensions\Reporting\Models\SavedReport;
use App\Extensions\Reporting\Services\ReportBuilderService;
use App\Livewire\Extensions\DocumentGeneration\DocumentCenter;
use App\Livewire\Extensions\Reporting\ReportBuilderIndex;
use App\Models\LetterFormat;
use App\Models\Role;
use App\Models\User;
use App\Platform\Contracts\ReportSourceRegistry;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Step7DocumentGenerationAndReportingTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['level' => (int) config("platform.role_scale.{$roleName}", 10)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status_account' => 1,
        ]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    public function test_document_generation_sanitizes_html_numbers_signs_stores_privately_and_verifies_hash(): void
    {
        Storage::fake('private');

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Unauthorized blocked from Document Center
        $this->actingAs($basicUser)
            ->get(route('admin.system.documents.index'))
            ->assertForbidden();

        $fmtCode = 'SK_'.strtoupper(Str::random(4));
        LetterFormat::factory()->create(['code' => $fmtCode, 'default_prefix' => $fmtCode]);

        $template = DocumentTemplate::query()->create([
            'code' => 'TPL_'.strtoupper(Str::random(5)),
            'name' => 'Surat Keterangan Resmi',
            'letter_format_code' => $fmtCode,
            'body_html' => '<p>Diberikan kepada <strong>{{recipient_name}}</strong>.</p><script>alert("xss")</script>',
            'include_signature' => true,
            'is_active' => true,
            'created_by' => $superAdmin->id,
        ]);

        // Sanitized on save
        $this->assertStringNotContainsString('<script>', $template->body_html);

        $doc = app(DocumentGenerationService::class)->generate(
            template: $template,
            variables: ['recipient_name' => 'Budi <script>Santoso</script>'],
            actor: $superAdmin,
            signer: $superAdmin,
            title: 'SK Budi'
        );

        $this->assertStringContainsString($fmtCode, $doc->document_number);
        Storage::disk('private')->assertExists($doc->storage_path);
        $storedHtml = (string) Storage::disk('private')->get($doc->storage_path);
        $this->assertStringNotContainsString('<script>Santoso</script>', $storedHtml);
        $this->assertStringContainsString($doc->verification_hash, $storedHtml);

        // Public verification endpoint proves authenticity without leaking body
        $this->getJson(route('documents.verify', ['hash' => $doc->verification_hash]))
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'document_number' => $doc->document_number,
            ]);

        // Invalid hash returns 404
        $this->getJson(route('documents.verify', ['hash' => str_repeat('a', 64)]))
            ->assertNotFound();

        // Authorized download succeeds; unauthorized download returns 403
        $this->actingAs($basicUser)
            ->get(route('internal.documents.download', ['document' => $doc->id]))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('internal.documents.download', ['document' => $doc->id]))
            ->assertOk();

        // Deferred Livewire page check
        Livewire::actingAs($superAdmin)
            ->test(DocumentCenter::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true)
            ->assertSee($doc->document_number);
    }

    public function test_declarative_report_builder_exports_xlsx_and_csv_with_authorization(): void
    {
        Storage::fake('private');

        $registry = app(ReportSourceRegistry::class);
        $this->assertTrue($registry->has('users'));
        $this->assertTrue($registry->has('audit_logs'));
        $this->assertTrue($registry->has('form_submissions'));

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Basic user has 0 authorized report sources & 403 on route
        $this->assertSame([], $registry->authorizedFor($basicUser));
        $this->actingAs($basicUser)
            ->get(route('admin.system.reports.index'))
            ->assertForbidden();

        // Create and run XLSX report
        $report = SavedReport::query()->create([
            'name' => 'Daftar Akun Aktif',
            'source_key' => 'users',
            'selected_columns' => ['id', 'name', 'username', 'status'],
            'format' => 'xlsx',
            'created_by' => $superAdmin->id,
        ]);

        $executed = app(ReportBuilderService::class)->execute($report, $superAdmin);
        $this->assertNotNull($executed->last_run_at);
        $this->assertGreaterThanOrEqual(2, $executed->last_row_count);
        Storage::disk('private')->assertExists((string) $executed->last_output_path);

        // Authorized download succeeds; basic user blocked
        $this->actingAs($basicUser)
            ->get(route('internal.reports.download', ['savedReport' => $executed->id]))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('internal.reports.download', ['savedReport' => $executed->id]))
            ->assertOk();

        // CSV report also executes cleanly
        $csvReport = SavedReport::query()->create([
            'name' => 'Audit CSV Export',
            'source_key' => 'audit_logs',
            'selected_columns' => ['id', 'stream', 'action'],
            'format' => 'csv',
            'created_by' => $superAdmin->id,
        ]);
        $csvExecuted = app(ReportBuilderService::class)->execute($csvReport, $superAdmin);
        Storage::disk('private')->assertExists((string) $csvExecuted->last_output_path);

        // Deferred Livewire page check
        Livewire::actingAs($superAdmin)
            ->test(ReportBuilderIndex::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true)
            ->assertSee('Daftar Akun Aktif');
    }
}
