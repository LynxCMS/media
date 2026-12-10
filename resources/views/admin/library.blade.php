<x-lynx-admin::layout :title="__('lynx-media::admin.library.title')">
    <x-lynx-admin::ui.page-header :title="__('lynx-media::admin.library.title')" :description="__('lynx-media::admin.library.description')" class="mb-6 [&_h1]:text-2xl [&_h1]:font-semibold" />
    <livewire:lynx-media.library />
    <livewire:lynx-media.details />
</x-lynx-admin::layout>
