<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PeriodeTriwulan extends Model
{
    use HasFactory;

    protected $fillable = [
        'tahun_akademik',
        'tw',
        'is_locked',
        'lock_deadline',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'lock_deadline' => 'datetime',
    ];

    /**
     * Check if a specific TW for a year is open for input.
     * Open if it's explicitly not locked AND (no deadline OR deadline is in the future).
     */
    public static function isOpen($tahun, $tw)
    {
        $periode = self::where('tahun_akademik', $tahun)->where('tw', $tw)->first();

        // If not set up yet, it's open by default
        if (!$periode) {
            return true;
        }

        if ($periode->is_locked) {
            return false;
        }

        if ($periode->lock_deadline && now()->greaterThan($periode->lock_deadline)) {
            return false;
        }

        return true;
    }

    /**
     * Pesan standar saat triwulan sudah ditutup.
     */
    public static function pesanTerkunci($tahun, $tw, string $aksi = 'melakukan perubahan data'): string
    {
        return "Triwulan {$tw} tahun {$tahun} sudah ditutup (dikunci) oleh Admin. Anda tidak dapat {$aksi}.";
    }

    /**
     * Hentikan proses bila triwulan sudah ditutup.
     *
     * @throws ValidationException
     */
    public static function pastikanTerbuka($tahun, $tw, string $aksi = 'melakukan perubahan data'): void
    {
        if ($tahun && $tw && !self::isOpen($tahun, $tw)) {
            throw ValidationException::withMessages([
                'triwulan' => self::pesanTerkunci($tahun, $tw, $aksi),
            ]);
        }
    }
}
