<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku3Request extends IkuRequest
{
    private const KEGIATAN = [
        'magang_kurang_5', 'magang_6_10', 'magang_lebih_10',
        'riset_kurang_5', 'riset_6_10', 'riset_lebih_10',
        'pertukaran_kurang_5', 'pertukaran_6_10', 'pertukaran_lebih_10',
        'kkn_kurang_5', 'kkn_6_10', 'kkn_lebih_10',
        'lomba_int_juara1', 'lomba_int_juara23', 'lomba_int_harapan', 'lomba_int_finalis',
        'lomba_nas_juara1', 'lomba_nas_juara23', 'lomba_nas_harapan', 'lomba_nas_finalis',
        'lomba_prov_juara1', 'lomba_prov_juara23', 'lomba_prov_harapan', 'lomba_prov_finalis',
    ];

    /** Kolom kegiatan yang dikosongkan dianggap 0. */
    protected function prepareForValidation(): void
    {
        foreach (self::KEGIATAN as $kolom) {
            if ($this->input($kolom) === null) {
                $this->merge([$kolom => 0]);
            }
        }
    }

    protected function aturanIku(): array
    {
        return [
            'program_studi' => 'nullable|string',
            'total_mahasiswa' => 'required|integer|min:1',
        ] + array_fill_keys(self::KEGIATAN, 'integer|min:0');
    }

    protected function kolomPembeda(): array
    {
        return ['program_studi'];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $kegiatan = $this->jumlahkan(self::KEGIATAN);
        $mahasiswa = $this->integer('total_mahasiswa');

        if ($kegiatan > $mahasiswa) {
            $validator->errors()->add('total_mahasiswa', "Total mahasiswa berkegiatan ({$kegiatan}) tidak boleh melebihi jumlah mahasiswa di prodi ({$mahasiswa}).");
        }
    }
}
