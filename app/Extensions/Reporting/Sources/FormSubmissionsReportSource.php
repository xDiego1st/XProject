<?php

declare(strict_types=1);

namespace App\Extensions\Reporting\Sources;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Models\User;
use App\Platform\Contracts\ReportSourceContract;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Support\Facades\Schema;

class FormSubmissionsReportSource implements ReportSourceContract
{
    public function key(): string
    {
        return 'form_submissions';
    }

    public function label(): string
    {
        return 'Pengajuan Dynamic Forms';
    }

    public function description(): string
    {
        return 'Laporan metadata pengajuan formulir dinamis (nomor referensi, judul form, pemohon, status draft).';
    }

    public function requiredPermission(): string
    {
        return 'forms.submissions.view';
    }

    public function canAccess(User $user): bool
    {
        if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
            return false;
        }
        if (! app(FeatureFlagService::class)->isEnabled('module.dynamic_forms', $user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('forms.submissions.view') || $user->can('forms.view');
    }

    /**
     * @return array<string, string>
     */
    public function columns(): array
    {
        return [
            'id' => 'ID',
            'reference_number' => 'Nomor Referensi',
            'form_name' => 'Nama Formulir',
            'submitter' => 'Pemohon',
            'status' => 'Status Isian',
            'submitted_at' => 'Tanggal Kirim',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $actor, array $filters = []): iterable
    {
        if (! Schema::hasTable('form_submissions')) {
            return;
        }

        $query = FormSubmission::query()
            ->with(['form:id,name', 'submitter:id,name'])
            ->orderByDesc('id')
            ->limit(2000);

        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', (string) $filters['date_to'].' 23:59:59');
        }

        foreach ($query->cursor() as $sub) {
            yield [
                'id' => $sub->id,
                'reference_number' => (string) $sub->reference_number,
                'form_name' => (string) ($sub->form?->name ?? '#'.$sub->form_id),
                'submitter' => (string) ($sub->submitter?->name ?? 'Anonim'),
                'status' => $sub->is_draft ? 'Draft' : 'Terkirim',
                'submitted_at' => ($sub->submitted_at ?? $sub->created_at)?->format('Y-m-d H:i:s') ?? '',
            ];
        }
    }
}
