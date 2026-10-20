<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->unsignedBigInteger('content_pillar_id')->nullable()->change();
            $table->unsignedBigInteger('content_type_id')->nullable()->change();
            $table->text('task_force_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->unsignedBigInteger('content_pillar_id')->nullable(false)->change();
            $table->unsignedBigInteger('content_type_id')->nullable(false)->change();
            $table->dropColumn('task_force_notes');
        });
    }
};
