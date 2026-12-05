<?php

declare(strict_types=1);

namespace Tests\Feature\Stage5;

use App\Extensions\AiAssistant\AiAssistantExtension;
use App\Extensions\AiAssistant\Models\AiAssistantLog;
use App\Extensions\AiAssistant\Services\AiCopilotService;
use App\Extensions\AiAssistant\Services\AiPiiRedactionGateway;
use App\Livewire\Extensions\AiAssistant\AiCopilotWorkbench;
use App\Models\DinamisForm\Form;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class Step9AiAssistantExtensionTest extends TestCase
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

    public function test_ai_assistant_is_opt_in_disabled_by_default_and_returns_404(): void
    {
        $this->assertFalse((bool) config('platform.extensions.ai_assistant.enabled'));
        $this->assertFalse((new AiAssistantExtension)->isEnabled());

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $this->actingAs($superAdmin)
            ->get(route('admin.system.ai-assistant.index'))
            ->assertForbidden();

        // Even bypassing route middleware, Livewire component fails closed with 404
        Livewire::actingAs($superAdmin)
            ->test(AiCopilotWorkbench::class)
            ->assertStatus(404);
    }

    public function test_pii_redaction_gateway_strips_emails_nik_phones_tokens_and_passwords(): void
    {
        $gateway = new AiPiiRedactionGateway;
        $raw = 'Gagal login email admin@company.co.id NIK 3174012345678901 HP +6281234567890 Bearer eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIn0.sig123 password=MySecret123';

        $res = $gateway->redactText($raw);
        $this->assertGreaterThanOrEqual(5, $res['redactions_count']);
        $this->assertStringNotContainsString('admin@company.co.id', $res['redacted']);
        $this->assertStringNotContainsString('3174012345678901', $res['redacted']);
        $this->assertStringNotContainsString('+6281234567890', $res['redacted']);
        $this->assertStringNotContainsString('MySecret123', $res['redacted']);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $res['redacted']);
        $this->assertStringContainsString('[REDACTED_NIK]', $res['redacted']);
    }

    public function test_read_only_copilot_diagnostics_form_draft_docs_search_and_token_budget(): void
    {
        config()->set('platform.extensions.ai_assistant.enabled', true);
        config()->set('ai.driver', 'local');
        config()->set('ai.daily_token_budget', 5000);

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Unauthorized user blocked
        $this->actingAs($basicUser)
            ->get(route('admin.system.ai-assistant.index'))
            ->assertForbidden();

        $service = app(AiCopilotService::class);

        // 1. Audit query translator + PII redaction + zero raw PII stored in ai_assistant_logs
        $auditRes = $service->diagnoseAuditQuery('tampilkan gagal login hari ini untuk budi@example.com', $superAdmin);
        $this->assertSame(SystemAuditLog::STREAM_AUTH, $auditRes['filters']['stream']);
        $this->assertSame('login_failed', $auditRes['filters']['action']);
        $this->assertSame(1, $auditRes['filters']['days']);
        $this->assertGreaterThanOrEqual(1, $auditRes['redactions_applied']);

        $latestLog = AiAssistantLog::query()->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('budi@example.com', $latestLog->redacted_prompt);

        // 2. Form draft generator is strictly human-in-the-loop (NEVER mutates forms table)
        $formsBefore = Form::query()->count();
        $draftRes = $service->draftFormSchema('Form pengajuan cuti dengan tanggal, whatsapp, lampiran dokumen dan tanda tangan', $superAdmin);
        $this->assertSame($formsBefore, Form::query()->count());
        $this->assertSame('draft_only_not_published', $draftRes['draft_schema']['status']);
        $fieldTypes = array_column($draftRes['draft_schema']['sections'][0]['fields'], 'type');
        $this->assertContains('date', $fieldTypes);
        $this->assertContains('phone', $fieldTypes);
        $this->assertContains('file', $fieldTypes);
        $this->assertContains('signature', $fieldTypes);

        // 3. Docs search finds active docs
        $docsRes = $service->searchDocs('architecture security audit', $superAdmin);
        $this->assertNotEmpty($docsRes['matches']);

        // 4. Token budget enforcement blocks when exhausted
        config()->set('ai.daily_token_budget', 1);
        $budgetExceeded = false;
        try {
            $service->diagnoseAuditQuery('cek security error', $superAdmin);
        } catch (\RuntimeException) {
            $budgetExceeded = true;
        }
        $this->assertTrue($budgetExceeded);

        // 5. Livewire workbench renders cleanly with deferred load
        config()->set('ai.daily_token_budget', 5000);
        Livewire::actingAs($superAdmin)
            ->test(AiCopilotWorkbench::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true)
            ->set('prompt', 'tampilkan gagal login hari ini')
            ->call('runCopilot')
            ->assertSet('result.filters.stream', SystemAuditLog::STREAM_AUTH);
    }
}
