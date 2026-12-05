<?php

declare(strict_types=1);

namespace App\Livewire\System\LetterFormat;

use App\Models\LetterFormat;
use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\LetterFormatPolicy;
use App\Services\LetterFormat\LetterNumberService;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LetterFormatIndex extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    // Form Modal State
    public bool $showEditModal = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $pattern = '{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}';

    public string $default_prefix = 'INSTANSI';

    public int $padding_length = 3;

    public string $reset_frequency = 'yearly';

    public int $current_sequence = 0;

    public bool $is_active = true;

    // Live Simulator State (Strictly non-mutating)
    public string $simulatedPattern = '{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}';

    public string $simulatedPrefix = 'INSTANSI';

    public int $simulatedSeq = 1;

    public string $simulatedCode = 'SK';

    public function boot(): void
    {
        if (Gate::getPolicyFor(LetterFormat::class) === null) {
            Gate::policy(LetterFormat::class, LetterFormatPolicy::class);
        }
    }

    public function mount(): void
    {
        $this->authorizeViewAccess();
        $this->mountWithProgressiveDeferredLoad();
    }

    public function openCreateModal(): void
    {
        $this->authorizeManageAccess('create');
        $this->resetEditForm();
        $this->editingId = null;
        $this->showEditModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->resetEditForm();
    }

    public function editFormat(int $id): void
    {
        $format = LetterFormat::find($id);
        if (! $format) {
            $this->authorizeManageAccess('update');
            $this->alertMessageError('Format penomoran tidak ditemukan.');

            return;
        }

        $this->authorizeManageAccess('update', $format);

        $this->editingId = $format->id;
        $this->name = (string) $format->name;
        $this->code = (string) $format->code;
        $this->pattern = (string) $format->pattern;
        $this->default_prefix = (string) ($format->default_prefix ?? 'INSTANSI');
        $this->padding_length = (int) ($format->padding_length ?? 3);
        $this->reset_frequency = (string) ($format->reset_frequency ?? 'yearly');
        $this->current_sequence = (int) ($format->current_sequence ?? 0);
        $this->is_active = (bool) $format->is_active;

        $this->showEditModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function saveFormat(): void
    {
        $existingFormat = $this->editingId ? LetterFormat::findOrFail($this->editingId) : null;

        if ($existingFormat) {
            $this->authorizeManageAccess('update', $existingFormat);
        } else {
            $this->authorizeManageAccess('create');
        }

        $this->code = strtoupper(trim((string) $this->code));

        $rules = [
            'name' => 'required|min:3|max:128',
            'code' => 'required|alpha_dash|max:32|unique:letter_formats,code,'.($this->editingId ?: 'NULL').',id',
            'pattern' => 'required|min:5|max:255',
            'default_prefix' => 'nullable|string|max:64',
            'padding_length' => 'required|integer|min:1|max:8',
            'reset_frequency' => 'required|in:daily,monthly,yearly,never',
            'current_sequence' => 'required|integer|min:0',
        ];

        $this->validate($rules, [
            'name.required' => 'Nama format penomoran wajib diisi.',
            'code.required' => 'Kode unik format wajib diisi.',
            'code.unique' => 'Kode format ini sudah digunakan.',
            'pattern.required' => 'Pola penomoran surat wajib diisi.',
        ]);

        $payload = [
            'name' => trim($this->name),
            'code' => $this->code,
            'pattern' => trim($this->pattern),
            'default_prefix' => trim($this->default_prefix) ?: 'INSTANSI',
            'padding_length' => $this->padding_length,
            'reset_frequency' => $this->reset_frequency,
            'current_sequence' => $this->current_sequence,
            'is_active' => $this->is_active,
            'updated_by' => auth()->id(),
        ];

        if ($existingFormat) {
            // Preserve created_by on update — never overwrite original creator
            $existingFormat->update($payload);
            $format = $existingFormat;
        } else {
            $payload['created_by'] = auth()->id();
            $format = LetterFormat::create($payload);
        }

        $this->alertMessageSuccess("Format penomoran '{$format->name}' berhasil disimpan.");
        $this->showEditModal = false;
        $this->resetEditForm();
    }

    public function toggleActive(int $id): void
    {
        $format = LetterFormat::find($id);
        if (! $format) {
            $this->authorizeManageAccess('update');
            $this->alertMessageError('Format penomoran tidak ditemukan.');

            return;
        }

        $this->authorizeManageAccess('update', $format);

        $format->is_active = ! $format->is_active;
        $format->updated_by = auth()->id();
        $format->save();

        $this->alertMessageSuccess("Status aktif format '{$format->name}' berhasil diperbarui.");
    }

    public function deleteFormat(int $id): void
    {
        $format = LetterFormat::find($id);
        if (! $format) {
            $this->authorizeManageAccess('delete');
            $this->alertMessageError('Format penomoran tidak ditemukan.');

            return;
        }

        $this->authorizeManageAccess('delete', $format);

        $name = $format->name;
        $format->delete();
        $this->alertMessageSuccess("Format penomoran '{$name}' berhasil dihapus.");
    }

    public function resetEditForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->pattern = '{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}';
        $this->default_prefix = 'INSTANSI';
        $this->padding_length = 3;
        $this->reset_frequency = 'yearly';
        $this->current_sequence = 0;
        $this->is_active = true;
    }

    public function getSimulatedOutputProperty(): string
    {
        return app(LetterNumberService::class)->preview(
            $this->simulatedPattern ?: '{SEQ:3}/DOC/{PREFIX}/{ROMAN_MONTH}/{TAHUN}',
            $this->simulatedPrefix ?: 'INSTANSI',
            max(1, (int) $this->simulatedSeq),
            now(),
            $this->simulatedCode ?: 'DOC',
            3
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getResetFrequencyOptionsProperty(): array
    {
        return [
            ['value' => 'yearly', 'label' => 'Tahunan (Reset setiap 1 Januari)'],
            ['value' => 'monthly', 'label' => 'Bulanan (Reset setiap tanggal 1)'],
            ['value' => 'daily', 'label' => 'Harian (Reset setiap tengah malam)'],
            ['value' => 'never', 'label' => 'Tidak Pernah Reset (Counter terus naik)'],
        ];
    }

    public function render()
    {
        $formats = $this->readyToLoad ? LetterFormat::orderBy('name')->get() : collect();
        $canManage = auth()->user() instanceof User
            && Gate::forUser(auth()->user())->allows('create', LetterFormat::class);

        return view('livewire.system.letter-format.letter-format-index', [
            'formats' => $formats,
            'simulatedOutput' => $this->simulatedOutput,
            'resetFrequencyOptions' => $this->resetFrequencyOptions,
            'canManage' => $canManage,
        ])->layout('layouts.base')->layoutData(['title' => 'Format Penomoran Surat']);
    }

    protected function authorizeViewAccess(): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403, 'Akses ditolak.');
        }

        Gate::forUser($user)->authorize('viewAny', LetterFormat::class);
    }

    protected function authorizeManageAccess(string $ability, ?LetterFormat $format = null): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403, 'Akses ditolak.');
        }

        Gate::forUser($user)->authorize($ability, $format ?? LetterFormat::class);
    }
}
