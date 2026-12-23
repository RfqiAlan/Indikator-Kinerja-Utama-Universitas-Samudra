<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FakultasUserSeeder extends Seeder
{
    public function run(): void
    {
        $fakultasData = [
            'feb' => [
                'name' => 'Admin Fakultas Ekonomi dan Bisnis',
                'email' => 'admin.feb@unsam.ac.id',
            ],
            'fh' => [
                'name' => 'Admin Fakultas Hukum',
                'email' => 'admin.fh@unsam.ac.id',
            ],
            'fp' => [
                'name' => 'Admin Fakultas Pertanian',
                'email' => 'admin.fp@unsam.ac.id',
            ],
            'fkip' => [
                'name' => 'Admin Fakultas Keguruan dan Ilmu Pendidikan',
                'email' => 'admin.fkip@unsam.ac.id',
            ],
            'fst' => [
                'name' => 'Admin Fakultas Sains dan Teknologi',
                'email' => 'admin.fst@unsam.ac.id',
            ],
        ];

        $hasil = [];
        foreach ($fakultasData as $kode => $data) {
            $user = User::firstOrNew(['email' => $data['email']]);
            $user->fill(['name' => $data['name'], 'role' => 'user', 'fakultas' => $kode]);

            // Password akun yang sudah ada tidak direset
            $password = null;
            if (!$user->exists) {
                $password = config('iku.password_seeder') ?: Str::password(16);
                $user->password = Hash::make($password);
            }
            $user->save();

            $hasil[] = [$data['email'], $kode, $password ?? '(tidak diubah)'];
        }

        $this->command?->table(['Email', 'Fakultas', 'Password'], $hasil);
    }
}
