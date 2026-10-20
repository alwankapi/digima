<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable()->index();
        });
        Schema::table('login_activities', function (Blueprint $table): void {
            $table->string('event')->default('login');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('login_activities', function (Blueprint $table): void {
            $table->dropColumn('event');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });
    }
};
