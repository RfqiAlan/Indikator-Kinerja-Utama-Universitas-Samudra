<?php

namespace App\Http\Requests\Iku;

class Iku1Sub1Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'total_mahasiswa_aktif' => 'required|integer|min:1',
            'mahasiswa_aktif_s2' => 'required|integer|min:0',
            'mahasiswa_aktif_s3' => 'required|integer|min:0',
            'mahasiswa_internasional' => 'required|integer|min:0',
        ];
    }
}
