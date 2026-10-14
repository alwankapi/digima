<?php

use App\ContentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table): void {
            $table->id();
            $table->string('content_code')->unique();
            $table->string('title');
            $table->foreignId('campus_id')->constrained()->restrictOnDelete();
            $table->enum('section', ['DIGIMA', 'Task Force', 'Marcom'])->default('DIGIMA');
            $table->foreignId('content_pillar_id')->constrained()->restrictOnDelete();
            $table->foreignId('content_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('planner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('talent_id')->nullable()->constrained('talents')->nullOnDelete();
            $table->date('draft_date');
            $table->date('production_deadline');
            $table->date('shooting_date')->nullable();
            $table->date('publication_date')->nullable();
            $table->text('brief')->nullable();
            $table->json('reference_links')->nullable();
            $table->string('asset_link')->nullable();
            $table->text('production_notes')->nullable();
            $table->enum('status', array_column(ContentStatus::cases(), 'value'))->default(ContentStatus::ToDo->value);
            $table->boolean('is_priority')->default(false);
            $table->timestamps();
            $table->index(['planner_id', 'status']);
            $table->index(['campus_id', 'production_deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
