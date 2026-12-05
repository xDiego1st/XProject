# Identity & Access Management (IAM) Center — Testing Strategy

## Module 17: Testing Document

> **Versi**: 1.0.0 | **Tanggal**: 5 Juli 2026
> **Framework**: PHPUnit + Laravel Livewire Test Utils

---

## 1. Ringkasan Strategi Testing

### 1.1 Pendekatan

Module IAM Center mengelola akses dan keamanan sistem, sehingga testing harus **komprehensif dan ketat**. Strategi testing mencakup:

| Layer | Coverage Target | Deskripsi |
|-------|----------------|-----------|
| Unit Tests | ≥ 90% | Service layer, business logic, calculation |
| Feature Tests | ≥ 85% | HTTP requests, middleware, policies |
| Livewire Tests | ≥ 80% | Component rendering, interaction, events |
| Integration Tests | ≥ 75% | End-to-end flow, Spatie integration |
| Edge Case Tests | 100% | Semua edge case yang didokumentasikan di PRD |

### 1.2 Struktur File Test

```
tests/
├── Unit/
│   └── Services/
│       └── Iam/
│           ├── EffectivePermissionServiceTest.php
│           ├── IamSimulatorServiceTest.php
│           ├── IamScopeServiceTest.php
│           ├── IamFeatureFlagServiceTest.php
│           ├── IamSyncServiceTest.php
│           ├── IamAuditLoggerTest.php
│           └── IamNotificationServiceTest.php
│
├── Feature/
│   └── System/
│       └── Iam/
│           ├── IamAccessMiddlewareTest.php
│           ├── IamRoleManagementTest.php
│           ├── IamPermissionManagementTest.php
│           ├── IamUserOverrideTest.php
│           ├── IamDataScopeTest.php
│           ├── IamFeatureFlagTest.php
│           ├── IamAccessRequestTest.php
│           ├── IamSessionManagementTest.php
│           ├── IamLoginHistoryTest.php
│           ├── IamAuditLogTest.php
│           └── IamEdgeCasesTest.php
│
└── Livewire/
    └── System/
        └── Iam/
            ├── IamDashboardTest.php
            ├── IamRoleListTest.php
            ├── IamRoleDetailTest.php
            ├── IamPermissionListTest.php
            ├── IamUserOverrideManagerTest.php
            ├── IamAccessSimulatorTest.php
            ├── IamRoleComparisonTest.php
            ├── IamPermissionMatrixTest.php
            ├── IamLoginHistoryTest.php
            ├── IamSessionManagerTest.php
            ├── IamAccessRequestListTest.php
            ├── IamFeatureFlagManagerTest.php
            ├── IamAuditLogTest.php
            └── IamSettingsTest.php
```

---

## 2. Unit Tests

### 2.1 EffectivePermissionServiceTest

```php
class EffectivePermissionServiceTest extends TestCase
{
    // === Basic Calculation ===
    
    /** @test */
    public function it_returns_role_permissions_as_base()
    {
        // User dengan role OPERATOR → hanya mendapat permission dari role
    }
    
    /** @test */
    public function it_merges_allow_override_with_role_permissions()
    {
        // User OPERATOR + allow override report.export
        // Expected: role permissions + report.export
    }
    
    /** @test */
    public function it_subtracts_deny_override_from_merged_permissions()
    {
        // User ADMIN + deny warga.delete
        // Expected: semua permission ADMIN kecuali warga.delete
    }
    
    /** @test */
    public function deny_always_wins_over_allow_for_same_permission()
    {
        // User punya allow dan deny untuk permission yang sama
        // Expected: DENIED (deny menang)
    }
    
    /** @test */
    public function deny_wins_over_role_permission()
    {
        // User punya role dengan permission X + deny override untuk X
        // Expected: permission X DENIED
    }
    
    /** @test */
    public function expired_override_is_ignored()
    {
        // Override dengan expires_at di masa lalu
        // Expected: override tidak berlaku
    }
    
    /** @test */
    public function inactive_override_is_ignored()
    {
        // Override dengan is_active = false
        // Expected: override tidak berlaku
    }
    
    /** @test */
    public function soft_deleted_override_is_ignored()
    {
        // Override yang sudah soft deleted
        // Expected: override tidak berlaku
    }
    
    // === Multi-Role ===
    
    /** @test */
    public function it_unions_permissions_from_multiple_roles()
    {
        // User dengan role OPERATOR + SUPERVISOR
        // Expected: union dari kedua role
    }
    
    // === Feature Flags ===
    
    /** @test */
    public function disabled_feature_flag_removes_related_permissions()
    {
        // Feature flag module_survey = OFF
        // Expected: survey.* permissions tidak berlaku
    }
    
    /** @test */
    public function per_user_feature_flag_override_applies()
    {
        // Global ON, tapi per-user OFF
        // Expected: fitur OFF untuk user tersebut
    }
    
    // === Data Scope ===
    
    /** @test */
    public function user_scopes_are_included_in_result()
    {
        // User dengan data scope kecamatan = cilandak
        // Expected: scope tercantum di result
    }
    
    /** @test */
    public function multiple_scopes_are_combined()
    {
        // User dengan 2 kecamatan scope
        // Expected: kedua scope tercantum
    }
    
    // === Cache ===
    
    /** @test */
    public function result_is_cached_on_first_call()
    {
        // Panggil calculate() 2x, pastikan query hanya jalan 1x
    }
    
    /** @test */
    public function cache_is_invalidated_on_override_change()
    {
        // Tambahkan override, pastikan cache ter-flush
    }
    
    // === Edge Cases ===
    
    /** @test */
    public function user_without_role_gets_only_override_permissions()
    {
        // User tanpa role assignment, tapi punya allow override
        // Expected: hanya permission dari allow override
    }
    
    /** @test */
    public function user_without_role_and_without_override_gets_nothing()
    {
        // User tanpa role dan tanpa override
        // Expected: empty permission set
    }
    
    /** @test */
    public function super_admin_gets_all_permissions()
    {
        // User SUPER-ADMIN (level 8)
        // Expected: semua permission di system
    }
}
```

### 2.2 IamSimulatorServiceTest

```php
class IamSimulatorServiceTest extends TestCase
{
    /** @test */
    public function simulate_returns_granted_when_user_has_permission()
    {
        // User ADMIN, check warga.view → GRANTED
    }
    
    /** @test */
    public function simulate_returns_denied_when_deny_override_exists()
    {
        // User ADMIN + deny warga.delete → DENIED
    }
    
    /** @test */
    public function simulate_returns_detailed_trace()
    {
        // Check trace includes all evaluation steps
    }
    
    /** @test */
    public function simulate_returns_reason_with_deny_details()
    {
        // Check reason includes deny reason, expires_at, granted_by
    }
    
    /** @test */
    public function simulate_bulk_returns_results_for_all_permissions()
    {
        // Check multiple permissions at once
    }
}
```

---

## 3. Feature Tests

### 3.1 IamAccessMiddlewareTest

```php
class IamAccessMiddlewareTest extends TestCase
{
    /** @test */
    public function super_admin_can_access_all_iam_routes()
    {
        // SUPER-ADMIN → 200 OK untuk semua route IAM
    }
    
    /** @test */
    public function admin_cannot_access_iam_management()
    {
        // ADMIN tanpa iam.* permission → 403 Forbidden
    }
    
    /** @test */
    public function operator_cannot_access_iam_at_all()
    {
        // OPERATOR → 403 Forbidden
    }
    
    /** @test */
    public function guest_redirected_to_login()
    {
        // Guest → redirect ke login
    }
    
    /** @test */
    public function user_with_deny_override_gets_403()
    {
        // User dengan deny override → 403 pada route terkait
    }
    
    /** @test */
    public function user_with_disabled_feature_flag_gets_403()
    {
        // Feature flag OFF → 403 pada route terkait
    }
}
```

### 3.2 IamUserOverrideTest

```php
class IamUserOverrideTest extends TestCase
{
    /** @test */
    public function super_admin_can_create_allow_override()
    {
        // POST override allow → 201/200
    }
    
    /** @test */
    public function super_admin_can_create_deny_override()
    {
        // POST override deny → 201/200
    }
    
    /** @test */
    public function override_with_reason_is_required_when_setting_enabled()
    {
        // IAM setting require_reason = true → validation error tanpa reason
    }
    
    /** @test */
    public function override_expires_at_set_correctly()
    {
        // Override dengan expires_at → disimpan dengan benar
    }
    
    /** @test */
    public function duplicate_override_is_prevented()
    {
        // Coba create allow + allow untuk permission yang sama → error
    }
    
    /** @test */
    public function deleting_override_soft_deletes()
    {
        // Delete override → deleted_at terisi, record masih ada
    }
    
    /** @test */
    public function override_change_triggers_audit_log()
    {
        // Create/update/delete override → audit log tercatat
    }
    
    /** @test */
    public function override_change_sends_notification()
    {
        // Create override → notifikasi dikirim ke user
    }
}
```

### 3.3 IamDataScopeTest

```php
class IamDataScopeTest extends TestCase
{
    /** @test */
    public function user_with_scope_only_sees_scoped_data()
    {
        // User scope kecamatan cilandak → hanya data cilandak
    }
    
    /** @test */
    public function user_without_scope_sees_all_data()
    {
        // User tanpa scope → semua data (backward compatibility)
    }
    
    /** @test */
    public function super_admin_bypasses_scope()
    {
        // SUPER-ADMIN → semua data tanpa filter
    }
    
    /** @test */
    public function multiple_scopes_combined_with_or()
    {
        // User dengan 2 kecamatan → data dari kedua kecamatan
    }
    
    /** @test */
    public function inactive_scope_is_ignored()
    {
        // Scope is_active = false → tidak diapply
    }
}
```

### 3.4 IamEdgeCasesTest

```php
class IamEdgeCasesTest extends TestCase
{
    /** @test */
    public function user_with_no_role_but_allow_override_has_limited_access()
    {
        // Edge case 12.1
    }
    
    /** @test */
    public function user_with_role_and_deny_has_reduced_access()
    {
        // Edge case 12.2
    }
    
    /** @test */
    public function multi_role_user_gets_union_of_permissions()
    {
        // Edge case 12.3
    }
    
    /** @test */
    public function role_change_mid_session_invalidates_cache()
    {
        // Edge case 12.4
    }
    
    /** @test */
    public function deleting_permission_shows_impact_analysis()
    {
        // Edge case 12.5
    }
    
    /** @test */
    public function sidebar_item_without_permission_still_visible_by_role_level()
    {
        // Edge case 12.6
    }
    
    /** @test */
    public function empty_permission_group_displays_correctly()
    {
        // Edge case 12.7
    }
    
    /** @test */
    public function unregistered_route_defaults_to_deny()
    {
        // Edge case 12.8
    }
}
```

---

## 4. Livewire Component Tests

### 4.1 IamRoleListTest

```php
class IamRoleListTest extends TestCase
{
    /** @test */
    public function component_renders_for_super_admin()
    {
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleList::class)
            ->assertStatus(200)
            ->assertSee('SUPER-ADMIN')
            ->assertSee('OPERATOR');
    }
    
    /** @test */
    public function component_returns_403_for_non_super_admin()
    {
        // ADMIN → 403
    }
    
    /** @test */
    public function search_filters_roles_by_name()
    {
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleList::class)
            ->set('search', 'OPERATOR')
            ->assertSee('OPERATOR')
            ->assertDontSee('ADMIN');
    }
    
    /** @test */
    public function filter_by_system_role_works()
    {
        // Filter system = yes → hanya system roles
    }
    
    /** @test */
    public function filter_by_level_range_works()
    {
        // Filter level 3-5 → hanya OPERATOR dan SUPERVISOR
    }
    
    /** @test */
    public function clone_role_creates_new_role_with_same_permissions()
    {
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleList::class)
            ->call('cloneRole', $this->operatorRole->id)
            ->assertHasNoErrors();
        
        $this->assertDatabaseHas('roles', [
            'name' => 'OPERATOR_copy_' . now()->timestamp,
        ]);
    }
    
    /** @test */
    public function pagination_works_with_custom_pagination()
    {
        // Pastikan WithCustomPagination trait berfungsi
    }
    
    /** @test */
    public function filter_panel_renders_correctly()
    {
        // Pastikan FilterPanel component render
    }
}
```

### 4.2 IamAccessSimulatorTest

```php
class IamAccessSimulatorTest extends TestCase
{
    /** @test */
    public function simulator_renders_for_super_admin()
    {
        Livewire::actingAs($this->superAdmin)
            ->test(IamAccessSimulator::class)
            ->assertStatus(200);
    }
    
    /** @test */
    public function simulator_shows_granted_result()
    {
        // Simulate user + granted permission → ✅ GRANTED
    }
    
    /** @test */
    public function simulator_shows_denied_result_with_trace()
    {
        // Simulate user + denied permission → ❌ DENIED + trace
    }
    
    /** @test */
    public function simulator_shows_deny_override_reason()
    {
        // Trace includes deny reason and expiry
    }
}
```

---

## 5. Test Data Setup

### 5.1 Test Trait

```php
trait IamTestSetup
{
    protected User $superAdmin;
    protected User $admin;
    protected User $operator;
    protected User $viewer;
    protected Role $superAdminRole;
    protected Role $adminRole;
    protected Role $operatorRole;
    
    protected function setupIamTestData(): void
    {
        // Create roles with metadata
        $this->superAdminRole = Role::create(['name' => 'SUPER-ADMIN']);
        IamRoleMetadata::create([
            'role_id' => $this->superAdminRole->id,
            'display_name' => 'Super Administrator',
            'level' => 8,
            'is_system' => true,
        ]);
        
        $this->adminRole = Role::create(['name' => 'ADMIN']);
        IamRoleMetadata::create([
            'role_id' => $this->adminRole->id,
            'display_name' => 'Administrator',
            'level' => 6,
            'is_system' => true,
        ]);
        
        $this->operatorRole = Role::create(['name' => 'OPERATOR']);
        IamRoleMetadata::create([
            'role_id' => $this->operatorRole->id,
            'display_name' => 'Operator',
            'level' => 3,
            'is_system' => true,
        ]);
        
        // Create permissions
        $permissions = [
            'warga.view', 'warga.create', 'warga.update', 'warga.delete', 'warga.export',
            'survey.view', 'survey.create', 'survey.approve',
            'report.view', 'report.export',
            'iam.dashboard', 'iam.roles.view', 'iam.roles.manage',
        ];
        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm]);
        }
        
        // Assign permissions to roles
        $this->operatorRole->givePermissionTo([
            'warga.view', 'warga.create', 'warga.update',
            'survey.view', 'survey.create',
        ]);
        
        $this->adminRole->givePermissionTo(Permission::all());
        $this->superAdminRole->givePermissionTo(Permission::all());
        
        // Create users
        $this->superAdmin = User::factory()->create()->assignRole('SUPER-ADMIN');
        $this->admin = User::factory()->create()->assignRole('ADMIN');
        $this->operator = User::factory()->create()->assignRole('OPERATOR');
        $this->viewer = User::factory()->create();
    }
}
```

---

## 6. Performance Tests

```php
class IamPerformanceTest extends TestCase
{
    /** @test */
    public function effective_permission_calculation_under_50ms()
    {
        $start = microtime(true);
        $service = app(EffectivePermissionService::class);
        $service->calculate($this->operator);
        $duration = (microtime(true) - $start) * 1000;
        
        $this->assertLessThan(50, $duration, "Calculation took {$duration}ms");
    }
    
    /** @test */
    public function cached_calculation_under_5ms()
    {
        $service = app(EffectivePermissionService::class);
        $service->calculate($this->operator); // prime cache
        
        $start = microtime(true);
        $service->calculate($this->operator); // from cache
        $duration = (microtime(true) - $start) * 1000;
        
        $this->assertLessThan(5, $duration, "Cached read took {$duration}ms");
    }
    
    /** @test */
    public function audit_log_insert_under_10ms()
    {
        $start = microtime(true);
        IamAuditLogger::log('test.event', null, 'Test description');
        $duration = (microtime(true) - $start) * 1000;
        
        $this->assertLessThan(10, $duration, "Audit log insert took {$duration}ms");
    }
}
```

---

## 7. Test Execution

### 7.1 Perintah Test

```bash
# Jalankan semua test IAM
php artisan test --filter=Iam

# Jalankan unit tests saja
php artisan test tests/Unit/Services/Iam/

# Jalankan feature tests saja
php artisan test tests/Feature/System/Iam/

# Jalankan livewire tests saja
php artisan test tests/Livewire/System/Iam/

# Jalankan edge case tests
php artisan test --filter=IamEdgeCasesTest

# Jalankan dengan coverage
php artisan test --filter=Iam --coverage --min=80
```

### 7.2 CI/CD Integration

```yaml
# .github/workflows/iam-tests.yml
iam-tests:
  runs-on: ubuntu-latest
  steps:
    - uses: actions/checkout@v4
    - name: Run IAM Tests
      run: php artisan test --filter=Iam --coverage --min=80
```

---

*Dokumen ini mendefinisikan strategi testing komprehensif untuk Module 17 — IAM Center. Semua test cases mencerminkan business rules dan edge cases yang didokumentasikan di PRD.*
