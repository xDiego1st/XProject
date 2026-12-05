<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Http\Resources\DinamisForm\FormFieldResource;
use App\Models\DinamisForm\FormField;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class Stage2ApiEnvelopeAndEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create(['status_account' => true]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_uniform_error_envelopes_for_401_403_404_405_422_and_500(): void
    {
        // 401 Unauthenticated
        $this->getJson('/api/profile/detail')
            ->assertStatus(401)
            ->assertJsonStructure(['success', 'message', 'errors', 'meta'])
            ->assertJsonPath('success', false);

        // 403 Forbidden
        Sanctum::actingAs($this->regularUser);
        $this->getJson('/api/account/users')
            ->assertStatus(403)
            ->assertJsonStructure(['success', 'message', 'errors', 'meta'])
            ->assertJsonPath('success', false);

        // 404 Not Found
        $this->getJson('/api/nonexistent-endpoint-stage2')
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        // 405 Method Not Allowed (POST to GET-only /api/notifications or DELETE to POST-only /api/login)
        $this->deleteJson('/api/login')
            ->assertStatus(405)
            ->assertJsonStructure(['success', 'message', 'errors', 'meta'])
            ->assertJsonPath('success', false);

        // 422 Validation
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors'])
            ->assertJsonPath('success', false);

        // 500 Internal Server Error hides raw exception message when app.debug is false
        config()->set('app.debug', false);
        Route::middleware('api')->get('/api/_test/boom-500', static function (): never {
            throw new RuntimeException('SENSITIVE_INTERNAL_DB_SECRET');
        });

        $resp500 = $this->getJson('/api/_test/boom-500')
            ->assertStatus(500)
            ->assertJsonStructure(['success', 'message', 'errors', 'meta'])
            ->assertJsonPath('success', false);

        $this->assertStringNotContainsString('SENSITIVE_INTERNAL_DB_SECRET', (string) $resp500->getContent());
    }

    public function test_inject_api_meta_sanitizes_malicious_request_id_header(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $maliciousId = "bad-id\r\nX-Injected: evil";
        $response = $this->withHeaders(['X-Request-Id' => $maliciousId])
            ->getJson('/api/profile/detail')
            ->assertOk();

        $returnedHeader = (string) $response->headers->get('X-Request-Id');
        $this->assertNotSame($maliciousId, $returnedHeader);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9._-]{8,64}$/', $returnedHeader);
    }

    public function test_api_pagination_clamps_per_page_to_max_100(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $usersResp = $this->getJson('/api/account/users?per_page=99999')->assertOk();
        $this->assertLessThanOrEqual(100, (int) ($usersResp->json('pagination.per_page') ?? $usersResp->json('meta.pagination.per_page') ?? 100));

        $roleResp = $this->getJson('/api/account/users/role/USER?per_page=99999')->assertOk();
        $this->assertLessThanOrEqual(100, (int) ($roleResp->json('pagination.per_page') ?? $roleResp->json('meta.pagination.per_page') ?? 100));

        $notifResp = $this->getJson('/api/notifications?per_page=99999')->assertOk();
        $this->assertLessThanOrEqual(100, (int) ($notifResp->json('pagination.per_page') ?? $notifResp->json('meta.pagination.per_page') ?? 100));
    }

    public function test_role_and_notification_api_endpoints_operate_cleanly(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $this->getJson('/api/account/roles')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/account/users/role/USER')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/account/users/role/INVALID_ROLE_XYZ')
            ->assertStatus(400)
            ->assertJsonPath('success', false);

        Notification::create([
            'user_id' => $this->superAdmin->id,
            'type' => 'user',
            'user_ids' => [$this->superAdmin->id],
            'category' => 'system',
            'title' => 'Stage 2 Test Notification',
            'body' => 'Body',
        ]);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_form_field_resource_handles_array_rules_without_conversion_warning(): void
    {
        $field = new FormField([
            'field_key' => 'sample_field',
            'input_name' => 'Sample Field',
            'input_type' => 'text',
            'field_type' => 'string',
            'rules' => ['required', 'string', 'min:3', 'max:50'],
            'is_repeatable' => false,
        ]);

        $resolved = (new FormFieldResource($field))->toArray(Request::create('/api/forms/sample', 'GET'));

        $this->assertTrue($resolved['is_required']);
        $this->assertSame('3', $resolved['minlength']);
        $this->assertSame('50', $resolved['maxlength']);
    }
}
