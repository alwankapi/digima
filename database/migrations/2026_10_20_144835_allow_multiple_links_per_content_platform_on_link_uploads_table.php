<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('link_uploads', function (Blueprint $table): void {
            $table->dropUnique(['content_id', 'platform_id']);
        });
    }

    public function down(): void
    {
        Schema::table('link_uploads', function (Blueprint $table): void {
            $table->unique(['content_id', 'platform_id']);
        });
    }
};
