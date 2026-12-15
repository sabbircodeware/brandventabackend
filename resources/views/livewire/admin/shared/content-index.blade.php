<div>

    <div class="mb-3 flex items-center justify-between gap-4 flex-wrap">
        <div>
            @include('partials._admin-breadcrumbs', ['routeName' => 'admin.'.$resource, 'title' => $pluralLabel])
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if (count($selectedIds) > 0)
                {{-- Not wrapped in .page-header-actions (see below) — that class
                     forces every button inside it to the solid blue "primary
                     action" look (resources/css/app.css), which would swallow
                     Delete's red/danger and Export's outline styling. --}}
                <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmBulkDelete">
                    Delete ({{ count($selectedIds) }})
                </flux:button>
            @endif
            {{-- .page-header-actions restores the solid blue "primary action"
                 look this button had when it lived in @push('page-header-actions')
                 (see resources/css/app.css). --}}
            <div class="page-header-actions flex items-center gap-2 shrink-0">
                @can('access-admin-system')
                    <flux:button variant="ghost" size="sm" icon="cog-6-tooth"
                        x-on:click="$dispatch('open-modal', { name: 'module-settings-menu' })">
                        Settings
                    </flux:button>
                @endcan
                <flux:button variant="ghost" size="sm" icon="plus" href="{{ route('admin.'.$resource.'.create') }}" wire:navigate>
                    New {{ strtolower($label) }}
                </flux:button>
            </div>
        </div>
    </div>

<div class="bg-white rounded-[5px] shadow-sm overflow-hidden">

    {{-- Toolbar --}}
    <div class="flex items-center gap-3 p-4 flex-wrap">
        <x-per-page-select :options="$this->perPageOptions()" />
        <select wire:model.live="statusFilter"
            class="px-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 bg-white appearance-none pr-8 min-w-[140px] transition-all"
            style="background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%23aaa' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E&quot;);background-repeat:no-repeat;background-position:right 10px center">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
        <div class="relative max-w-xs ml-auto">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-600" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search {{ strtolower($pluralLabel) }}…"
                class="w-full pl-9 pr-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition-all" />
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <div class="border border-zinc-100 rounded-lg">
            <table class="w-full divide-y divide-gray-200" style="table-layout:fixed">
                <colgroup>
                    <col style="width:6%">
                    <col style="width:9%">
                    <col style="width:25%">
                    @if ($resource === 'case-studies')<col style="width:22%">@endif
                    <col style="width:13%">
                    <col style="width:14%">
                    <col style="width:15%">
                </colgroup>
                <thead>
                    <tr class="bg-zinc-50">
                        <th class="px-2 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider w-8 admin-id-column">#</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Image</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Name</th>
                        @if ($resource === 'case-studies')
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Services</th>
                        @endif
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Created by</th>
                        <th class="sticky right-0 z-10 bg-zinc-50 border-l border-zinc-100 px-4 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($records as $record)
                        @php
                            $isSelected = in_array($record->id, $selectedIds, true);
                            $bulkActive = count($selectedIds) > 0;
                        @endphp
                        <tr wire:key="record-{{ $record->id }}"
                            class="group/row hover:bg-indigo-50/30 transition-colors cursor-default {{ $isSelected ? 'bg-indigo-50 ring-1 ring-inset ring-indigo-300' : '' }}"
                            @contextmenu.prevent="$el.querySelector('[data-actions-trigger]')?.click()"
                            @click="if ($event.ctrlKey || $event.metaKey) { $event.preventDefault(); $wire.toggleSelect({{ $record->id }}) }">

                            {{-- ID, or the selection checkbox while bulk mode is active. --}}
                            <td class="px-2 py-2 text-center text-xs text-zinc-500">
                                @if ($bulkActive)
                                    <input type="checkbox" wire:click="toggleSelect({{ $record->id }})" @checked($isSelected)
                                        aria-label="Select row" class="w-4 h-4 rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                @else
                                    <x-copy-text :text="$record->id" class="text-xs text-zinc-500">{{ $record->id }}</x-copy-text>
                                @endif
                            </td>

                            {{-- Image --}}
                            <td class="px-4 py-2">
                                @if ($record->featured_image)
                                    <img src="{{ $record->featured_image }}" alt="{{ $record->getTranslation('name', 'en', false) }}" class="h-8 w-8 rounded-md object-cover border border-zinc-200" />
                                @else
                                    <div class="h-8 w-8 rounded-md bg-zinc-100 flex items-center justify-center text-zinc-300">
                                        <flux:icon.photo class="size-4" />
                                    </div>
                                @endif
                            </td>

                            {{-- Name + slug (slug below, click to copy) --}}
                            <td class="px-4 py-2">
                                <div class="font-medium text-zinc-900 text-sm leading-snug"
                                    @if ($record->getTranslation('name', 'bn', false))
                                        title="{{ $record->getTranslation('name', 'en', false) }} — {{ $record->getTranslation('name', 'bn', false) }}"
                                    @endif>
                                    <x-truncate :text="$record->getTranslation('name', 'en', false)" />
                                </div>
                                <div class="mt-0.5">
                                    <x-copy-text :text="$record->slug" class="font-mono text-[11px] text-zinc-500 block">
                                        <x-truncate :text="$record->slug" />
                                    </x-copy-text>
                                </div>
                            </td>

                            @if ($resource === 'case-studies')
                                <td class="px-4 py-2">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($record->services as $svc)
                                            <span class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">{{ $svc->name }}</span>
                                        @empty
                                            <span class="text-sm text-zinc-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                            @endif

                            {{-- Status --}}
                            <td class="px-4 py-2">
                                @if ($record->status === 'active')
                                    <button type="button" wire:click="toggleStatus({{ $record->id }})"
                                        aria-label="Deactivate"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-600 border border-green-200 cursor-pointer hover:bg-green-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Active
                                    </button>
                                @else
                                    <button type="button" wire:click="toggleStatus({{ $record->id }})"
                                        aria-label="Activate"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600 border border-red-200 cursor-pointer hover:bg-red-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Inactive
                                    </button>
                                @endif
                            </td>

                            {{-- Created by --}}
                            <td class="px-4 py-2 text-sm text-zinc-500">
                                {{ $record->creator?->name ?? '—' }}
                            </td>

                            {{-- Actions — disabled while a bulk selection is active, so the
                                 per-row actions can't conflict with the bulk toolbar above. --}}
                            <td class="sticky right-0 z-10 bg-white group-hover/row:bg-indigo-100 border-l border-zinc-100 px-4 py-2">
                                <x-admin-row-actions :actions="[
                                    ['href' => route('admin.'.$resource.'.edit', $record->id), 'icon' => 'pencil', 'label' => 'Edit', 'color' => 'primary', 'disabled' => $bulkActive],
                                    $record->page && ! $bulkActive
                                        ? ['href' => route('admin.pages.edit', $record->page->id), 'icon' => 'document', 'label' => 'Page', 'color' => 'secondary']
                                        : ['icon' => 'document', 'label' => 'Page', 'color' => 'secondary', 'disabled' => true],
                                    ['wireClick' => 'openPuckEditor(' . $record->id . ')', 'icon' => 'squares', 'label' => 'Puck', 'color' => 'cyan-500', 'disabled' => $bulkActive],
                                    ['wireClick' => 'confirmDelete(' . $record->id . ')', 'icon' => 'trash', 'label' => 'Delete', 'color' => 'rose-500', 'disabled' => $bulkActive],
                                ]" />
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $resource === 'case-studies' ? 7 : 6 }}" class="px-6 py-16 text-center">
                                <flux:icon.photo class="w-10 h-10 text-zinc-200 mx-auto mb-3" />
                                <p class="text-sm text-zinc-600">No {{ strtolower($pluralLabel) }} found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="px-6 py-3">
        {{ $records->links() }}
    </div>

    {{-- Delete Modal --}}
    <flux:modal name="content-delete" class="md:w-80"
        x-on:open-modal.window="if ($event.detail.name === 'content-delete') $flux.modal('content-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'content-delete') $flux.modal('content-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>Delete {{ strtolower($label) }}?</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">This action cannot be undone. Its page is deleted with it.
            </flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="delete"
                    class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors border-none cursor-pointer">
                    Delete
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    {{-- Bulk Delete Modal --}}
    <flux:modal name="content-bulk-delete" class="md:w-80"
        x-on:open-modal.window="if ($event.detail.name === 'content-bulk-delete') $flux.modal('content-bulk-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'content-bulk-delete') $flux.modal('content-bulk-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>Delete {{ count($selectedIds) }} {{ \Illuminate\Support\Str::plural(strtolower($label), count($selectedIds)) }}?</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">This action cannot be undone. Their pages are deleted with them.
            </flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="bulkDelete"
                    class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors border-none cursor-pointer">
                    Delete
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>


</div>

    @include('partials._admin-settings-menu', ['title' => $label.' settings', 'items' => [
        ['pages-listing-settings', 'document-text', 'Pages list', 'Show these pages on the Pages screen'],
    ]])
    @include('partials._admin-pages-listing-modal', ['types' => [$pageType]])

</div>
