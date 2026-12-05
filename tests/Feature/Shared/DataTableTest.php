<?php

namespace Tests\Feature\Shared;

use App\Livewire\Shared\Table\Column;
use App\Livewire\Shared\Table\DataTable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class TestUserTable extends DataTable
{
    public function model(): string
    {
        return User::class;
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Nama Pengguna')->sortable()->searchable(),
            Column::make('email', 'Email')->sortable()->searchable(),
            Column::make('created_at', 'Terdaftar')->dateTimeFormat('d/m/Y')->sortable(),
            Column::actions('Aksi'),
        ];
    }
}

class DataTableTest extends TestCase
{
    use DatabaseTransactions;

    public function test_column_value_object_configuration()
    {
        $col = Column::make('ticket_number', 'Nomor Tiket')
            ->sortable()
            ->searchable()
            ->align('center')
            ->dateTimeFormat('d M Y')
            ->classes('min-w-[150px]');

        $this->assertEquals('ticket_number', $col->getKey());
        $this->assertEquals('Nomor Tiket', $col->getLabel());
        $this->assertTrue($col->isSortable());
        $this->assertTrue($col->isSearchable());
        $this->assertEquals('center', $col->getAlign());
        $this->assertEquals('d M Y', $col->getDateFormat());
        $this->assertEquals('min-w-[150px]', $col->getClasses());
        $this->assertFalse($col->isAction());

        $actionCol = Column::actions();
        $this->assertTrue($actionCol->isAction());
        $this->assertEquals('Aksi', $actionCol->getLabel());
    }

    public function test_column_custom_formatting_callback()
    {
        $col = Column::make('name', 'Nama')->format(function ($val) {
            return strtoupper($val);
        });

        $user = new User(['name' => 'John Doe']);
        $this->assertEquals('JOHN DOE', $col->renderValue($user));
    }

    public function test_data_table_renders_and_searches_successfully()
    {
        $user1 = User::factory()->create([
            'name' => 'Alpha Tester Special Unique',
            'email' => 'alpha_unique_test@example.com',
        ]);
        $user2 = User::factory()->create([
            'name' => 'Beta Regular User',
            'email' => 'beta_regular_test@example.com',
        ]);

        Livewire::test(TestUserTable::class)
            ->assertStatus(200)
            ->assertSee('Nama Pengguna')
            ->assertSee('Email')
            ->assertSee($user1->name)
            ->assertSee($user2->name)
            ->set('search', 'Alpha Tester Special Unique')
            ->assertSee($user1->name)
            ->assertDontSee($user2->name);
    }

    public function test_data_table_sorting_works()
    {
        Livewire::test(TestUserTable::class)
            ->call('sortBy', 'name')
            ->assertSet('sortColumn', 'name')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'name')
            ->assertSet('sortDirection', 'desc');
    }
}
