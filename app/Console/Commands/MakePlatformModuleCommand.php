<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakePlatformModuleCommand extends Command
{
    protected $signature = 'make:platform-module
        {name : StudlyCase domain module name (e.g. FleetManagement)}
        {--dry-run : Preview generated file paths without writing to disk}';

    protected $description = 'Scaffold a Layer-4 Domain Module inside app/Modules/{Name} (Model, Service, Policy, Livewire with deferred load, Blade view, Migration, and Feature Test).';

    public function handle(): int
    {
        $studly = Str::studly(preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $this->argument('name')) ?? '');
        if ($studly === '') {
            $this->error('Nama module tidak valid.');

            return self::FAILURE;
        }

        $snake = Str::snake($studly);
        $kebab = Str::kebab($studly);
        $tableName = Str::plural($snake);
        $dryRun = (bool) $this->option('dry-run');

        $files = [
            app_path("Modules/{$studly}/Models/{$studly}.php") => $this->modelStub($studly, $tableName),
            app_path("Modules/{$studly}/Services/{$studly}Service.php") => $this->serviceStub($studly),
            app_path("Modules/{$studly}/Policies/{$studly}Policy.php") => $this->policyStub($studly, $snake),
            app_path("Modules/{$studly}/Livewire/{$studly}Index.php") => $this->livewireStub($studly, $kebab),
            resource_path("views/livewire/modules/{$kebab}/index.blade.php") => $this->bladeStub($studly, $kebab),
            database_path('migrations/'.now()->format('Y_m_d_His')."_create_{$tableName}_table.php") => $this->migrationStub($tableName),
            base_path("tests/Feature/Modules/{$studly}ModuleTest.php") => $this->testStub($studly),
        ];

        if ($dryRun) {
            $this->info("[DRY-RUN] Preview files for domain module [{$studly}]:");
            foreach (array_keys($files) as $path) {
                $this->line('  - '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
            }

            return self::SUCCESS;
        }

        foreach ($files as $path => $content) {
            if (File::exists($path)) {
                $this->warn('Skipped existing file: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));

                continue;
            }
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $content);
            $this->info('Created: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
        }

        return self::SUCCESS;
    }

    private function modelStub(string $studly, string $tableName): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$studly}\Models;

use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class {$studly} extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected \$table = '{$tableName}';

    protected \$fillable = ['title', 'status', 'created_by'];
}
PHP;
    }

    private function serviceStub(string $studly): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$studly}\Services;

use App\Modules\\{$studly}\Models\\{$studly};
use Illuminate\Database\Eloquent\Builder;

class {$studly}Service
{
    public function query(): Builder
    {
        return {$studly}::query()->orderByDesc('created_at');
    }
}
PHP;
    }

    private function policyStub(string $studly, string $snake): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$studly}\Policies;

use App\Models\User;
use App\Modules\\{$studly}\Models\\{$studly};

class {$studly}Policy
{
    public function viewAny(User \$user): bool
    {
        return \$user->hasRole('SUPER-ADMIN') || \$user->can('{$snake}.view');
    }

    public function view(User \$user, {$studly} \$record): bool
    {
        return \$this->viewAny(\$user);
    }

    public function create(User \$user): bool
    {
        return \$user->hasRole('SUPER-ADMIN') || \$user->can('{$snake}.manage');
    }
}
PHP;
    }

    private function livewireStub(string $studly, string $kebab): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$studly}\Livewire;

use App\Modules\\{$studly}\Models\\{$studly};
use App\Modules\\{$studly}\Services\\{$studly}Service;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class {$studly}Index extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public function mount(): void
    {
        if (Gate::denies('viewAny', {$studly}::class)) {
            abort(403);
        }

        \$this->mountWithProgressiveDeferredLoad();
    }

    public function search()
    {
        return app({$studly}Service::class)->query();
    }

    public function render()
    {
        return view('livewire.modules.{$kebab}.index', [
            'records' => \$this->readyToLoad ? \$this->search()->paginate(\$this->perPage) : null,
        ])->layout('layouts.base')->layoutData(['title' => '{$studly}']);
    }
}
PHP;
    }

    private function bladeStub(string $studly, string $kebab): string
    {
        return <<<BLADE
<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header theme="indigo" title="{$studly}" badge="DOMAIN MODULE" icon="ni-layers" description="Modul domain {$studly}." />
                    @if (! \$readyToLoad)
                        <x-custom.shimmer.table :rows="5" :cols="3" />
                    @else
                        <x-custom.table.card>
                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">Judul</th>
                                            <th>Status</th>
                                            <th class="text-end pe-4">Dibuat</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse (\$records as \$row)
                                            <tr wire:key="{$kebab}-{{ \$row->id }}">
                                                <td class="ps-4 fw-semibold">{{ \$row->title }}</td>
                                                <td><x-custom.badge.live-status status="indigo" :pulse="false" size="xs" :label="\$row->status" /></td>
                                                <td class="text-end pe-4 text-muted small">{{ \$row->created_at?->diffForHumans() }}</td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state colspan="3" icon="ni-layers" title="Belum ada data" description="Data {$studly} akan tampil di sini." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <x-custom.table.pagination :paginator="\$records" />
                        </x-custom.table.card>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
BLADE;
    }

    private function migrationStub(string $tableName): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('{$tableName}')) {
            Schema::create('{$tableName}', function (Blueprint \$table): void {
                \$table->id();
                \$table->string('title', 180);
                \$table->string('status', 40)->default('draft')->index();
                \$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                \$table->timestamps();
                \$table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('{$tableName}');
    }
};
PHP;
    }

    private function testStub(string $studly): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Tests\Feature\Modules;

use App\Modules\\{$studly}\Services\\{$studly}Service;
use Tests\TestCase;

class {$studly}ModuleTest extends TestCase
{
    public function test_module_service_is_resolvable(): void
    {
        \$this->assertInstanceOf({$studly}Service::class, app({$studly}Service::class));
    }
}
PHP;
    }
}
