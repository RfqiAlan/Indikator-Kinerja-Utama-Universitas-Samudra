<?php

namespace App\Console\Commands;

use App\Models;
use Illuminate\Console\Command;

class CekDataIku extends Command
{
    protected $signature = 'iku:cek-data';

    protected $description = 'Tampilkan data IKU yang ganda atau tidak punya lampiran (hanya membaca)';

    /** Model => kolom pembeda selain tahun, triwulan, dan fakultas. */
    private const MODEL = [
        Models\Iku1Aee::class => ['program_studi'],
        Models\Iku1Sub1::class => [],
        Models\Iku2LulusanBekerja::class => ['program_studi'],
        Models\Iku3KegiatanMahasiswa::class => ['program_studi'],
        Models\Iku4RekognisiDosen::class => [],
        Models\Iku5LuaranKerjasama::class => [],
        Models\Iku6Publikasi::class => [],
        Models\Iku7Sdgs::class => [],
        Models\Iku8SdmKebijakan::class => [],
        Models\Iku9Pendapatan::class => [],
        Models\Iku10ZonaIntegritas::class => ['nama_unit'],
        Models\Iku11TataKelola::class => [],
        Models\Iku12KesejahteraanDosen::class => [],
        Models\Iku13KinerjaAnggaran::class => [],
    ];

    public function handle(): int
    {
        $ganda = [];
        $tanpaLampiran = [];

        foreach (self::MODEL as $model => $pembeda) {
            $tabel = (new $model)->getTable();
            $baris = $model::orderBy('id')->get();
            $kunci = fn ($b) => mb_strtolower(implode(' | ', array_map(
                fn ($k) => $b->{$k} ?? '-',
                ['tahun_akademik', 'triwulan', 'fakultas', ...$pembeda]
            )));

            foreach ($baris->groupBy($kunci)->filter(fn ($grup) => $grup->count() > 1) as $nama => $grup) {
                $ganda[] = [$tabel, $nama, $grup->pluck('id')->implode(', ')];
            }
            foreach ($baris->filter(fn ($b) => empty($b->lampiran_link)) as $b) {
                $tanpaLampiran[] = [$tabel, $kunci($b), $b->id];
            }
        }

        $judul = ['Tabel', 'Tahun | TW | Fakultas | Prodi/Unit', 'ID'];

        $this->info('Data ganda: ' . count($ganda));
        if ($ganda) {
            $this->table($judul, $ganda);
        }

        $this->info('Data tanpa lampiran: ' . count($tanpaLampiran));
        if ($tanpaLampiran) {
            $this->table($judul, $tanpaLampiran);
        }

        return self::SUCCESS;
    }
}
