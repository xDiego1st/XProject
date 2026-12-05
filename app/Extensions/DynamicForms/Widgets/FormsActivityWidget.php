<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Widgets;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Widgets\AbstractDashboardWidget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class FormsActivityWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'ext.forms_activity';
    }

    public function title(): string
    {
        return 'Aktivitas Dynamic Forms';
    }

    public function order(): int
    {
        return 50;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['forms.view', 'forms.manage', 'forms.submissions.view'];
    }

    public function canView(?Authenticatable $user = null): bool
    {
        if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
            return false;
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.dynamic_forms', $user instanceof User ? $user : null)) {
            return false;
        }

        return parent::canView($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $formsCount = Schema::hasTable('forms') ? (int) Form::query()->count() : 0;
        $totalSubmissions = 0;
        $todaySubmissions = 0;

        if (Schema::hasTable('form_submissions')) {
            $today = now()->startOfDay()->toDateTimeString();
            $row = FormSubmission::query()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as today_cnt', [$today])
                ->first();
            $totalSubmissions = (int) ($row->total ?? 0);
            $todaySubmissions = (int) ($row->today_cnt ?? 0);
        }

        return [
            'icon' => 'ni-file-text',
            'accent' => 'cyan',
            'subtitle' => 'Formulir dinamis aktif dan volume pengisian pengguna',
            'action_url' => Route::has('admin.forms.index') ? route('admin.forms.index') : null,
            'action_label' => 'Forms Studio',
            'metrics' => [
                ['label' => 'Form Terdaftar', 'value' => number_format($formsCount), 'tone' => 'indigo'],
                ['label' => 'Total Isian', 'value' => number_format($totalSubmissions), 'tone' => 'cyan'],
                ['label' => 'Masuk Hari Ini', 'value' => number_format($todaySubmissions), 'tone' => 'emerald'],
            ],
        ];
    }
}
