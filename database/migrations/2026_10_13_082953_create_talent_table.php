<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talents', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('campus_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['name', 'campus_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talents');
    }
};
