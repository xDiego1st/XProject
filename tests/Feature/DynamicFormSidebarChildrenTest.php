<?php

namespace Tests\Feature;

use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
use App\Services\Sidebar\SidebarService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DynamicFormSidebarChildrenTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        (new RolesAndPermissionsSeeder)->run();

        $this->superAdmin = User::firstOrCreate(
            ['username' => 'superadmin_sidebar_test'],
            [
                'name' => 'Super Admin Sidebar',
                'email' => 'superadmin_sidebar@example.com',
                'password' => bcrypt('password'),
            ]
        );
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);
    }

    public function test_form_survey_dinamis_has_dynamic_children_from_database(): void
    {
        Auth::login($this->superAdmin);

        // Pastikan minimal ada 1 form aktif
        $form = Form::updateOrCreate(
            ['slug' => 'survey-kependudukan-test'],
            [
                'name' => 'Survey Kependudukan Test',
                'description' => 'Formulir survey kependudukan untuk testing',
                'is_active' => true,
            ]
        );

        $sidebarService = app(SidebarService::class);
        $menus = $sidebarService->build();

        $surveyMenu = collect($menus)->firstWhere('label', 'Form Survey Dinamis');

        $this->assertNotNull($surveyMenu, 'Menu "Form Survey Dinamis" harus ada di sidebar');
        $this->assertArrayHasKey('children', $surveyMenu, 'Menu "Form Survey Dinamis" harus memiliki children');
        $this->assertNotEmpty($surveyMenu['children'], 'Children "Form Survey Dinamis" tidak boleh kosong');

        $childLabels = collect($surveyMenu['children'])->pluck('label')->toArray();
        $this->assertContains('Survey Kependudukan Test', $childLabels);

        $targetChild = collect($surveyMenu['children'])->firstWhere('label', 'Survey Kependudukan Test');
        $this->assertEquals('admin.forms.fill', $targetChild['route']);
        $this->assertEquals(['slug' => 'survey-kependudukan-test'], $targetChild['params']);
        $this->assertEquals(FormAnswer::class, $targetChild['counter']['model']);
    }

    public function test_inactive_form_is_not_included_in_sidebar_children(): void
    {
        Auth::login($this->superAdmin);

        Form::updateOrCreate(
            ['slug' => 'survey-nonaktif-test'],
            [
                'name' => 'Survey Nonaktif Test',
                'description' => 'Formulir nonaktif',
                'is_active' => false,
            ]
        );

        Cache::flush();

        $sidebarService = app(SidebarService::class);
        $menus = $sidebarService->build();

        $surveyMenu = collect($menus)->firstWhere('label', 'Form Survey Dinamis');
        $childLabels = collect($surveyMenu['children'] ?? [])->pluck('label')->toArray();

        $this->assertNotContains('Survey Nonaktif Test', $childLabels);
    }
}
