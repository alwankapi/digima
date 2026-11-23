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
        if (! Schema::hasTable('content_talent')) {
            Schema::create('content_talent', function (Blueprint $table) {
                $table->foreignId('content_id')->constrained()->cascadeOnDelete();
                $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
                $table->primary(['content_id', 'talent_id']);
            });
        }

        DB::table('contents')->whereNotNull('talent_id')->orderBy('id')->chunkById(500, function ($contents): void {
            DB::table('content_talent')->insertOrIgnore($contents->map(fn ($content): array => [
                'content_id' => $content->id,
                'talent_id' => $content->talent_id,
            ])->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_talent');
    }
};
