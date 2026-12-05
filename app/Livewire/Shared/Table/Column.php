<?php

namespace App\Livewire\Shared\Table;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Closure;

class Column
{
    protected string $key;

    protected string $label;

    protected bool $sortable = false;

    protected bool $searchable = false;

    protected string $align = 'left';  // left, center, right

    protected ?string $badgeMethod = null;

    protected ?string $dateFormat = null;

    protected ?string $permission = null;

    protected bool $isAction = false;

    protected ?string $view = null;

    protected ?Closure $formatCallback = null;

    protected ?string $classes = null;

    public function __construct(string $key, string $label)
    {
        $this->key = $key;
        $this->label = $label;
    }

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public static function actions(string $label = 'Aksi'): self
    {
        $col = new self('_actions', $label);
        $col->isAction = true;
        $col->align = 'center';

        return $col;
    }

    public function sortable(bool $sortable = true): self
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function searchable(bool $searchable = true): self
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function align(string $align): self
    {
        $this->align = $align;

        return $this;
    }

    public function badge(?string $badgeMethod = null): self
    {
        $this->badgeMethod = $badgeMethod ?: 'default';

        return $this;
    }

    public function dateTimeFormat(string $format): self
    {
        $this->dateFormat = $format;

        return $this;
    }

    public function permission(?string $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    public function view(string $view): self
    {
        $this->view = $view;

        return $this;
    }

    public function format(Closure $callback): self
    {
        $this->formatCallback = $callback;

        return $this;
    }

    public function classes(string $classes): self
    {
        $this->classes = $classes;

        return $this;
    }

    // Getters
    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function getAlign(): string
    {
        return $this->align;
    }

    public function getBadgeMethod(): ?string
    {
        return $this->badgeMethod;
    }

    public function getDateFormat(): ?string
    {
        return $this->dateFormat;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function isAction(): bool
    {
        return $this->isAction;
    }

    public function getView(): ?string
    {
        return $this->view;
    }

    public function getClasses(): ?string
    {
        return $this->classes;
    }

    public function renderValue($row)
    {
        if ($this->formatCallback) {
            return ($this->formatCallback)(data_get($row, $this->key), $row);
        }

        $val = data_get($row, $this->key);

        if ($this->dateFormat && $val) {
            return $val instanceof CarbonInterface
                ? $val->format($this->dateFormat)
                : Carbon::parse($val)->format($this->dateFormat);
        }

        return $val;
    }
}
