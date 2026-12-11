<?php

declare(strict_types=1);

namespace LynxCms\Media\Admin;

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use LynxCms\Admin\Admin;
use LynxCms\Admin\AdminAccess;
use LynxCms\Admin\AdminSlots;
use LynxCms\Admin\Editor\FieldInputs;
use LynxCms\Admin\Editor\FieldKinds;
use LynxCms\Admin\Editor\LinkFiles;
use LynxCms\Admin\Navigation;
use LynxCms\Media\Admin\Livewire\LibraryPicker;
use LynxCms\Media\Admin\Livewire\MediaDetails;
use LynxCms\Media\Admin\Livewire\MediaField;
use LynxCms\Media\Admin\Livewire\MediaLibrary;

/**
 * The media fields' admin input, the page's files for the rich text link dialog, and the media
 * library screen, registered only when the admin package is installed.
 *
 * @internal
 */
final class AdminIntegration
{
    /** Between Pages (10) and Menus (20). */
    private const int NAVIGATION_ORDER = 15;

    public static function register(): void
    {
        $inputs = app(FieldInputs::class);
        $inputs->register('images', 'lynx-media::inputs.media', MediaConverter::class);
        $inputs->register('files', 'lynx-media::inputs.media', MediaConverter::class);
        $inputs->register('videos', 'lynx-media::inputs.media', MediaConverter::class);
        $inputs->register('audio', 'lynx-media::inputs.media', MediaConverter::class);
        app(FieldKinds::class)->register('videos', 'lynx-media::admin.kinds.videos.label', 'Pages and media', 'video', 'lynx-media::admin.kinds.videos.description');
        app(FieldKinds::class)->register('audio', 'lynx-media::admin.kinds.audio.label', 'Pages and media', 'audio-lines', 'lynx-media::admin.kinds.audio.description');
        Livewire::component('lynx-media.field', MediaField::class);
        Livewire::component('lynx-media.library', MediaLibrary::class);
        Livewire::component('lynx-media.details', MediaDetails::class);
        Livewire::component('lynx-media.picker', LibraryPicker::class);
        app(Navigation::class)->add('lynx-media::admin.library.title', 'lynx.admin.media', order: self::NAVIGATION_ORDER, visible: fn (): bool => app(AdminAccess::class)->allows('media.view'), icon: 'images', shortcut: 'l');
        Admin::routes(fn () => Route::view('media', 'lynx-media::admin.library')->name('media'));
        app(LinkFiles::class)->add((new PageMediaFiles)(...));
        app(AdminSlots::class)->addView(AdminSlots::FIELD_SETTING, 'lynx-media::admin.field-library-files');
    }
}
