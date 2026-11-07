<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Akun development hanya boleh dibuat pada lingkungan local/testing.');
        }

        $password = config('digima.development_password');
        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Isi DIGIMA_DEVELOPMENT_PASSWORD minimal 12 karakter sebelum menjalankan seeder akun.');
        }

        DB::transaction(function () use ($password): void {
            $this->call(CampusSeeder::class);

            foreach ([UserRole::Editor->value => 3, UserRole::ContentPlanner->value => 2] as $role => $count) {
                $userRole = UserRole::from($role);
                for ($number = 1; $number <= $count; $number++) {
                    $this->createAccount($userRole->label().' '.$number, $role.'-'.$number.'@digima.test', $userRole, $password);
                }
            }

            foreach (Campus::orderBy('id')->get() as $campus) {
                $this->createAccount(
                    'Admin Social Media '.$campus->code,
                    'admin-social-media-'.Str::slug($campus->code).'@digima.test',
                    UserRole::AdminSocialMedia,
                    $password,
                    $campus,
                );
            }
        });
    }

    private function createAccount(string $name, string $email, UserRole $role, string $password, ?Campus $campus = null): void
    {
        if (User::where('email', $email)->exists()) {
            return;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        if ($campus !== null) {
            $user->campuses()->sync([$campus->id]);
        }
    }
}
