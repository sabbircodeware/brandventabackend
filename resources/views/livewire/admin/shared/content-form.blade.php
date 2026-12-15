<div class="max-w-[1600px] w-full mx-auto flex-1">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.'.$resource) }}" wire:navigate>
            Back
        </flux:button>
    @endpush

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_340px] items-start">

    <x-admin-section-card variant="postbox" :title="$label.' Details'" :collapsible="false" class="w-full">

        <x-admin-locale-tabs>
            @foreach (\App\Support\Locale::translatable() as $language)
                <x-admin-locale-panel :code="$language->code">
                    <flux:field>
                        <flux:label :badge="$language->code">
                            Name
                            @if ($language->code === $this->primaryLocale)<span class="text-red-500 ml-0.5">*</span>@endif
                        </flux:label>
                        <flux:input wire:model.live.debounce.400ms="name.{{ $language->code }}"
                            placeholder="{{ $language->code === $this->primaryLocale ? $label.' name' : $label.' name ('.($language->native_name ?: $language->name).')' }}" />
                        @if ($language->code === $this->primaryLocale)<flux:error name="name.{{ $language->code }}" />@endif
                    </flux:field>

                    <flux:field class="mt-4">
                        <flux:label :badge="$language->code">Description</flux:label>
                        <flux:textarea wire:model="description.{{ $language->code }}" rows="4"
                            placeholder="{{ $language->code === $this->primaryLocale ? 'Description' : 'Description ('.($language->native_name ?: $language->name).')' }}" />
                        <flux:error name="description.{{ $language->code }}" />
                    </flux:field>
                </x-admin-locale-panel>
            @endforeach

            <flux:field>
                <flux:label>Slug<x-field-hint text="Leave blank to auto-generate from the primary language's name" /></flux:label>
                <flux:input wire:model.live.debounce.400ms="slug" placeholder="auto-generated-from-name" />
                <flux:error name="slug" />
            </flux:field>
        </x-admin-locale-tabs>

        {{-- Footer --}}
        <div class="-mx-3 -mb-3 mt-4 flex items-center gap-3 flex-wrap rounded-b-[3px] border-t border-zinc-200 bg-zinc-50 px-3 py-3 dark:border-zinc-700 dark:bg-zinc-800/40">
            <x-admin-save-button :label="($recordId ? 'Update ' : 'Create ').$label" />
        </div>

    </x-admin-section-card>

    <aside class="space-y-4">
        <x-admin-section-card variant="postbox" :title="$label.' Image'" :collapsible="false" class="w-full">
            <x-media-picker model="featuredImage" :label="$label.' Image'" size-hint="1200 × 675" placeholder="Select an image from library" mimes="jpg,jpeg,png,webp,avif,svg" only-images dropzone />
        </x-admin-section-card>

        @if ($resource === 'case-studies')
        <x-admin-section-card variant="postbox" title="Services" :collapsible="false" class="w-full">
            <flux:field x-data="{ q: '' }">
                <flux:label>
                    Pick every service this case study covers
                    <span class="ml-2 text-xs font-normal text-zinc-400" x-text="$wire.serviceIds.length ? $wire.serviceIds.length + ' selected' : ''"></span>
                </flux:label>
                <input type="text" x-model="q" placeholder="Search services…"
                    class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm placeholder:text-zinc-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
                <div class="max-h-56 overflow-y-auto rounded-lg border border-zinc-200 p-3 space-y-2">
                    @forelse ($services as $service)
                        <label wire:key="case-study-service-{{ $service->id }}"
                            x-show="! q || @js(mb_strtolower((string) $service->name)).includes(q.toLowerCase())"
                            class="flex items-center gap-2 text-sm text-zinc-700 cursor-pointer">
                            <input type="checkbox" wire:model="serviceIds" value="{{ $service->id }}"
                                class="w-4 h-4 rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500" />
                            {{ $service->name }}
                        </label>
                    @empty
                        <p class="text-sm text-zinc-400">No services yet.</p>
                    @endforelse
                </div>
                <flux:error name="serviceIds" />
                <flux:error name="serviceIds.*" />
            </flux:field>
        </x-admin-section-card>
        @endif
    </aside>

    </div>

    <livewire:admin.media-library.picker-modal key="content-form-picker-modal" />
</div>
