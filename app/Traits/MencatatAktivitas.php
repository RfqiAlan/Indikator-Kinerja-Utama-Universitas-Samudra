<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Mencatat tambah, ubah, dan hapus data IKU ke log aktivitas.
 */
trait MencatatAktivitas
{
    public static function bootMencatatAktivitas()
    {
        static::created(fn ($model) => $model->catatAktivitas('create', 'Menambah'));
        static::deleted(fn ($model) => $model->catatAktivitas('delete', 'Menghapus'));

        static::updated(function ($model) {
            $rincian = $model->rincianPerubahan();
            if ($rincian !== '') {
                $model->catatAktivitas('update', 'Mengubah', $rincian);
            }
        });
    }

    protected function catatAktivitas(string $aksi, string $kataKerja, string $rincian = ''): void
    {
        $bagian = array_filter([
            $this->fakultas,
            $this->program_studi ?? $this->nama_unit ?? null,
        ]);

        $deskripsi = "{$kataKerja} data {$this->labelIku()} TW {$this->triwulan} tahun {$this->tahun_akademik}"
            . ($bagian ? ' (' . implode(' / ', $bagian) . ')' : '')
            . ($rincian !== '' ? ": {$rincian}" : '');

        activity_log($aksi, class_basename($this), $this->getKey(), Str::limit($deskripsi, 1000));
    }

    /**
     * Nama tabel iku1_sub1s menjadi "IKU 1.1", iku7_sdgs menjadi "IKU 7".
     */
    protected function labelIku(): string
    {
        preg_match('/^iku(\d+)(?:_sub(\d+))?/', $this->getTable(), $m);

        return 'IKU ' . $m[1] . (isset($m[2]) ? '.' . $m[2] : '');
    }

    protected function rincianPerubahan(): string
    {
        $perubahan = [];
        foreach ($this->getChanges() as $kolom => $baru) {
            if ($kolom === 'updated_at') {
                continue;
            }
            if ($kolom === 'lampiran_link') {
                $perubahan[] = 'lampiran diperbarui';
                continue;
            }
            $lama = $this->getRawOriginal($kolom);
            $perubahan[] = "{$kolom} " . Str::limit((string) ($lama ?? '-'), 60) . ' -> ' . Str::limit((string) ($baru ?? '-'), 60);
        }

        return implode(', ', $perubahan);
    }
}
