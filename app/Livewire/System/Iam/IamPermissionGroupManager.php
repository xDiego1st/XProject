<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamPermissionGroupItem;
use App\Models\Permission;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamPermissionGroupManager extends Component
{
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
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $relation = Schema::hasTable('iam_permission_group_items') ? 'items' : 'permissions';
        $this->groups = IamPermissionGroup::withCount($relation)->orderBy('sort_order')->get()->toArray();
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

        // Remove items first
        if (Schema::hasTable('iam_permission_group_items')) {
            IamPermissionGroupItem::where('group_id', $id)->delete();
        } else {
            Permission::where('group_id', $id)->update(['group_id' => null]);
        }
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
