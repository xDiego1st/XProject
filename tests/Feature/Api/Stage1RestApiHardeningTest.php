<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Models\DinamisForm\Form;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Stage1RestApiHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create([
            'status_account' => 1,
            'email' => 'sa-api@example.test',
            'password' => Hash::make('ApiSuper!2026'),
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create([
            'status_account' => 1,
            'email' => 'admin-api@example.test',
            'password' => Hash::make('ApiAdmin!2026'),
        ]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create([
            'status_account' => 1,
            'email' => 'user-api@example.test',
            'password' => Hash::make('ApiUser!2026'),
        ]);
        $this->regularUser->syncRoles(['USER']);

        $this->otherUser = User::factory()->create([
            'status_account' => 1,
            'email' => 'other-api@example.test',
            'password' => Hash::make('ApiOther!2026'),
        ]);
        $this->otherUser->syncRoles(['USER']);
    }

    public function test_api_login_uses_configured_sanctum_expiration_and_enforces_2fa(): void
    {
        Config::set('sanctum.expiration', 120);

        $res = $this->postJson('/api/login', [
            'email' => 'user-api@example.test',
            'password' => 'ApiUser!2026',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('expires_in', 7200);

        // Enable confirmed 2FA on regularUser: login without code MUST fail with 403
        $this->regularUser->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $res2fa = $this->postJson('/api/login', [
            'email' => 'user-api@example.test',
            'password' => 'ApiUser!2026',
        ]);

        $res2fa->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_api_users_enforces_actor_hierarchy_and_prevents_idor_leak_on_batch_delete(): void
    {
        Sanctum::actingAs($this->admin);

        // Index must NOT include SUPER-ADMIN
        $listRes = $this->getJson('/api/account/users');
        $listRes->assertOk();
        $returnedIds = collect($listRes->json('data'))->pluck('id')->all();
        $this->assertNotContains($this->superAdmin->id, $returnedIds);
        $this->assertContains($this->regularUser->id, $returnedIds);

        // ADMIN cannot create SUPER-ADMIN user
        $createRes = $this->postJson('/api/account/users', [
            'name' => 'Escalated Admin',
            'username' => 'escalated_sa',
            'email' => 'escalated@example.test',
            'password' => 'StrongPass!2026',
            'role_name' => 'SUPER-ADMIN',
        ]);
        $createRes->assertStatus(403);

        // Batch delete attempting to delete SUPER-ADMIN must NOT leak SUPER-ADMIN email/profile data
        $deleteRes = $this->postJson('/api/account/users/delete', [
            'ids' => [$this->superAdmin->id],
        ]);
        $deleteRes->assertOk();
        $rawBody = (string) $deleteRes->getContent();
        $this->assertStringNotContainsString('sa-api@example.test', $rawBody);
        $this->assertNotSoftDeleted('users', ['id' => $this->superAdmin->id]);
    }

    public function test_api_user_toggle_status_and_change_password_enforce_policy_and_revoke_tokens(): void
    {
        $this->regularUser->createToken('mobile-session');
        $this->assertSame(1, $this->regularUser->tokens()->count());

        Sanctum::actingAs($this->admin);

        // Admin can deactivate subordinate USER -> Sanctum tokens revoked
        $toggleRes = $this->postJson("/api/account/users/{$this->regularUser->id}/toggle-status");
        $toggleRes->assertOk();
        $this->regularUser->refresh();
        $this->assertEquals(0, (int) $this->regularUser->status_account);
        $this->assertSame(0, $this->regularUser->tokens()->count());

        // Admin CANNOT toggle status or change password of SUPER-ADMIN
        $this->postJson("/api/account/users/{$this->superAdmin->id}/toggle-status")->assertStatus(403);
        $this->postJson("/api/account/users/{$this->superAdmin->id}/change-password", [
            'password' => 'NewHacked!2026',
            'password_confirmation' => 'NewHacked!2026',
        ])->assertStatus(403);
    }

    public function test_api_notifications_blocks_regular_user_from_deleting_global_notification(): void
    {
        $globalNotif = Notification::create([
            'user_id' => null,
            'visible_for' => 'ALL',
            'title' => 'System Announcement',
            'message' => 'Scheduled maintenance tonight',
            'type' => 'info',
        ]);

        $ownNotif = Notification::create([
            'user_id' => $this->regularUser->id,
            'visible_for' => 'USER',
            'title' => 'Personal Notice',
            'message' => 'Your request was updated',
            'type' => 'user',
        ]);

        Sanctum::actingAs($this->regularUser);

        // Cannot delete global notification
        $this->deleteJson("/api/notifications/delete/{$globalNotif->id}")
            ->assertStatus(403);
        $this->assertDatabaseHas('notifications', ['id' => $globalNotif->id]);

        // Can delete own personal notification
        $this->deleteJson("/api/notifications/delete/{$ownNotif->id}")
            ->assertOk();
        $this->assertDatabaseMissing('notifications', ['id' => $ownNotif->id]);
    }

    public function test_api_forms_encrypts_sensitive_fields_at_rest_and_masks_unauthorized_readers(): void
    {
        $form = Form::create([
            'name' => 'Sensitive Intake Form',
            'slug' => 'sensitive-intake-form',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Identitas',
                'fields' => [
                    [
                        'field_key' => 'nik',
                        'input_name' => 'NIK',
                        'input_type' => 'text',
                        'rules' => 'required',
                        'is_sensitive' => true,
                    ],
                ],
            ],
        ], $this->superAdmin->id);
        $schemaService->publishVersion($form->fresh(), $this->superAdmin->id);

        Sanctum::actingAs($this->regularUser);

        $submitRes = $this->postJson('/api/forms/sensitive-intake-form/create', [
            'nik' => '1471012345678901',
        ]);
        $submitRes->assertSuccessful();

        $answerId = $submitRes->json('data.id');
        $this->assertNotNull($answerId);

        // Raw DB value in form_submissions MUST be encrypted at rest (not plaintext)
        $submission = FormSubmission::findOrFail($answerId);
        $storedNik = (string) ($submission->answers['nik'] ?? '');
        $this->assertNotSame('1471012345678901', $storedNik);
        $this->assertStringStartsWith('enc:v1:', $storedNik);

        // Regular user without sensitive reveal permission receives masked value
        $showAsUser = $this->getJson("/api/forms/sensitive-intake-form/detail/{$answerId}");
        $showAsUser->assertOk();
        $this->assertStringNotContainsString('1471012345678901', (string) $showAsUser->getContent());

        // Super admin with reveal permission receives decrypted value
        Sanctum::actingAs($this->superAdmin);
        $showAsAdmin = $this->getJson("/api/forms/sensitive-intake-form/detail/{$answerId}");
        $showAsAdmin->assertOk();
        $this->assertStringContainsString('1471012345678901', (string) $showAsAdmin->getContent());
    }

    public function test_purged_legacy_endpoints_and_disabled_waku_dashboard_return_404(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $this->getJson('/api/geocode/reverse?lat=0.5&lng=101.4')->assertNotFound();
        $this->postJson('/api/notifications', ['title' => 'dummy'])->assertStatus(405);
        $this->getJson('/api/mapping/layers')->assertNotFound();
        $this->getJson('/api/any-slug/notifikasi')->assertNotFound();

        // /waku/dashboard is disabled by default
        $this->actingAs($this->superAdmin)
            ->get('/waku/dashboard')
            ->assertNotFound();
    }

    public function test_api_returns_standardized_json_error_envelopes(): void
    {
        // 401 Unauthenticated
        $this->getJson('/api/account/users')
            ->assertStatus(401)
            ->assertJsonStructure(['success', 'message']);

        // 404 Not Found
        Sanctum::actingAs($this->superAdmin);
        $this->getJson('/api/does-not-exist-endpoint')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }
}
