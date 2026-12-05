<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\ApiAccessKeys\ApiAccessKeysExtension;
use App\Extensions\DocumentNumbering\DocumentNumberingExtension;
use App\Livewire\System\AccessKeyManagement\AccessKeyList;
use App\Livewire\System\LetterFormat\LetterFormatIndex;
use App\Models\LetterFormat;
use App\Models\User;
use App\Policies\LetterFormatPolicy;
use App\Policies\PersonalAccessTokenPolicy;
use App\Services\LetterFormat\LetterNumberService;
use App\Services\System\AccessKeyService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentNumberingAndAccessKeysTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $adminA;

    protected User $adminB;

    protected User $viewerOnly;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->adminA = User::factory()->create(['status_account' => true]);
        $this->adminA->syncRoles(['ADMIN']);

        $this->adminB = User::factory()->create(['status_account' => true]);
        $this->adminB->syncRoles(['ADMIN']);

        $viewerRole = Role::firstOrCreate(['name' => 'FORMAT_VIEWER_TEST', 'guard_name' => 'web']);
        $viewerRole->update(['level' => 30]);
        $viewPerm = Permission::firstOrCreate(['name' => 'letter-formats.view', 'guard_name' => 'web']);
        $viewerRole->syncPermissions([$viewPerm]);

        $this->viewerOnly = User::factory()->create(['status_account' => true]);
        $this->viewerOnly->syncRoles(['FORMAT_VIEWER_TEST']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_document_numbering_extension_boots_policy_and_enforces_permissions(): void
    {
        $extension = app(DocumentNumberingExtension::class);
        $this->assertSame('document_numbering', $extension->key());
        $extension->boot();

        $this->assertInstanceOf(LetterFormatPolicy::class, Gate::getPolicyFor(LetterFormat::class));

        // Regular USER denied on mount
        Livewire::actingAs($this->regularUser)
            ->test(LetterFormatIndex::class)
            ->assertForbidden();

        // Viewer-only user can mount and view, but cannot mutate
        $format = LetterFormat::create([
            'name' => 'Surat Keputusan Test',
            'code' => 'SK_AUTH_TEST',
            'pattern' => '{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
            'default_prefix' => 'INSTANSI',
            'padding_length' => 3,
            'reset_frequency' => 'yearly',
            'current_sequence' => 0,
            'is_active' => true,
            'created_by' => $this->superAdmin->id,
        ]);

        Livewire::actingAs($this->viewerOnly)
            ->test(LetterFormatIndex::class)
            ->assertOk()
            ->call('openCreateModal')
            ->assertForbidden();

        Livewire::actingAs($this->viewerOnly)
            ->test(LetterFormatIndex::class)
            ->call('toggleActive', $format->id)
            ->assertForbidden();

        Livewire::actingAs($this->viewerOnly)
            ->test(LetterFormatIndex::class)
            ->call('deleteFormat', $format->id)
            ->assertForbidden();
    }

    public function test_letter_format_update_preserves_created_by_and_updates_updated_by(): void
    {
        $format = LetterFormat::create([
            'name' => 'Format Awal',
            'code' => 'FMT_PRESERVE',
            'pattern' => '{SEQ:3}/FMT/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
            'default_prefix' => 'INSTANSI',
            'padding_length' => 3,
            'reset_frequency' => 'yearly',
            'current_sequence' => 5,
            'is_active' => true,
            'created_by' => $this->superAdmin->id,
            'updated_by' => $this->superAdmin->id,
        ]);

        Livewire::actingAs($this->adminA)
            ->test(LetterFormatIndex::class)
            ->call('editFormat', $format->id)
            ->set('name', 'Format Diubah Admin A')
            ->set('default_prefix', 'DIVISI')
            ->call('saveFormat')
            ->assertHasNoErrors();

        $format->refresh();
        $this->assertSame('Format Diubah Admin A', $format->name);
        $this->assertSame($this->superAdmin->id, (int) $format->created_by);
        $this->assertSame($this->adminA->id, (int) $format->updated_by);
    }

    public function test_letter_number_preview_is_strictly_non_mutating_and_generate_is_atomic(): void
    {
        $service = app(LetterNumberService::class);

        $format = LetterFormat::create([
            'name' => 'Non Mutating Format',
            'code' => 'NM_TEST',
            'pattern' => '{SEQ:3}/NM/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
            'default_prefix' => 'INSTANSI',
            'padding_length' => 3,
            'reset_frequency' => 'yearly',
            'current_sequence' => 7,
            'last_reset_at' => Carbon::create(2026, 5, 1)->toDateString(),
            'is_active' => true,
        ]);

        // Preview with increment: false must NOT mutate current_sequence
        $previewNumber = $service->generate('NM_TEST', Carbon::create(2026, 5, 10), increment: false);
        $this->assertSame('008/NM/INSTANSI/V/2026', $previewNumber);
        $this->assertSame(7, $format->fresh()->current_sequence);

        // Preview of non-existent code with increment: false must NOT insert row into DB
        $missingPreview = $service->generate('MISSING_PREV_CODE', Carbon::create(2026, 5, 10), increment: false);
        $this->assertSame('001/MISSING_PREV_CODE/INSTANSI/V/2026', $missingPreview);
        $this->assertNull(LetterFormat::where('code', 'MISSING_PREV_CODE')->first());

        // Real generate increments atomically
        $first = $service->generate('NM_TEST', Carbon::create(2026, 5, 10), increment: true);
        $second = $service->generate('NM_TEST', Carbon::create(2026, 5, 10), increment: true);
        $this->assertSame('008/NM/INSTANSI/V/2026', $first);
        $this->assertSame('009/NM/INSTANSI/V/2026', $second);
        $this->assertSame(9, $format->fresh()->current_sequence);

        // Auto-init with increment: true creates row once and increments safely
        $autoFirst = $service->generate('AUTO_INIT_TEST', Carbon::create(2026, 5, 10), increment: true);
        $autoSecond = $service->generate('AUTO_INIT_TEST', Carbon::create(2026, 5, 10), increment: true);
        $this->assertSame('001/AUTO_INIT_TEST/INSTANSI/V/2026', $autoFirst);
        $this->assertSame('002/AUTO_INIT_TEST/INSTANSI/V/2026', $autoSecond);
        $this->assertSame(1, LetterFormat::where('code', 'AUTO_INIT_TEST')->count());
    }

    public function test_api_access_keys_extension_enforces_ownership_and_cross_user_revoke_403(): void
    {
        $extension = app(ApiAccessKeysExtension::class);
        $this->assertSame('api_access_keys', $extension->key());
        $extension->boot();

        $this->assertInstanceOf(PersonalAccessTokenPolicy::class, Gate::getPolicyFor(PersonalAccessToken::class));

        $service = app(AccessKeyService::class);
        $tokenA = $service->generateToken($this->adminA, 'Admin A Key', ['read'], now()->addDays(7), $this->adminA)->accessToken;
        $tokenB = $service->generateToken($this->adminB, 'Admin B Key', ['read', 'forms:read'], now()->addDays(7), $this->adminB)->accessToken;

        // Regular USER denied on AccessKeyList
        Livewire::actingAs($this->regularUser)
            ->test(AccessKeyList::class)
            ->assertForbidden();

        // Admin A cannot inspect, edit, or revoke Admin B's token via Livewire (403)
        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->assertSee('Admin A Key')
            ->assertDontSee('Admin B Key')
            ->call('inspectToken', $tokenB->id)
            ->assertForbidden();

        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->call('editToken', $tokenB->id)
            ->assertForbidden();

        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->call('revokeToken', $tokenB->id)
            ->assertForbidden();

        // Service-level cross-user revoke also throws AuthorizationException
        try {
            $service->revokeToken($tokenB->id, $this->adminA);
            $this->fail('Expected AuthorizationException when Admin A revokes Admin B token.');
        } catch (AuthorizationException) {
            $this->assertNotNull(PersonalAccessToken::find($tokenB->id));
        }

        // Admin A can revoke own token
        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->call('revokeToken', $tokenA->id)
            ->assertHasNoErrors();

        $this->assertNull(PersonalAccessToken::find($tokenA->id));
        $this->assertNotNull(PersonalAccessToken::find($tokenB->id));

        // SUPER-ADMIN can inspect & revoke Admin B's token
        Livewire::actingAs($this->superAdmin)
            ->test(AccessKeyList::class)
            ->assertSee('Admin B Key')
            ->call('revokeToken', $tokenB->id)
            ->assertHasNoErrors();

        $this->assertNull(PersonalAccessToken::find($tokenB->id));
    }

    public function test_access_keys_enforce_scoped_abilities_and_expiration_and_no_double_count(): void
    {
        $service = app(AccessKeyService::class);

        // Non-SUPER-ADMIN cannot create wildcard ['*'] token
        try {
            $service->generateToken($this->adminA, 'Wildcard Attempt', ['*'], null, $this->adminA);
            $this->fail('Expected ValidationException when non-SUPER-ADMIN requests wildcard ability.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('newTokenAbilities', $e->errors());
        }

        // Unlisted ability rejected
        try {
            $service->generateToken($this->adminA, 'Bogus Scope', ['nuclear:launch'], null, $this->adminA);
            $this->fail('Expected ValidationException for unlisted ability.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('newTokenAbilities', $e->errors());
        }

        // Past expiration rejected
        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->set('newTokenName', 'Past Expiry Token')
            ->set('newTokenAbilities', ['read'])
            ->set('newTokenExpiresAt', now()->subDay()->format('Y-m-d\TH:i'))
            ->call('createToken')
            ->assertHasErrors(['newTokenExpiresAt']);

        // Valid scoped token + explicit future expiration succeeds
        $futureExpiry = now()->addDays(14)->startOfMinute();
        Livewire::actingAs($this->adminA)
            ->test(AccessKeyList::class)
            ->set('newTokenName', 'Scoped Integration Key')
            ->set('newTokenAbilities', ['read', 'forms:read'])
            ->set('newTokenExpiresAt', $futureExpiry->format('Y-m-d\TH:i'))
            ->call('createToken')
            ->assertHasNoErrors();

        $created = PersonalAccessToken::where('name', 'Scoped Integration Key')->first();
        $this->assertNotNull($created);
        $this->assertSame(['read', 'forms:read'], $created->abilities);
        $this->assertNotNull($created->expires_at);
        $this->assertSame($futureExpiry->format('Y-m-d H:i'), $created->expires_at->format('Y-m-d H:i'));

        // SUPER-ADMIN can create wildcard ['*'] token
        $superToken = $service->generateToken($this->superAdmin, 'Root Token', ['*'], now()->addDays(30), $this->superAdmin);
        $this->assertSame(['*'], $superToken->accessToken->abilities);

        // Verify no double COUNT(*) before paginate() in AccessKeyList
        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::actingAs($this->superAdmin)
            ->test(AccessKeyList::class)
            ->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $countQueries = collect($queries)->filter(function (array $entry): bool {
            $sql = strtolower($entry['query'] ?? '');

            return str_contains($sql, 'personal_access_tokens')
                && str_contains($sql, 'count(');
        });

        $this->assertLessThanOrEqual(
            1,
            $countQueries->count(),
            'AccessKeyList must not issue duplicate COUNT(*) queries before paginate().'
        );
    }
}
