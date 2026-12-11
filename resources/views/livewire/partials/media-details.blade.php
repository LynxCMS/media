{{-- A file's details, in place of its card while it is edited: focus point, alt text, decorative switch and description per language, language, tags, and the fields its media field lists. --}}
<div class="bg-card grid gap-4 rounded-md border p-4 sm:grid-cols-2" data-media-details="{{ $item['key'] }}">
    <div class="flex items-center justify-between gap-3 sm:col-span-2">
        <span class="truncate text-sm font-medium" title="{{ (string) $item['name'] }}">{{ (string) $item['name'] }}</span>
        <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="$set('editing', null)">{{ __('lynx-media::admin.close') }}</x-lynx-admin::ui.button>
    </div>
    @if ($isImages)
        @php
            // A library file's focus point applies until the editor sets the page's own (ADR-0162).
            $inheritedFocus = $library[$item['file']]['focus'] ?? null;
            $isOwnFocus = ($item['focus'] ?? null) !== null || $inheritedFocus === null;
            $shownFocus = $item['focus'] ?? $inheritedFocus ?? ['x' => 50, 'y' => 50];
        @endphp
        <div class="grid content-start gap-1" data-media-focus-source="{{ $isOwnFocus ? 'own' : 'library' }}">
            <p class="text-sm font-medium">{{ __('lynx-media::admin.focus') }}</p>
            <p class="text-muted-foreground text-xs">{{ $isOwnFocus ? __('lynx-media::admin.focus_help') : __('lynx-media::admin.focus_library') }}</p>
            <div class="relative cursor-crosshair overflow-hidden rounded-md"
                 x-on:click="const r = $el.getBoundingClientRect(); $wire.focus({{ $index }}, (($event.clientX - r.left) / r.width) * 100, (($event.clientY - r.top) / r.height) * 100)">
                <img src="{{ app(\LynxCms\Media\MediaPaths::class)->url((string) $item['file']) }}" alt="" class="w-full">
                <span class="pointer-events-none absolute size-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-primary/70 shadow" style="left: {{ $shownFocus['x'] ?? 50 }}%; top: {{ $shownFocus['y'] ?? 50 }}%"></span>
            </div>
            @if ($inheritedFocus !== null && ($item['focus'] ?? null) !== null && ! $disabled)
                <div>
                    <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="inheritFocus({{ $index }})" data-media-inherit-focus>{{ __('lynx-media::admin.focus_use_library') }}</x-lynx-admin::ui.button>
                </div>
            @endif
        </div>
    @endif
    @includeWhen($isVideos, 'lynx-media::livewire.partials.media-video-details')
    @if ($isImages || $isPerLanguage)
        <div class="grid content-start gap-3">
            @if ($isImages)
                @include('lynx-media::livewire.partials.media-texts', ['name' => 'alt', 'placeholders' => $library[$item['file']]['alt'] ?? [], 'rows' => 1, 'label' => __('lynx-media::admin.alt'), 'labelKey' => 'lynx-media::admin.alt_language', 'help' => __('lynx-media::admin.alt_help')])
                @php
                    $libraryDecorative = $library[$item['file']]['decorative'] ?? null;
                    $ownDecorative = $item['decorative'] ?? null;
                    $isLibraryDecorative = $ownDecorative === null && $libraryDecorative !== null;
                @endphp
                <div class="grid gap-1" data-media-decorative-source="{{ $isLibraryDecorative ? 'library' : 'own' }}">
                    <label class="flex items-start gap-2 text-sm">
                        <x-lynx-admin::ui.switch :checked="(bool) ($ownDecorative ?? $libraryDecorative)" :disabled="$disabled" wire:click="toggleDecorative({{ $index }})" wire:key="decorative-{{ $item['key'] }}-{{ var_export($ownDecorative, true) }}" />
                        <span class="grid gap-0.5"><span class="font-medium">{{ __('lynx-media::admin.decorative') }}</span><span class="text-muted-foreground text-xs">{{ $isLibraryDecorative ? __('lynx-media::admin.decorative_library') : __('lynx-media::admin.decorative_help') }}</span></span>
                    </label>
                    @if ($libraryDecorative !== null && $ownDecorative !== null && ! $disabled)
                        <div>
                            <x-lynx-admin::ui.button variant="outline" size="xs" type="button" wire:click="inheritDecorative({{ $index }})" data-media-inherit-decorative>{{ __('lynx-media::admin.decorative_use_library') }}</x-lynx-admin::ui.button>
                        </div>
                    @endif
                </div>
            @endif
            @if ($isPerLanguage)
                <label class="grid gap-1 text-sm">
                    <span class="font-medium">{{ __('lynx-media::admin.language') }}</span>
                    <select class="blat-select" wire:model.live="items.{{ $index }}.language">
                        <option value="">{{ __('lynx-media::admin.every_language') }}</option>
                        @foreach ($languages as $option)
                            <option value="{{ $option['code'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>
    @endif
    {{-- Full width: the description, the fields the media field lists for each file (ADR-0160) as a repeater item shows its own, and the tags after them. --}}
    <div class="grid grid-cols-12 gap-3 sm:col-span-2">
        <div class="col-span-12">
            @include('lynx-media::livewire.partials.media-texts', ['name' => 'description', 'placeholders' => $library[$item['file']]['description'] ?? [], 'rows' => 2, 'label' => __('lynx-media::admin.description'), 'labelKey' => 'lynx-media::admin.description_language'])
            @includeWhen($isAudio, 'lynx-media::livewire.partials.media-texts', ['name' => 'transcript', 'placeholders' => $library[$item['file']]['transcript'] ?? [], 'rows' => 8, 'label' => __('lynx-media::admin.audio.transcript'), 'labelKey' => 'lynx-media::admin.audio.transcript_language', 'help' => __('lynx-media::admin.audio.transcript_help')])
        </div>
        @foreach ($subfields as $subfield)
            <x-lynx-admin::editor.subfield :field="$this->field" :index="$index" :subfield="$subfield"
                :model="'items.'.$index.'.fields.'.$subfield->name()"
                :values="(array) ($item['fields'][$subfield->name()] ?? [])"
                :disabled="$disabled" :page-id="$pageId" />
        @endforeach
        {{-- A div, not a label: a button inside a label would take its clicks from the input. --}}
        <div class="col-span-12 grid content-start gap-1 text-sm sm:col-span-6">
            <div class="flex items-center gap-1.5">
                <label for="media-tags-{{ $item['key'] }}" class="font-medium">{{ __('lynx-media::admin.tags') }}</label>
                <x-lynx-admin::hint side="top" :label="__('lynx-media::admin.tags_hint_label')" data-tags-hint>{{ __('lynx-media::admin.tags_hint') }}</x-lynx-admin::hint>
            </div>
            <input id="media-tags-{{ $item['key'] }}" type="text" class="blat-input" wire:model="items.{{ $index }}.tags" placeholder="{{ $allowedTags !== [] ? implode(', ', $allowedTags) : __('lynx-media::admin.tags_placeholder') }}">
        </div>
    </div>
</div>
