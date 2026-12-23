<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $akun = [
            ['name' => 'Administrator', 'email' => 'admin@unsam.ac.id', 'role' => 'admin'],
            ['name' => 'User Operator', 'email' => 'user@unsam.ac.id', 'role' => 'user'],
        ];

        foreach ($akun as $data) {
            // Akun yang sudah ada tidak disentuh, termasuk password-nya
            if (User::where('email', $data['email'])->exists()) {
                continue;
            }

            $password = config('iku.password_seeder') ?: Str::password(16);
            User::forceCreate($data + [
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);
            $this->command?->info("Akun {$data['email']} dibuat dengan password: {$password}");
        }
    }
}
