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
            DB::statement('DROP TYPE IF EXISTS user_status_enum');
            DB::statement("CREATE TYPE user_status_enum AS ENUM ('idle', 'working')");
            DB::statement('ALTER TABLE users ALTER COLUMN status DROP DEFAULT');
            DB::statement('ALTER TABLE users ALTER COLUMN status TYPE user_status_enum USING status::user_status_enum');
            DB::statement("ALTER TABLE users ALTER COLUMN status SET DEFAULT 'idle'::user_status_enum");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN status DROP DEFAULT');
            DB::statement('ALTER TABLE users ALTER COLUMN status TYPE varchar(255)');
            DB::statement("ALTER TABLE users ALTER COLUMN status SET DEFAULT 'idle'");
            DB::statement('DROP TYPE user_status_enum');
        }
    }
};
