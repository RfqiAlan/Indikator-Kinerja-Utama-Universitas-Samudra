<?php

namespace App\Traits;

use App\Models\PeriodeTriwulan;

trait EnforcesTriwulanLock
{
    public static function bootEnforcesTriwulanLock()
    {
        static::saving(function ($model) {
            // Periode asal ikut diperiksa supaya data terkunci tidak bisa
            // diubah dengan cara memindahkannya ke triwulan yang masih terbuka.
            if ($model->exists) {
                PeriodeTriwulan::pastikanTerbuka(
                    $model->getOriginal('tahun_akademik'),
                    $model->getOriginal('triwulan')
                );
            }

            PeriodeTriwulan::pastikanTerbuka(
                $model->tahun_akademik ?? get_tahun_akademik(),
                $model->triwulan ?? request()->input('triwulan')
            );
        });

        static::deleting(function ($model) {
            PeriodeTriwulan::pastikanTerbuka(
                $model->getOriginal('tahun_akademik') ?? get_tahun_akademik(),
                $model->getOriginal('triwulan'),
                'menghapus data'
            );
        });
    }
}
