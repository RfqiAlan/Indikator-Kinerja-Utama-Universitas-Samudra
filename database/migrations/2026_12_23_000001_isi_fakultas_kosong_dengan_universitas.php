<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Data dari akun Tim tersimpan tanpa fakultas. Nilainya diisi 'universitas'
     * supaya sama dengan yang dipakai aplikasi dan bisa dicek duplikatnya.
     */
    public function up(): void
    {
        foreach (['iku5_luaran_kerjasama', 'iku9_pendapatan', 'iku11_tata_kelola'] as $tabel) {
            DB::table($tabel)
                ->where(fn ($q) => $q->whereNull('fakultas')->orWhere('fakultas', ''))
                ->update(['fakultas' => 'universitas']);
        }
    }

    /**
     * Sengaja kosong: baris yang tadinya tanpa fakultas tidak bisa dibedakan lagi.
     */
    public function down(): void
    {
    }
};
