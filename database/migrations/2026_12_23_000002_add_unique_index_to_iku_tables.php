<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel => kolom pembeda selain tahun, triwulan, dan fakultas. */
    private array $tabel = [
        'iku1_aees' => ['program_studi'],
        'iku1_sub1s' => [],
        'iku2_lulusan_bekerja' => ['program_studi'],
        'iku3_kegiatan_mahasiswa' => ['program_studi'],
        'iku4_rekognisi_dosen' => [],
        'iku5_luaran_kerjasama' => [],
        'iku6_publikasi' => [],
        'iku7_sdgs' => [],
        'iku8_sdm_kebijakan' => [],
        'iku9_pendapatan' => [],
        'iku10_zona_integritas' => ['nama_unit'],
        'iku11_tata_kelola' => [],
        'iku12_kesejahteraan_dosen' => [],
        'iku13_kinerja_anggaran' => [],
    ];

    public function up(): void
    {
        // Semua tabel diperiksa dulu sebelum ada yang diubah
        $ganda = array_filter(array_keys($this->tabel), fn ($tabel) => $this->punyaDataGanda($tabel));
        if ($ganda) {
            throw new RuntimeException(
                'Masih ada data ganda di: ' . implode(', ', $ganda) . '. Belum ada index yang dibuat. '
                . 'Lihat rinciannya dengan "php artisan iku:cek-data", hapus yang tidak benar lewat aplikasi, lalu ulangi migrate.'
            );
        }

        // Yang sudah punya index dilewati, supaya migrate bisa diulang bila sempat terhenti di tengah
        foreach (array_keys($this->tabel) as $tabel) {
            if (!Schema::hasIndex($tabel, $this->namaIndex($tabel))) {
                Schema::table($tabel, fn (Blueprint $t) => $t->unique($this->kolom($tabel), $this->namaIndex($tabel)));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tabel) as $tabel) {
            if (Schema::hasIndex($tabel, $this->namaIndex($tabel))) {
                Schema::table($tabel, fn (Blueprint $t) => $t->dropUnique($this->namaIndex($tabel)));
            }
        }
    }

    private function kolom(string $tabel): array
    {
        return ['tahun_akademik', 'triwulan', 'fakultas', ...$this->tabel[$tabel]];
    }

    private function namaIndex(string $tabel): string
    {
        return "{$tabel}_periode_unique";
    }

    private function punyaDataGanda(string $tabel): bool
    {
        // Baris dengan nilai NULL tidak dianggap sama oleh unique index
        return DB::table($tabel)
            ->select($this->kolom($tabel))
            ->whereNotNull($this->kolom($tabel))
            ->groupBy($this->kolom($tabel))
            ->havingRaw('COUNT(*) > 1')
            ->exists();
    }
};
