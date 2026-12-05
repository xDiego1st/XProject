<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Search;

use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Contracts\GlobalSearchProviderContract;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class FormSearchProvider implements GlobalSearchProviderContract
{
    public function key(): string
    {
        return 'ext.forms';
    }

    public function label(): string
    {
        return 'Dynamic Forms';
    }

    public function order(): int
    {
        return 30;
    }

    public function canSearch(User $user): bool
    {
        if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
            return false;
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.dynamic_forms', $user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('forms.view') || $user->can('forms.manage');
    }

    /**
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>
     */
    public function search(string $query, User $user, int $limit = 5): array
    {
        $needle = trim($query);
        if (mb_strlen($needle) < 2 || ! Schema::hasTable('forms') || ! Route::has('admin.forms.builder')) {
            return [];
        }

        $builder = Form::query();
        $likeOp = $builder->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = "%{$needle}%";

        $forms = $builder
            ->where(static function ($q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('slug', $likeOp, $term);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'slug']);

        $results = [];
        foreach ($forms as $form) {
            $results[] = [
                'title' => (string) $form->name,
                'subtitle' => "Slug: {$form->slug}",
                'url' => route('admin.forms.builder', ['id' => $form->id]),
                'icon' => 'ni ni-file-text',
                'category' => 'Form',
            ];
        }

        return $results;
    }
}
