<?php

namespace Tests\Feature;

use App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder;
use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use App\Models\User;
use Database\Seeders\DinamisFormStatusSeeder;
use Database\Seeders\FormSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceSchemaBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(FormSeeder::class);
        $this->seed(DinamisFormStatusSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);
    }

    public function test_service_schema_builder_renders_repeatable_sections_without_operand_type_errors(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('SUPER-ADMIN');

        $this->actingAs($admin);

        // Cari service yang terhubung ke form default yang memiliki repeatable section (Pendataan Kartu Keluarga)
        $form = Form::where('slug', 'data-warga-pku')->firstOrFail();
        $service = ServiceCatalog::where('form_id', $form->id)->firstOrFail();

        Livewire::test(ServiceSchemaBuilder::class, ['id' => $service->id])
            ->assertStatus(200)
            ->assertSee('Pendataan Kartu Keluarga')
            ->assertDontSee('Unsupported operand types');
    }
}
