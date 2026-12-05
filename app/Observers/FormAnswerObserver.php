<?php

namespace App\Observers;

use App\Models\DinamisForm\FormAnswer;

class FormAnswerObserver
{
    protected array $actions = [];

    public function __construct()
    {
        $this->actions = [
            // Generic form sync actions can be registered here
        ];
    }

    public function saving(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->saving($formAnswer);
        }
    }

    public function created(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->created($formAnswer);
        }
    }

    public function updated(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->updated($formAnswer);
        }
    }

    public function deleted(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->deleted($formAnswer);
        }
    }

    public function restored(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->restored($formAnswer);
        }
    }

    public function forceDeleted(FormAnswer $formAnswer): void
    {
        foreach ($this->actions as $action) {
            $action->forceDeleted($formAnswer);
        }
    }
}
