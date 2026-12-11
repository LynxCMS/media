<?php

declare(strict_types=1);

namespace LynxCms\Media;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LynxCms\Admin\AdminServiceProvider;
use LynxCms\Core\Actions\ActionRegistry;
use LynxCms\Core\Actions\Runner\EventMuting;
use LynxCms\Core\Content\PageFiles;
use LynxCms\Core\Doctor\DoctorChecks;
use LynxCms\Core\Events\PageDeleted;
use LynxCms\Core\Fields\FieldTypeRegistry;
use LynxCms\Core\Permissions\PermissionRegistry;
use LynxCms\Insights\InsightSourceRegistry;
use LynxCms\Media\Actions\BackfillMedia;
use LynxCms\Media\Actions\DeleteMedia;
use LynxCms\Media\Actions\DeleteMediaFolder;
use LynxCms\Media\Actions\PruneMedia;
use LynxCms\Media\Actions\SaveMediaFolder;
use LynxCms\Media\Actions\StoreMedia;
use LynxCms\Media\Actions\UpdateMedia;
use LynxCms\Media\Admin\AdminIntegration;
use LynxCms\Media\Console\BackfillMediaCommand;
use LynxCms\Media\Console\PruneMediaCommand;
use LynxCms\Media\Console\PullMediaCommand;
use LynxCms\Media\Doctor\QueuedSizes;
use LynxCms\Media\Doctor\StorageLink;
use LynxCms\Media\Downloads\DnsHostResolver;
use LynxCms\Media\Downloads\HostResolver;
use LynxCms\Media\Fields\AudioType;
use LynxCms\Media\Fields\FilesType;
use LynxCms\Media\Fields\ImagesType;
use LynxCms\Media\Fields\StoredFileCheck;
use LynxCms\Media\Fields\VideosType;
use LynxCms\Media\Http\ServePrivateMedia;
use LynxCms\Media\Http\ServeRemoteMedia;
use LynxCms\Media\Http\ServeSignedMedia;
use LynxCms\Media\Images\SizeQueue;
use LynxCms\Media\Insights\UnusedMedia;
use LynxCms\Media\Library\LibraryFallback;
use LynxCms\Media\Library\LibraryHooks;
use LynxCms\Media\View\AudioComponent;
use LynxCms\Media\View\EmbedComponent;
use LynxCms\Media\View\ImageComponent;
use LynxCms\Media\View\VideoComponent;

/**
 * Images and files for Lynx (ADR-0046): the images and files field types, media.store and
 * media.prune, the lynx-image Blade component and, with the admin, the upload input.
 *
 * @internal
 */
final class MediaServiceProvider extends ServiceProvider
{
    private const string ROOT = __DIR__.'/..';

    public function register(): void
    {
        $this->mergeConfigFrom(self::ROOT.'/config/lynx-media.php', 'lynx-media');
        $this->app->singleton(MediaPaths::class);
        // Lists each media folder once per request (lynx-media.queue_sizes).
        $this->app->scoped(SizeQueue::class);
        $this->app->scoped(StoredFileCheck::class);
        $this->app->scoped(LibraryFallback::class);
        $this->app->singleton(HostResolver::class, DnsHostResolver::class);
        $this->app->singleton(MovePrivateMedia::class);
        $this->app->singleton(PageFiles::class, MediaPageFiles::class);
    }

    public function boot(): void
    {
        $this->app->make(FieldTypeRegistry::class)->register(ImagesType::class, FilesType::class, VideosType::class, AudioType::class);
        $this->app->make(ActionRegistry::class)->register(StoreMedia::class, PruneMedia::class, BackfillMedia::class, SaveMediaFolder::class, DeleteMediaFolder::class, UpdateMedia::class, DeleteMedia::class);
        $this->registerPermissions();
        // Only resolved when lynxcms/insights is installed: without it the class is never loaded.
        $this->callAfterResolving(InsightSourceRegistry::class, fn (InsightSourceRegistry $sources) => $sources->add(UnusedMedia::class));
        $this->app->make(EventMuting::class)->upkeep(PageDeleted::class, DeleteMediaFolders::class);
        $this->app->make(DoctorChecks::class)->add(StorageLink::class);
        $this->app->make(DoctorChecks::class)->add(QueuedSizes::class);
        // Private fields' files (ADR-0077): before Lynx's catch-all page route.
        Route::get('lynx-media/{page}/{file}', ServePrivateMedia::class)->middleware('web')
            ->whereNumber('page')->where('file', '(?!\.)[A-Za-z0-9._-]+')->name('lynx.media');
        // Temporary links (Pagefile::temporaryUrl()): the signature lets anyone holding one in.
        Route::get('lynx-media/signed/{page}/{file}', ServeSignedMedia::class)->middleware(['web', 'signed'])
            ->whereNumber('page')->where('file', '(?!\.)[A-Za-z0-9._-]+')->name('lynx.media.signed');
        $this->registerRemoteRoute();
        $this->app->make(MovePrivateMedia::class)->listen();
        $this->app->make(LibraryHooks::class)->listen();
        $this->loadMigrationsFrom(self::ROOT.'/database/migrations');
        $this->loadTranslationsFrom(self::ROOT.'/lang', 'lynx-media');
        $this->loadViewsFrom(self::ROOT.'/resources/views', 'lynx-media');
        Blade::component('lynx-image', ImageComponent::class);
        Blade::component('lynx-video', VideoComponent::class);
        Blade::component('lynx-audio', AudioComponent::class);
        Blade::component('lynx-embed', EmbedComponent::class);

        if (class_exists(AdminServiceProvider::class)) {
            AdminIntegration::register();
        }

        if ($this->app->runningInConsole()) {
            $this->commands([PruneMediaCommand::class, PullMediaCommand::class, BackfillMediaCommand::class]);
            $this->publishes([self::ROOT.'/config/lynx-media.php' => config_path('lynx-media.php')], 'lynx-media-config');
        }

        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('lynx:media:prune')->daily()->withoutOverlapping());
    }

    /** The media library's permissions (ADR-0161); labels come from lynx::permissions.media. */
    private function registerPermissions(): void
    {
        $permissions = $this->app->make(PermissionRegistry::class);
        $permissions->register('media.view', 'See the media library');
        $permissions->register('media.upload', 'Upload files to the media library', requires: ['media.view']);
        $permissions->register('media.manage', "Edit library files' details and folders", requires: ['media.view']);
        $permissions->register('media.delete', 'Delete files from the media library', requires: ['media.view']);
    }

    /**
     * Public media addresses a web server finds no file for reach Laravel; on a developer's
     * machine with lynx-media.remote.url set, this route downloads them from production (ADR-0082),
     * and answers 404 otherwise, as before.
     */
    private function registerRemoteRoute(): void
    {
        $paths = $this->app->make(MediaPaths::class);
        $prefix = trim((string) parse_url($paths->disk(false)->url($paths->root()), PHP_URL_PATH), '/');

        if ($prefix !== '') {
            Route::get($prefix.'/{page}/{file}', ServeRemoteMedia::class)->whereNumber('page')->where('file', '(?!\.)[A-Za-z0-9._-]+');
        }
    }
}
