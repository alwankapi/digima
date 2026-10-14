<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('role')->nullable();
            $table->json('campuses')->nullable();
            $table->boolean('successful');
            $table->timestampTz('logged_in_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_activities');
    }
};
