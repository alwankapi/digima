<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('DROP TYPE IF EXISTS user_role_enum');
            DB::statement("CREATE TYPE user_role_enum AS ENUM ('super-admin', 'content-planner', 'editor', 'admin-social-media', 'task-force')");
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE user_role_enum USING role::user_role_enum');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE varchar(255)');
            DB::statement('DROP TYPE user_role_enum');
        }
    }
};
