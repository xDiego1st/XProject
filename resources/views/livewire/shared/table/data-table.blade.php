<div class="space-y-4">
    {{-- Header Controls (Search, Per Page, Actions) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex-1 max-w-sm">
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Ketik untuk mencari data..."
                    class="form-control block w-full rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 pl-9 pr-3 py-2 text-sm focus:border-primary-500 focus:ring-primary-500"
                />
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            {{-- Per Page Dropdown --}}
            <select
                wire:model.live="perPage"
                class="form-select rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 py-2 pl-3 pr-8 text-sm focus:border-primary-500 focus:ring-primary-500"
            >
                <option value="10">10 / hal</option>
                <option value="25">25 / hal</option>
                <option value="50">50 / hal</option>
                <option value="100">100 / hal</option>
            </select>

            {{-- Trash Mode Toggle --}}
            @if(method_exists((new ($this->model())) , 'bootSoftDeletes'))
                <button
                    type="button"
                    wire:click="toggleSwitchTrash"
                    class="px-3 py-2 text-xs font-semibold rounded-lg border transition-colors flex items-center gap-1.5
                        {{ $withTrash
                            ? 'bg-rose-50 text-rose-700 border-rose-300 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'
                            : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-600 dark:hover:bg-slate-700' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>{{ $withTrash ? 'Data Sampah' : 'Sampah' }}</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Selection / Trash Banner --}}
    @if($withTrash)
        <x-custom.table.trash-banner />
    @elseif(!empty($selected))
        <x-custom.table.selection-banner :total="$rows->total()" />
    @endif

    {{-- Main Table Card --}}
    <div class="relative bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-xs overflow-hidden">
        {{-- Loading Progress Bar (Anti-Premature Loading Safe) --}}
        <div wire:loading.delay.shortest wire:target="search,perPage,sortBy,toggleSwitchTrash,selected,selectAll" style="display: none;" class="table-micro-progress"></div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3 text-center">
                            <input
                                type="checkbox"
                                wire:model.live="selectAll"
                                class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                            />
                        </th>

                        @foreach($columns as $column)
                            <th
                                scope="col"
                                class="px-4 py-3 text-{{ $column->getAlign() }} {{ $column->getClasses() }}"
                            >
                                @if($column->isSortable() && !$column->isAction())
                                    <button
                                        type="button"
                                        wire:click="sortBy('{{ $column->getKey() }}')"
                                        class="inline-flex items-center gap-1 group font-semibold uppercase text-slate-700 dark:text-slate-300 hover:text-primary-600 dark:hover:text-primary-400 focus:outline-none"
                                    >
                                        <span>{{ $column->getLabel() }}</span>
                                        <span class="text-slate-400 group-hover:text-primary-500">
                                            @if($sortColumn === $column->getKey())
                                                @if($sortDirection === 'asc')
                                                    <svg class="w-3.5 h-3.5 text-primary-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
                                                @else
                                                    <svg class="w-3.5 h-3.5 text-primary-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                                @endif
                                            @else
                                                <svg class="w-3.5 h-3.5 opacity-40 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                                            @endif
                                        </span>
                                    </button>
                                @else
                                    <span>{{ $column->getLabel() }}</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800">
                    @forelse($rows as $row)
                        <tr
                            wire:key="row-{{ $row->id }}"
                            class="hover:bg-slate-50/75 dark:hover:bg-slate-700/40 transition-colors
                                {{ in_array((string)$row->id, $selected) ? 'bg-primary-50/40 dark:bg-primary-950/20' : '' }}"
                        >
                            <td class="w-10 px-4 py-3 text-center">
                                <input
                                    type="checkbox"
                                    value="{{ $row->id }}"
                                    wire:model.live="selected"
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                />
                            </td>

                            @foreach($columns as $column)
                                <td class="px-4 py-3 text-{{ $column->getAlign() }} text-slate-800 dark:text-slate-200">
                                    @if($column->isAction())
                                        @if($column->getView())
                                            @include($column->getView(), ['row' => $row])
                                        @else
                                            <div class="inline-flex items-center gap-1.5">
                                                @yield('row-actions-' . $row->id)
                                            </div>
                                        @endif
                                    @elseif($column->getView())
                                        @include($column->getView(), ['row' => $row, 'value' => $column->renderValue($row)])
                                    @elseif($column->getBadgeMethod())
                                        <x-shared.badges.status-badge :status="$column->renderValue($row)" />
                                    @else
                                        <span>{{ $column->renderValue($row) ?? '-' }}</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            :colspan="count($columns) + 1"
                            icon="ni-inbox"
                            title="Tidak Ada Data Ditemukan"
                            :description="!empty($search) ? 'Tidak ada data yang cocok dengan kata kunci pencarian Anda.' : 'Belum ada data pada tabel ini.'" />
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Canonical Custom Table Pagination --}}
        <x-custom.table.pagination :paginator="$rows" />
    </div>
</div>

