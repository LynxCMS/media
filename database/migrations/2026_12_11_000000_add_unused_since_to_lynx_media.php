<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LynxCms\Media\MediaTables;

/**
 * When pages stopped using a file (ADR-0163), for the Unused media insight: set by the usage index
 * when a file's last usage goes, cleared when a page uses it again. Null for a file in use, or one
 * no page ever used, which counts from its upload.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(MediaTables::MEDIA, function (Blueprint $table): void {
            $table->timestamp('unused_since')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(MediaTables::MEDIA, function (Blueprint $table): void {
            $table->dropColumn('unused_since');
        });
    }
};
