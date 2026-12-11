{{--
    zoom: the picture a zoom button opened, shown at full size in the field's one dialog. Its id is
    lower case: HTML lowers the dialog's event listener name, and Livewire ids have capitals.
    keys: the files' item keys, so a field address naming one (lynx-open-item) opens its details.
--}}
@php
    $zoomDialog = $this->zoomDialog();
@endphp
<div class="grid gap-3" x-data="{ zoom: { url: '', name: '', video: false, audio: false }, keys: @js(array_column($items, 'key')) }"
     x-on:lynx-open-item.window="if (keys.includes($event.detail)) $wire.openDetails($event.detail)">
    @if ($isPerLanguage && count($languages) > 1)
        {{-- A file per language (ADR-0150): a tab per language, with its own files and those every language shares. --}}
        @php
            $own = array_filter($items, fn ($item) => ($item['language'] ?? '') === $language);
            $shared = array_filter($items, fn ($item) => ($item['language'] ?? '') === '');
            $languageLabel = collect($languages)->firstWhere('code', $language)['label'] ?? $language;
            // "PT image" on a field with one file, "PT images" on others.
            $groupTitle = trans_choice($isImages ? 'lynx-media::admin.language_images' : 'lynx-media::admin.language_files', $multiple ? 2 : 1, ['language' => $languageLabel]);
        @endphp
        <div class="flex flex-wrap items-center gap-1" role="group" aria-label="{{ __('lynx-media::admin.languages') }}" data-media-languages>
            @foreach ($languages as $tab)
                @php
                    $hasOwn = collect($items)->contains(fn ($item) => ($item['language'] ?? '') === $tab['code']);
                @endphp
                <x-lynx-admin::ui.button size="xs" type="button" :variant="$language === $tab['code'] ? 'secondary' : 'ghost'" wire:click="$set('language', {{ Js::from($tab['code']) }})"
                    aria-pressed="{{ $language === $tab['code'] ? 'true' : 'false' }}" data-media-language="{{ $tab['code'] }}">
                    {{ $tab['label'] }}
                    <span aria-hidden="true" @class(['lynx-tab-state', 'is-filled' => $hasOwn])></span>
                </x-lynx-admin::ui.button>
            @endforeach
        </div>
        <section class="grid gap-2" data-media-group="language" aria-label="{{ $groupTitle }}">
            <p class="text-sm font-medium" data-media-group-title>{{ $groupTitle }}</p>
            @if ($own !== [])
                @include('lynx-media::livewire.partials.media-list', ['shown' => $own])
            @elseif ($fallsBackTo !== null)
                <p class="text-muted-foreground text-sm" data-media-fallback>{{ match (true) { $shared !== [] => __('lynx-media::admin.uses_shared'), $fallsBackTo === '' => __('lynx-media::admin.no_language_file'), default => __('lynx-media::admin.falls_back_to', ['language' => $fallsBackTo]) } }}</p>
            @endif
            @if ($canAdd)
                @include('lynx-media::livewire.partials.media-upload', ['model' => 'uploads'])
                @includeWhen($canChoose, 'lynx-media::livewire.partials.media-choose', ['group' => 'language'])
            @endif
        </section>
        <section class="grid gap-2 border-t pt-3" data-media-group="shared" aria-label="{{ __('lynx-media::admin.shared_files') }}">
            <p class="text-sm font-medium">{{ __('lynx-media::admin.shared_files') }}</p>
            @if ($shared !== [])
                @include('lynx-media::livewire.partials.media-list', ['shown' => $shared])
            @endif
            @if ($canAddShared)
                @include('lynx-media::livewire.partials.media-upload', ['model' => 'sharedUploads'])
                @includeWhen($canChoose, 'lynx-media::livewire.partials.media-choose', ['group' => 'shared'])
            @endif
        </section>
    @elseif ($items !== [])
        @include('lynx-media::livewire.partials.media-list', ['shown' => $items])
    @endif

    @if (($isImages || $isVideos || $isAudio) && $items !== [])
        <x-lynx-admin::ui.dialog :id="$zoomDialog" data-media-viewer>
            <x-lynx-admin::ui.dialog-content class="w-max max-w-[calc(100vw-2rem)] gap-3 p-3 sm:max-w-[calc(100vw-4rem)]">
                <x-lynx-admin::ui.dialog-title class="truncate pe-8 text-sm" x-text="zoom.name" />
                @if ($isVideos)
                    <div x-data="lynxVideoFrame" class="grid gap-3">
                        {{-- Drawn only while the dialog is open, so closing it stops the video. --}}
                        <template x-if="open && zoom.video">
                            <video :src="zoom.url" controls autoplay playsinline class="max-h-[calc(100vh-11rem)] max-w-full justify-self-center" data-media-player></video>
                        </template>
                        @unless ($disabled)
                            {{-- A frame of the video as its poster (ADR-0167), stored for the page. --}}
                            <div class="flex flex-wrap items-center gap-3">
                                <x-lynx-admin::ui.button size="sm" variant="outline" type="button" x-on:click="capture(zoom.key)" x-bind:disabled="busy" data-media-use-frame>
                                    <x-lucide-image class="size-4" aria-hidden="true" />
                                    {{ __('lynx-media::admin.video.use_frame') }}
                                </x-lynx-admin::ui.button>
                                <p class="text-muted-foreground text-xs">{{ __('lynx-media::admin.video.use_frame_help') }}</p>
                            </div>
                            <p x-show="failed" x-cloak role="alert" class="text-destructive text-sm">{{ __('lynx-media::admin.video.frame_failed') }}</p>
                            @foreach (collect($errors->get('frameUploads.*'))->flatten() as $message)
                                <p role="alert" class="text-destructive text-sm">{{ $message }}</p>
                            @endforeach
                        @endunless
                    </div>
                @elseif ($isAudio)
                    {{-- Drawn only while the dialog is open, so closing it stops the audio. --}}
                    <template x-if="open && zoom.audio">
                        <audio :src="zoom.url" controls autoplay class="w-[min(32rem,calc(100vw-4rem))]" data-media-audio-player></audio>
                    </template>
                @else
                    <img :src="zoom.url" :alt="zoom.name" class="max-h-[calc(100vh-8rem)] max-w-full justify-self-center object-contain">
                @endif
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif

    @if ($canAdd && ! ($isPerLanguage && count($languages) > 1))
        @include('lynx-media::livewire.partials.media-upload', ['model' => 'uploads'])
        @includeWhen($canChoose, 'lynx-media::livewire.partials.media-choose', ['group' => 'language'])
    @elseif ($pageId === null && ! $disabled)
        <p class="text-muted-foreground text-sm">{{ __($isImages ? 'lynx-media::admin.save_first_images' : 'lynx-media::admin.save_first_files') }}</p>
    @endif
    @if ($canChoose)
        {{-- Choose from library: the picker is drawn while it is open, for the group it adds to. --}}
        <x-lynx-admin::ui.dialog :id="$this->pickerDialog()" data-media-picker>
            <x-lynx-admin::ui.dialog-content class="max-w-[calc(100vw-2rem)] gap-3 sm:max-w-4xl">
                <x-lynx-admin::ui.dialog-header>
                    <x-lynx-admin::ui.dialog-title>{{ __('lynx-media::admin.picker.title') }}</x-lynx-admin::ui.dialog-title>
                    <x-lynx-admin::ui.dialog-description>{{ __('lynx-media::admin.picker.description') }}</x-lynx-admin::ui.dialog-description>
                </x-lynx-admin::ui.dialog-header>
                @if ($picking !== null)
                    <livewire:lynx-media.picker :field="$this->field" :owner="$this->getId()" :remaining="$pickerRemaining" :wire:key="'picker-'.$picking.'-'.$language" />
                @endif
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif
    @if ($isVideos && ! $disabled)
        {{-- A video's poster: an image chosen from the library, or uploaded to it (ADR-0167). --}}
        <x-lynx-admin::ui.dialog :id="$this->posterDialog()" data-media-poster-picker>
            <x-lynx-admin::ui.dialog-content class="max-w-[calc(100vw-2rem)] gap-3 sm:max-w-4xl">
                <x-lynx-admin::ui.dialog-header>
                    <x-lynx-admin::ui.dialog-title>{{ __('lynx-media::admin.video.poster_title') }}</x-lynx-admin::ui.dialog-title>
                    <x-lynx-admin::ui.dialog-description>{{ __('lynx-media::admin.video.poster_description') }}</x-lynx-admin::ui.dialog-description>
                </x-lynx-admin::ui.dialog-header>
                <label class="text-primary cursor-pointer text-sm underline-offset-4 hover:underline justify-self-start">
                    {{ __('lynx-media::admin.video.upload_poster') }}
                    <input type="file" accept="image/*" class="sr-only" wire:model="posterUpload">
                </label>
                @error('posterUpload') <p role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
                @if ($posterFor !== null)
                    <livewire:lynx-media.picker :field="$this->field" :owner="'poster-'.$this->getId()" kind="poster" :remaining="1" :wire:key="'poster-picker-'.$posterFor" />
                @endif
            </x-lynx-admin::ui.dialog-content>
        </x-lynx-admin::ui.dialog>
    @endif
    @error('uploads') <p data-error-for="uploads" role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
    @error('sharedUploads') <p data-error-for="sharedUploads" role="alert" class="text-destructive text-sm">{{ $message }}</p> @enderror
</div>
