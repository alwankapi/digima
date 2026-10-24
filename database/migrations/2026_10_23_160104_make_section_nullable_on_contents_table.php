<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE contents ALTER COLUMN section DROP NOT NULL');

            return;
        }

        Schema::table('contents', function (Blueprint $table): void {
            $table->enum('section', ['DIGIMA', 'Task Force', 'Marcom'])->nullable()->default('DIGIMA')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('contents')->whereNull('section')->exists()) {
            throw new RuntimeException('Cannot restore required section while contents without a section exist.');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE contents ALTER COLUMN section SET NOT NULL');

            return;
        }

        Schema::table('contents', function (Blueprint $table): void {
            $table->enum('section', ['DIGIMA', 'Task Force', 'Marcom'])->nullable(false)->default('DIGIMA')->change();
        });
    }
};
