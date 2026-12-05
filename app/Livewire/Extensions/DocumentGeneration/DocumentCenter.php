<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DocumentGeneration;

use App\Extensions\DocumentGeneration\Models\DocumentTemplate;
use App\Extensions\DocumentGeneration\Models\GeneratedDocument;
use App\Extensions\DocumentGeneration\Services\DocumentGenerationService;
use App\Models\LetterFormat;
use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class DocumentCenter extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    #[Url(as: 'tab')]
    public string $activeTab = 'documents';

    public string $search = '';

    // Template Modal
    public bool $showTemplateModal = false;

    public ?int $editingTemplateId = null;

    public string $tplName = '';

    public string $tplCode = '';

    public string $tplLetterFormatCode = '';

    public string $tplBodyHtml = '<p>Kepada Yth. <strong>{{recipient_name}}</strong>,</p><p>Dengan ini kami menerbitkan dokumen resmi bernomor <strong>{{document_number}}</strong> pada tanggal {{generated_date}}.</p>';

    public bool $tplIncludeSignature = true;

    // Generate Document Modal
    public bool $showGenerateModal = false;

    public string $genTemplateId = '';

    public string $genTitle = '';

    public string $genRecipientName = '';

    public string $genNotes = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', DocumentTemplate::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Document Center.');
        }

        if (! in_array($this->activeTab, ['documents', 'templates'], true)) {
            $this->activeTab = 'documents';
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['documents', 'templates'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function openTemplateModal(?int $id = null): void
    {
        if (Gate::denies('create', DocumentTemplate::class)) {
            abort(403);
        }

        $this->resetValidation();
        if ($id !== null) {
            $tpl = DocumentTemplate::query()->findOrFail($id);
            $this->editingTemplateId = $tpl->id;
            $this->tplName = (string) $tpl->name;
            $this->tplCode = (string) $tpl->code;
            $this->tplLetterFormatCode = (string) ($tpl->letter_format_code ?? '');
            $this->tplBodyHtml = (string) $tpl->body_html;
            $this->tplIncludeSignature = (bool) $tpl->include_signature;
        } else {
            $this->editingTemplateId = null;
            $this->tplName = '';
            $this->tplCode = '';
            $this->tplLetterFormatCode = '';
            $this->tplBodyHtml = '<p>Kepada Yth. <strong>{{recipient_name}}</strong>,</p><p>Dokumen resmi bernomor <strong>{{document_number}}</strong> diterbitkan pada {{generated_date}}.</p><p>{{notes}}</p>';
            $this->tplIncludeSignature = true;
        }

        $this->showTemplateModal = true;
    }

    public function closeTemplateModal(): void
    {
        $this->showTemplateModal = false;
    }

    public function saveTemplate(): void
    {
        if (Gate::denies('create', DocumentTemplate::class)) {
            abort(403);
        }

        if (trim($this->tplCode) === '' && trim($this->tplName) !== '') {
            $this->tplCode = strtoupper(Str::slug($this->tplName, '_'));
        }

        $uniqueRule = $this->editingTemplateId
            ? 'unique:document_templates,code,'.$this->editingTemplateId
            : 'unique:document_templates,code';

        $this->validate([
            'tplName' => ['required', 'string', 'min:3', 'max:160'],
            'tplCode' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[A-Za-z0-9_\-]+$/', $uniqueRule],
            'tplBodyHtml' => ['required', 'string', 'min:10', 'max:20000'],
        ]);

        $payload = [
            'name' => trim($this->tplName),
            'code' => strtoupper(trim($this->tplCode)),
            'letter_format_code' => trim($this->tplLetterFormatCode) !== '' ? strtoupper(trim($this->tplLetterFormatCode)) : null,
            'body_html' => $this->tplBodyHtml,
            'variables' => ['recipient_name', 'notes', 'document_number', 'generated_date'],
            'include_signature' => $this->tplIncludeSignature,
            'is_active' => true,
        ];

        if ($this->editingTemplateId) {
            DocumentTemplate::query()->findOrFail($this->editingTemplateId)->update($payload);
            $msg = 'Template dokumen berhasil diperbarui.';
        } else {
            $payload['created_by'] = Auth::id();
            DocumentTemplate::query()->create($payload);
            $msg = 'Template dokumen baru berhasil disimpan.';
        }

        $this->showTemplateModal = false;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: $msg);
    }

    public function openGenerateModal(?int $templateId = null): void
    {
        if (Gate::denies('create', DocumentTemplate::class)) {
            abort(403);
        }

        $this->reset(['genTitle', 'genRecipientName', 'genNotes']);
        $this->genTemplateId = $templateId ? (string) $templateId : '';
        $this->resetValidation();
        $this->showGenerateModal = true;
    }

    public function closeGenerateModal(): void
    {
        $this->showGenerateModal = false;
    }

    public function generateDocument(): void
    {
        $actor = Auth::user();
        if (! $actor instanceof User || Gate::denies('create', DocumentTemplate::class)) {
            abort(403);
        }

        $this->validate([
            'genTemplateId' => ['required', 'integer', 'exists:document_templates,id'],
            'genTitle' => ['nullable', 'string', 'max:180'],
            'genRecipientName' => ['required', 'string', 'max:150'],
            'genNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $template = DocumentTemplate::query()->findOrFail((int) $this->genTemplateId);

        $doc = app(DocumentGenerationService::class)->generate(
            template: $template,
            variables: [
                'recipient_name' => trim($this->genRecipientName),
                'notes' => trim($this->genNotes),
            ],
            actor: $actor,
            signer: $actor,
            title: trim($this->genTitle) !== '' ? trim($this->genTitle) : null,
        );

        $this->showGenerateModal = false;
        $this->activeTab = 'documents';
        $this->dispatch('sweet-alert', icon: 'success', title: 'Dokumen Diterbitkan', text: "Dokumen {$doc->document_number} tersimpan aman di vault privat.");
    }

    public function search()
    {
        if ($this->activeTab === 'templates') {
            $query = DocumentTemplate::query()->withCount('documents');
            if ($this->search !== '') {
                $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where('name', $likeOp, "%{$this->search}%");
            }

            return $query->orderByDesc('created_at');
        }

        $query = GeneratedDocument::query()->with(['template', 'signer', 'generator']);
        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$this->search}%";
            $query->where(static function ($q) use ($likeOp, $term): void {
                $q->where('document_number', $likeOp, $term)->orWhere('title', $likeOp, $term);
            });
        }

        return $query->orderByDesc('generated_at');
    }

    public function render()
    {
        $hasTables = Schema::hasTable('document_templates') && Schema::hasTable('generated_documents');
        $stats = ['templates' => 0, 'generated' => 0, 'signed' => 0, 'today' => 0];
        $records = null;
        $templateOptions = [];
        $letterFormats = [];

        if ($this->readyToLoad && $hasTables) {
            $stats['templates'] = (int) DocumentTemplate::query()->count();
            $stats['generated'] = (int) GeneratedDocument::query()->count();
            $stats['signed'] = (int) GeneratedDocument::query()->whereNotNull('signer_user_id')->count();
            $stats['today'] = (int) GeneratedDocument::query()->where('generated_at', '>=', now()->startOfDay())->count();

            $records = $this->search()->paginate($this->perPage);
            $templateOptions = DocumentTemplate::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();

            if (Schema::hasTable('letter_formats')) {
                $letterFormats = LetterFormat::query()->where('is_active', true)->orderBy('code')->pluck('name', 'code')->all();
            }
        }

        return view('livewire.extensions.document-generation.document-center', [
            'records' => $records,
            'stats' => $stats,
            'templateOptions' => $templateOptions,
            'letterFormats' => $letterFormats,
            'canManage' => Gate::allows('create', DocumentTemplate::class),
        ])->layout('layouts.base')->layoutData(['title' => 'Document Generation Center']);
    }
}
