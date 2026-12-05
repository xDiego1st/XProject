<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms;

use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Livewire\Extensions\DynamicForms\Jobs\ExportFormSubmissionsJob;
use App\Models\DinamisForm\Form;
use App\Platform\Security\EncryptedFieldService;
use App\Platform\TaskQueue\WithJobProgress;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormReport extends Component
{
    use WithJobProgress;
    use WithProgressiveDeferredLoad;

    #[Locked]
    public int $formId;

    public string $formName = '';

    public string $formSlug = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $selectedFieldKey = '';

    public array $reportableFields = [];

    public function mount(int $id): void
    {
        $this->authorizeView();

        $this->formId = $id;
        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->orderBy('ordering'),
        ])->findOrFail($this->formId);

        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;

        $reportable = [];
        foreach ($form->sections as $section) {
            foreach ($section->fields as $field) {
                if (! $field->is_searchable || $field->is_sensitive) {
                    continue;
                }
                $type = (string) $field->input_type;
                if (in_array($type, ['select', 'select2', 'multi_select', 'select2_multiple', 'radio', 'checkbox', 'toggle', 'number'], true)) {
                    $reportable[] = [
                        'field_key' => (string) $field->field_key,
                        'label' => (string) ($field->input_name ?: $field->field_key),
                        'type' => $type,
                    ];
                }
            }
        }

        $this->reportableFields = $reportable;
        if ($reportable !== []) {
            $this->selectedFieldKey = $reportable[0]['field_key'];
        }
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.reports.view', 'forms.submissions.view', 'forms.view']),
            403,
            'Anda tidak memiliki akses untuk melihat laporan formulir.'
        );
    }

    public function resetDateFilters(): void
    {
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function exportReport(string $format = 'xlsx'): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.submissions.export', 'forms.submissions.manage']),
            403,
            'Anda tidak memiliki izin untuk mengekspor data laporan.'
        );

        $canExportSensitive = app(EncryptedFieldService::class)->canExport($user);

        $this->startJob(
            ExportFormSubmissionsJob::class,
            [
                $this->formId,
                [
                    'filter_date_from' => $this->dateFrom,
                    'filter_date_to' => $this->dateTo,
                ],
                strtolower($format) === 'csv' ? 'csv' : 'xlsx',
                $canExportSensitive,
            ],
            [
                'title' => "Ekspor Laporan: {$this->formName}",
                'message' => 'Menyiapkan berkas ekspor...',
                'tick_every' => 25,
            ],
            'exports'
        );

        $this->dispatch('toastMagic', status: 'success', title: 'Ekspor Dijadwalkan', message: 'Laporan sedang diproses di latar belakang.');
    }

    public function render(FormReportingService $reporting)
    {
        $summary = [
            'total' => 0,
            'submitted' => 0,
            'drafts' => 0,
            'by_workflow_status' => [],
            'by_period' => [],
        ];

        $distribution = [];
        $numericSummary = null;
        $selectedMeta = null;

        if ($this->readyToLoad) {
            $form = Form::query()->findOrFail($this->formId);
            $summary = $reporting->summary(
                $form,
                $this->dateFrom !== '' ? $this->dateFrom : null,
                $this->dateTo !== '' ? $this->dateTo : null
            );

            if ($this->selectedFieldKey !== '') {
                $selectedMeta = collect($this->reportableFields)->firstWhere('field_key', $this->selectedFieldKey);
                if ($selectedMeta !== null) {
                    if ($selectedMeta['type'] === 'number') {
                        $numericSummary = $reporting->numericSummary(
                            $form,
                            $this->selectedFieldKey,
                            $this->dateFrom !== '' ? $this->dateFrom : null,
                            $this->dateTo !== '' ? $this->dateTo : null
                        );
                    } else {
                        $distribution = $reporting->fieldDistribution(
                            $form,
                            $this->selectedFieldKey,
                            $this->dateFrom !== '' ? $this->dateFrom : null,
                            $this->dateTo !== '' ? $this->dateTo : null
                        );
                    }
                }
            }
        }

        $completionRate = $summary['total'] > 0
            ? round(($summary['submitted'] / $summary['total']) * 100, 1)
            : 0.0;

        $user = auth()->user();
        $canExport = $user ? Gate::forUser($user)->any(['forms.submissions.export', 'forms.submissions.manage']) : false;

        return view('livewire.extensions.dynamic-forms.form-report', [
            'summary' => $summary,
            'completionRate' => $completionRate,
            'distribution' => $distribution,
            'numericSummary' => $numericSummary,
            'selectedMeta' => $selectedMeta,
            'canExport' => $canExport,
        ])->layout('layouts.base')->layoutData(['title' => "Laporan: {$this->formName}"]);
    }
}
