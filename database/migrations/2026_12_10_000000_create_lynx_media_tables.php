<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LynxCms\Core\Support\Tables;
use LynxCms\Media\MediaTables;

/**
 * The media library (ADR-0161, ADR-0165): only the tables. lynx:media:backfill adds the rows of
 * files stored before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(MediaTables::FOLDERS, function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained(MediaTables::FOLDERS)->restrictOnDelete();
            $table->string('name', 120);
            $table->timestamps();
            $table->index('parent_id');
        });

        Schema::create(MediaTables::MEDIA, function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 64);
            $table->string('path');
            $table->string('name');
            $table->string('mime', 128);
            $table->unsignedBigInteger('bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignId('folder_id')->nullable()->constrained(MediaTables::FOLDERS)->restrictOnDelete();
            // The uploading page; null for a library file, and once that page is deleted.
            $table->foreignId('home_page_id')->nullable()->constrained(Tables::PAGES)->nullOnDelete();
            $table->json('tags')->nullable();
            $table->json('focus')->nullable();
            $table->boolean('is_decorative')->default(false);
            $table->string('uploaded_by')->nullable();
            $table->timestamps();
            $table->unique(['disk', 'path']);
            $table->index(['folder_id', 'created_at']);
            $table->index('mime');
            $table->index('home_page_id');
        });

        Schema::create(MediaTables::TEXTS, function (Blueprint $table): void {
            $table->foreignId('media_id')->constrained(MediaTables::MEDIA)->cascadeOnDelete();
            $table->foreignId('language_id')->constrained(Tables::LANGUAGES)->cascadeOnDelete();
            $table->text('alt')->nullable();
            $table->text('description')->nullable();
            $table->primary(['media_id', 'language_id']);
        });

        Schema::create(MediaTables::USAGES, function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_id')->constrained(MediaTables::MEDIA)->cascadeOnDelete();
            $table->foreignId('page_id')->constrained(Tables::PAGES)->cascadeOnDelete();
            $table->foreignId('field_id')->constrained(Tables::FIELDS)->cascadeOnDelete();
            $table->char('item_key', 26);
            // A file for one language (ADR-0150); null for every language.
            $table->foreignId('language_id')->nullable()->constrained(Tables::LANGUAGES)->cascadeOnDelete();
            // By file and page: the library's Missing alt text filter finds a page file's usage on
            // its home page, which media_id alone left to the page_id index (440 ms at 100,000 files).
            $table->index(['media_id', 'page_id']);
            $table->index('page_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(MediaTables::USAGES);
        Schema::dropIfExists(MediaTables::TEXTS);
        Schema::dropIfExists(MediaTables::MEDIA);
        Schema::dropIfExists(MediaTables::FOLDERS);
    }
};
