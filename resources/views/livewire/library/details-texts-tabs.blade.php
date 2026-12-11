{{-- A library file's texts in language tabs; an image's tab is marked while its alt text is blank. --}}
<x-lynx-admin::ui.tabs :value="$languages[0]['code']" class="gap-3" data-media-text-tabs>
    <x-lynx-admin::ui.tabs-list variant="compact" aria-label="{{ __('lynx-admin::editor.field.languages') }}">
        @foreach ($languages as $language)
            @php($code = $language['code'])
            <x-lynx-admin::ui.tabs-trigger :value="$code" data-media-text-tab="{{ $code }}">
                {{ $language['label'] }}
                @if ($file->isImage())
                    <span class="bg-destructive size-1.5 rounded-full"
                        x-show="! ($wire.alt[@js($code)] ?? '').trim()"
                        @if (blank($alt[$code] ?? null)) data-media-alt-blank="{{ $code }}" @else style="display: none" @endif
                        title="{{ __('lynx-media::admin.library.alt_blank') }}"><span class="sr-only">{{ __('lynx-media::admin.library.alt_blank') }}</span></span>
                @endif
            </x-lynx-admin::ui.tabs-trigger>
        @endforeach
    </x-lynx-admin::ui.tabs-list>
    @foreach ($languages as $language)
        <div role="tabpanel" :id="$id('blat-tabpanel', @js($language['code']))" :aria-labelledby="$id('blat-tab', @js($language['code']))" x-show="tab === @js($language['code'])" @if (! $loop->first) x-cloak @endif>
            @include('lynx-media::livewire.library.details-texts')
        </div>
    @endforeach
</x-lynx-admin::ui.tabs>
