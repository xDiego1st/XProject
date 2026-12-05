<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface WorkflowSubjectContract
{
    public function getWorkflowSubjectType(): string;

    public function getWorkflowSubjectId(): int|string;

    /**
     * @param  array<string, mixed>  $context
     */
    public function onWorkflowStateChanged(?string $fromState, string $toState, array $context = []): void;
}
