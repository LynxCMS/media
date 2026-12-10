{{--
    Under a media field's private switch on the field screen (AdminSlots::FIELD_SETTING): the
    library files the field holds, which keep it public, each with links to the pages holding it.
--}}
@if ($setting === 'private' && ($libraryFiles = app(\LynxCms\Media\Admin\FieldLibraryFiles::class)->of($field)) !== null)
    <div class="grid gap-2 rounded-lg border p-3 text-sm" data-field-library-files>
        <p class="grid gap-0.5">
            <span class="font-medium">{{ __('lynx-media::admin.field_library.title') }}</span>
            <span class="text-muted-foreground">{{ __('lynx-media::admin.field_library.help') }}</span>
        </p>
        <ul class="grid gap-1.5">
            @foreach ($libraryFiles['files'] as $file)
                <li class="grid gap-0.5">
                    <a href="{{ $file['url'] }}" class="font-medium underline-offset-2 hover:underline">{{ $file['name'] }}</a>
                    <span class="text-muted-foreground">
                        @foreach ($file['pages'] as $page)
                            <a href="{{ $page['url'] }}" class="text-foreground underline underline-offset-2">{{ $page['title'] }}</a>@if (! $loop->last || $file['others'] > 0), @endif
                        @endforeach
                        @if ($file['others'] > 0){{ trans_choice('lynx-media::admin.field_library.more_pages', $file['others']) }}@endif
                    </span>
                </li>
            @endforeach
        </ul>
        @if ($libraryFiles['more'] > 0)
            <p class="text-muted-foreground">{{ trans_choice('lynx-media::admin.field_library.more_files', $libraryFiles['more']) }}</p>
        @endif
    </div>
@endif
