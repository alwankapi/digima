<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use RuntimeException;

class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Akun development hanya boleh dibuat pada lingkungan local/testing.');
        }
        $password = config('digima.development_password');
        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Isi DIGIMA_DEVELOPMENT_PASSWORD minimal 12 karakter sebelum menjalankan seeder akun.');
        }
        $this->call(CampusSeeder::class);
        foreach (UserRole::cases() as $role) {
            $email = $role->value.'@digima.test';
            if (User::where('email', $email)->exists()) {
                continue;
            }
            $user = new User(['name' => $role->label(), 'email' => $email, 'password' => $password]);
            $user->forceFill(['role' => $role, 'is_active' => true])->save();
            if ($role === UserRole::AdminSocialMedia) {
                $user->campuses()->sync([Campus::where('code', 'UBSI')->sole()->id]);
            }
        }
    }
}
