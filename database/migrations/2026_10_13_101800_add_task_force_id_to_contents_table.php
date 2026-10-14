<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->foreignId('task_force_id')->nullable()->after('editor_id')->constrained('users')->nullOnDelete();
            $table->index('task_force_id');
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->dropForeign(['task_force_id']);
            $table->dropIndex(['task_force_id']);
            $table->dropColumn('task_force_id');
        });
    }
};
