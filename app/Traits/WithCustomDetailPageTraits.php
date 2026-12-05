<?php

namespace App\Traits;

use Livewire\Attributes\On;

trait WithCustomDetailPageTraits
{
    use WithCustomTraits;

    public $data;

    public $fieldGroups = [];

    public $fieldLabels = [];

    #[On('keyPressed')]
    public function keyPressed($key)
    {
        if ($key === 'ArrowLeft') {
            $this->decreaseId();
        } elseif ($key === 'ArrowRight') {
            $this->increaseId();
        }
    }

    public function decreaseId()
    {
        $modelClass = $this->resolveModelClass($this->model);
        $query = $modelClass::query();

        $this->applyUserRoleFilter($query);
        $query->orderBy('id');

        $datalist = $query->pluck('id')->toArray();
        if ($datalist) {
            $currentIndex = array_search($this->data->id, $datalist);
            $totalData = count($datalist);

            if ($currentIndex === false) {
                $previousIndex = 0;
            } elseif ($currentIndex === 0) {
                $previousIndex = $totalData - 1;
            } else {
                $previousIndex = $currentIndex - 1;
            }

            $previousId = $datalist[$previousIndex];
            $this->data = $modelClass::findOrFail($previousId);
            $this->reset('msg_invalid');
            $this->msg_invalid = $this->data->pengajuan->keterangan;
        }

        $this->resetInputKeteranganSesuai();
    }

    private function resolveModelClass(string $modelName): string
    {
        $namespace = 'App\\Models\\';
        $class = $namespace.$modelName;

        if (! class_exists($class)) {
            throw new \InvalidArgumentException("Model class '{$class}' tidak ditemukan.");
        }

        return $class;
    }

    public function increaseId()
    {
        $modelClass = $this->resolveModelClass($this->model);
        $query = $modelClass::query();
        $this->applyUserRoleFilter($query);
        $query->orderBy('id');

        $datalist = $query->pluck('id')->toArray();
        if ($datalist) {
            $currentIndex = array_search($this->data->id, $datalist);
            $totalData = count($datalist);
            if ($currentIndex === $totalData - 1) {
                // Jika data adalah data terakhir, arahkan ke data pertama
                $nextIndex = 0;
            } else {
                $nextIndex = ($currentIndex + 1) % $totalData;
            }
            $nextId = $datalist[$nextIndex];
            $this->data = $modelClass::findOrFail($nextId);
            $this->reset('msg_invalid');
            $this->msg_invalid = $this->data->pengajuan->keterangan;
        }
        $this->resetInputKeteranganSesuai();
    }
}
