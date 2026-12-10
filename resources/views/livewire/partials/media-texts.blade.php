{{-- A file's text per language (its alt text or description), with compact language tabs. A library file's own text shows as the placeholder: the page reads it while its own is empty (ADR-0162). --}}
<div class="grid gap-1">
    <span class="text-sm font-medium">{{ $label }}</span>
    @isset($help)
        <p class="text-muted-foreground text-xs">{{ $help }}</p>
    @endisset
    @if (array_filter($placeholders ?? []) !== [])
        <p class="text-muted-foreground text-xs" data-media-library-text>{{ __('lynx-media::admin.text_library') }}</p>
    @endif
    <x-lynx-admin::ui.tabs :value="$languages[0]['code']" class="gap-1">
        @if (count($languages) > 1)
            <x-lynx-admin::ui.tabs-list variant="compact" aria-label="{{ __('lynx-media::admin.languages') }}">
                @foreach ($languages as $language)
                    <x-lynx-admin::ui.tabs-trigger :value="$language['code']">{{ $language['label'] }}</x-lynx-admin::ui.tabs-trigger>
                @endforeach
            </x-lynx-admin::ui.tabs-list>
        @endif
        @foreach ($languages as $language)
            <div role="tabpanel" :id="$id('blat-tabpanel', @js($language['code']))" :aria-labelledby="$id('blat-tab', @js($language['code']))" x-show="tab === @js($language['code'])" @if (! $loop->first) x-cloak @endif>
                <textarea rows="{{ $rows }}" class="blat-textarea" wire:model="items.{{ $index }}.{{ $name }}.{{ $language['code'] }}" aria-label="{{ __($labelKey, ['language' => $language['label']]) }}" @if (($placeholders[$language['code']] ?? '') !== '') placeholder="{{ $placeholders[$language['code']] }}" @endif></textarea>
            </div>
        @endforeach
    </x-lynx-admin::ui.tabs>
</div>
