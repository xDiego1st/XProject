<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Permission;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamPermissionGroupManager extends Component
{
    use WithProgressiveDeferredLoad;

    public $groups = [];

    public $name = '';

    public $display_name = '';

    public $icon = 'ni ni-layers';

    public $color = 'primary';

    #[Locked]
    public $editId = null;

    public bool $isEmbedded = false;

    protected $rules = [
        'name' => 'required|string|max:100|unique:iam_permission_groups,name',
        'display_name' => 'required|string|max:150',
        'icon' => 'required|string|max:50',
        'color' => 'required|string|max:20',
    ];

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadGroups();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $this->groups = IamPermissionGroup::withCount('permissions')->orderBy('sort_order')->get()->toArray();
    }

    public function save()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        if ($this->editId) {
            $this->rules['name'] = 'required|string|max:100|unique:iam_permission_groups,name,'.$this->editId;
        }

        $this->validate();

        if ($this->editId) {
            $group = IamPermissionGroup::findOrFail($this->editId);
            $group->update([
                'name' => $this->name,
                'display_name' => $this->display_name,
                'icon' => $this->icon,
                'color' => $this->color,
                'updated_by' => auth()->id(),
            ]);
            $msg = 'Group berhasil diperbarui.';
        } else {
            $maxOrder = IamPermissionGroup::max('sort_order') ?? 0;
            IamPermissionGroup::create([
                'name' => $this->name,
                'display_name' => $this->display_name,
                'icon' => $this->icon,
                'color' => $this->color,
                'sort_order' => $maxOrder + 1,
                'created_by' => auth()->id(),
            ]);
            $msg = 'Group berhasil dibuat.';
        }

        $this->reset(['name', 'display_name', 'icon', 'color', 'editId']);
        $this->loadGroups();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: $msg);
    }

    public function edit($id)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $group = IamPermissionGroup::findOrFail($id);
        $this->editId = $group->id;
        $this->name = $group->name;
        $this->display_name = $group->display_name;
        $this->icon = $group->icon;
        $this->color = $group->color;
    }

    public function delete($id)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $group = IamPermissionGroup::findOrFail($id);

        // Detach permissions from this group before deleting
        Permission::where('group_id', $id)->update(['group_id' => null]);
        $group->delete();

        $this->loadGroups();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Group berhasil dihapus.');
    }

    public function reorder($orderedIds)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        foreach ($orderedIds as $index => $id) {
            IamPermissionGroup::where('id', $id)->update(['sort_order' => $index + 1]);
        }
        $this->loadGroups();
    }

    public function render()
    {
        $view = view('livewire.system.iam.iam-permission-group-manager');

        if (! $this->isEmbedded) {
            $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Permission Groups']);
        }

        return $view;
    }
}
