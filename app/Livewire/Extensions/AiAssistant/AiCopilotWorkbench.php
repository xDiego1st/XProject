<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\AiAssistant;

use App\Extensions\AiAssistant\Models\AiAssistantLog;
use App\Extensions\AiAssistant\Services\AiCopilotService;
use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class AiCopilotWorkbench extends Component
{
    use WithProgressiveDeferredLoad;

    public string $activeTab = 'audit_query';

    public string $prompt = '';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public function mount(): void
    {
        if (! app(AiCopilotService::class)->isEnabled(Auth::user())) {
            abort(404);
        }

        if (Gate::denies('use', AiAssistantLog::class)) {
            abort(403, 'Anda tidak memiliki izin ai.assistant.use.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['audit_query', 'form_draft', 'docs_search'], true)) {
            $this->activeTab = $tab;
            $this->result = null;
            $this->resetValidation();
        }
    }

    public function runCopilot(): void
    {
        $user = Auth::user();
        if (! $user instanceof User || Gate::denies('use', AiAssistantLog::class)) {
            abort(403);
        }

        $this->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:1500'],
        ]);

        $service = app(AiCopilotService::class);

        $this->result = match ($this->activeTab) {
            'form_draft' => $service->draftFormSchema($this->prompt, $user),
            'docs_search' => $service->searchDocs($this->prompt, $user),
            default => $service->diagnoseAuditQuery($this->prompt, $user),
        };
    }

    public function render()
    {
        $service = app(AiCopilotService::class);
        $recentLogs = ($this->readyToLoad && Schema::hasTable('ai_assistant_logs'))
            ? AiAssistantLog::query()->where('user_id', (int) Auth::id())->orderByDesc('created_at')->limit(8)->get()
            : collect();

        return view('livewire.extensions.ai-assistant.ai-copilot-workbench', [
            'remainingTokens' => $this->readyToLoad ? $service->remainingDailyTokens() : 0,
            'dailyBudget' => (int) config('ai.daily_token_budget', 100000),
            'driver' => (string) config('ai.driver', 'local'),
            'recentLogs' => $recentLogs,
        ])->layout('layouts.base')->layoutData(['title' => 'AI Diagnostics & Copilot (Read-Only)']);
    }
}
