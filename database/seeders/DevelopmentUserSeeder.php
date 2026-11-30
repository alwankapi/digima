<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Akun development hanya boleh dibuat pada lingkungan local/testing.');
        }
        $password = config('digima.development_password');
        if (! is_string($password)) {
            throw new RuntimeException('Isi DIGIMA_DEVELOPMENT_PASSWORD minimal 12 karakter sebelum menjalankan seeder akun.');
        }
        $this->call(CampusSeeder::class);

        // ponytail: Hapus existing dev users untuk ID berurut, butuh fresh migrate jika ada data production
        User::whereIn('email', [
            'super-admin-dev@digima.dev',
            'content-planner-dev@digima.dev',
            'editor-dev@digima.dev',
            'admin-sosial-media-dev@digima.dev',
            'taskforce-dev@digima.dev',
        ])->delete();

        $devAccounts = [
            ['role' => UserRole::SuperAdmin, 'name' => 'super-admin-dev', 'email' => 'super-admin-dev@digima.dev'],
            ['role' => UserRole::ContentPlanner, 'name' => 'content-planner-dev', 'email' => 'content-planner-dev@digima.dev'],
            ['role' => UserRole::Editor, 'name' => 'editor-dev', 'email' => 'editor-dev@digima.dev'],
            ['role' => UserRole::AdminSocialMedia, 'name' => 'admin-sosial-media-dev', 'email' => 'admin-sosial-media-dev@digima.dev'],
            ['role' => UserRole::TaskForce, 'name' => 'taskforce-dev', 'email' => 'taskforce-dev@digima.dev'],
        ];

        DB::transaction(function () use ($devAccounts, $password): void {
            foreach ($devAccounts as $data) {
                $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $password]);
                $user->forceFill(['role' => $data['role']->value, 'is_active' => true])->save();
                if ($data['role'] === UserRole::AdminSocialMedia) {
                    $user->campuses()->sync([Campus::where('code', 'UBSI')->sole()->id]);
                }
            }
        });
    }
}
