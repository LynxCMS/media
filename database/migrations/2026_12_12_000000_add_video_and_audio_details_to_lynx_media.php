<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LynxCms\Media\MediaTables;

/**
 * A library file's poster, and its captions and transcript per language (ADR-0167, amended
 * 2026-12-11), read by pages under their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(MediaTables::MEDIA, function (Blueprint $table): void {
            $table->foreignId('poster_id')->nullable()->after('is_decorative')->constrained(MediaTables::MEDIA)->nullOnDelete();
        });

        Schema::table(MediaTables::TEXTS, function (Blueprint $table): void {
            $table->string('captions')->nullable();
            $table->longText('transcript')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(MediaTables::TEXTS, function (Blueprint $table): void {
            $table->dropColumn(['captions', 'transcript']);
        });

        Schema::table(MediaTables::MEDIA, function (Blueprint $table): void {
            $table->dropConstrainedForeignId('poster_id');
        });
    }
};
