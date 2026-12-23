<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku1Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'program_studi' => 'required|string',
            'total_mahasiswa_aktif' => 'required|integer|min:1',
            'jumlah_lulus_tepat_waktu' => 'required|integer|min:0',
        ];
    }

    protected function kolomPembeda(): array
    {
        return ['program_studi'];
    }

    protected function periksaLogika(Validator $validator): void
    {
        if ($this->integer('jumlah_lulus_tepat_waktu') > $this->integer('total_mahasiswa_aktif')) {
            $validator->errors()->add('jumlah_lulus_tepat_waktu', 'Jumlah lulus tepat waktu tidak boleh melebihi total mahasiswa aktif.');
        }
    }
}
