{{-- Choose from library beside an upload zone: opens the picker for $group ("language" or "shared"). --}}
<div>
    <x-lynx-admin::ui.button variant="outline" size="sm" type="button" wire:click="pick({{ Js::from($group) }})" data-media-choose="{{ $group }}">
        <x-lucide-library class="size-4" aria-hidden="true" />
        {{ __('lynx-media::admin.picker.open') }}
    </x-lynx-admin::ui.button>
</div>
