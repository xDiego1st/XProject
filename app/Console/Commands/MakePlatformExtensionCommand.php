<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakePlatformExtensionCommand extends Command
{
    protected $signature = 'make:platform-extension
        {name : StudlyCase extension name (e.g. InventoryHub)}
        {--dry-run : Preview generated file paths without writing to disk}';

    protected $description = 'Scaffold a 4-layer compliant Platform Extension (Extension class, Policy, Migration, Livewire component, Dual-Theme Blade view, and Feature Test).';

    public function handle(): int
    {
        $studly = Str::studly(preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $this->argument('name')) ?? '');
        if ($studly === '') {
            $this->error('Nama extension tidak valid.');

            return self::FAILURE;
        }

        $snake = Str::snake($studly);
        $kebab = Str::kebab($studly);
        $tableName = Str::plural($snake);
        $dryRun = (bool) $this->option('dry-run');

        $files = [
            app_path("Extensions/{$studly}/{$studly}Extension.php") => $this->extensionStub($studly, $snake, $kebab),
            app_path("Extensions/{$studly}/Models/{$studly}Item.php") => $this->modelStub($studly, $tableName),
            app_path("Policies/{$studly}Policy.php") => $this->policyStub($studly, $snake),
            app_path("Livewire/Extensions/{$studly}/{$studly}Manager.php") => $this->livewireStub($studly, $snake, $kebab),
            resource_path("views/livewire/extensions/{$kebab}/{$kebab}-manager.blade.php") => $this->bladeStub($studly, $kebab),
            database_path("migrations/extensions/{$snake}/".now()->format('Y_m_d_His')."_create_{$tableName}_table.php") => $this->migrationStub($tableName),
            base_path("tests/Feature/Extensions/{$studly}ExtensionTest.php") => $this->testStub($studly, $snake),
        ];

        if ($dryRun) {
            $this->info("[DRY-RUN] Preview files for extension [{$studly}]:");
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

        $this->newLine();
        $this->comment("Next step: register '{$snake}' in config/platform.php under 'extensions' and add route in routes/web.php.");

        return self::SUCCESS;
    }

    private function extensionStub(string $studly, string $snake, string $kebab): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Extensions\\{$studly};

use App\Extensions\\{$studly}\Models\\{$studly}Item;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\\{$studly}Policy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class {$studly}Extension implements PlatformExtensionContract
{
    public function key(): string
    {
        return '{$snake}';
    }

    public function isEnabled(?User \$user = null): bool
    {
        if (! (bool) config('platform.extensions.{$snake}.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.{$snake}', \$user ?? auth()->user());
    }

    public function permissions(): array
    {
        return [
            ['name' => '{$snake}.view', 'display_name' => 'Lihat {$studly}', 'module' => '{$snake}', 'action' => 'view'],
            ['name' => '{$snake}.manage', 'display_name' => 'Kelola {$studly}', 'module' => '{$snake}', 'action' => 'manage'],
        ];
    }

    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.{$kebab}.index')) {
            return [];
        }

        return [[
            'menu_key' => '{$snake}',
            'label' => '{$studly}',
            'icon' => 'ni ni-grid-alt',
            'route' => 'admin.system.{$kebab}.index',
            'permissions' => ['{$snake}.view', '{$snake}.manage'],
            'feature' => 'module.{$snake}',
            'extension' => \$this->key(),
        ]];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry \$registry): void
    {
        // Register managed storage paths if applicable.
    }

    public function boot(): void
    {
        Gate::policy({$studly}Item::class, {$studly}Policy::class);
    }
}
PHP;
    }

    private function modelStub(string $studly, string $tableName): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Extensions\\{$studly}\Models;

use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class {$studly}Item extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected \$table = '{$tableName}';

    protected \$fillable = [
        'name',
        'status',
        'metadata',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_by' => 'integer',
        ];
    }
}
PHP;
    }

    private function policyStub(string $studly, string $snake): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\\{$studly}\Models\\{$studly}Item;
use App\Models\User;

class {$studly}Policy
{
    public function viewAny(User \$user): bool
    {
        return \$user->hasRole('SUPER-ADMIN') || \$user->can('{$snake}.view') || \$user->can('{$snake}.manage');
    }

    public function view(User \$user, {$studly}Item \$item): bool
    {
        return \$this->viewAny(\$user);
    }

    public function create(User \$user): bool
    {
        return \$user->hasRole('SUPER-ADMIN') || \$user->can('{$snake}.manage');
    }

    public function update(User \$user, {$studly}Item \$item): bool
    {
        return \$this->create(\$user);
    }

    public function delete(User \$user, {$studly}Item \$item): bool
    {
        return \$this->create(\$user);
    }
}
PHP;
    }

    private function livewireStub(string $studly, string $snake, string $kebab): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\\{$studly};

use App\Extensions\\{$studly}\Models\\{$studly}Item;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class {$studly}Manager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public string \$search = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', {$studly}Item::class)) {
            abort(403);
        }

        \$this->mountWithProgressiveDeferredLoad();
    }

    public function search()
    {
        return {$studly}Item::query()->orderByDesc('created_at');
    }

    public function render()
    {
        return view('livewire.extensions.{$kebab}.{$kebab}-manager', [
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
                    <x-custom.table.executive-header
                        theme="indigo"
                        title="{$studly}"
                        badge="EXTENSION MODULE"
                        icon="ni-grid-alt"
                        description="Manajemen data {$studly}." />

                    @if (! \$readyToLoad)
                        <x-custom.shimmer.table :rows="5" :cols="4" />
                    @else
                        <x-custom.table.card>
                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">Nama</th>
                                            <th>Status</th>
                                            <th class="text-end pe-4">Dibuat</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse (\$records as \$row)
                                            <tr wire:key="{$kebab}-{{ \$row->id }}">
                                                <td class="ps-4 fw-semibold">{{ \$row->name }}</td>
                                                <td><x-custom.badge.live-status status="emerald" :pulse="false" size="xs" :label="\$row->status" /></td>
                                                <td class="text-end pe-4 text-muted small">{{ \$row->created_at?->diffForHumans() }}</td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state colspan="3" icon="ni-grid-alt" title="Belum ada data" description="Tambahkan data pertama Anda." />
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
                \$table->string('name', 160);
                \$table->string('status', 40)->default('active')->index();
                \$table->json('metadata')->nullable();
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

    private function testStub(string $studly, string $snake): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Extensions\\{$studly}\\{$studly}Extension;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class {$studly}ExtensionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_extension_declares_key_and_permissions(): void
    {
        \$ext = new {$studly}Extension;
        \$this->assertSame('{$snake}', \$ext->key());
        \$this->assertNotEmpty(\$ext->permissions());
    }
}
PHP;
    }
}
