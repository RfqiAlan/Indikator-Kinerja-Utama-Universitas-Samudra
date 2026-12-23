<?php

namespace App\Http\Requests\Iku;

class Iku10Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'nama_unit' => 'required|string',
            'status' => 'required|in:diajukan,lolos_tpi,wbk,wbbm',
            'tanggal_pengajuan' => 'nullable|date',
            'tanggal_penetapan' => 'nullable|date',
            'dokumen_lengkap' => 'boolean',
            'terdaftar_kemenpan' => 'boolean',
        ];
    }

    protected function kolomPembeda(): array
    {
        return ['nama_unit'];
    }
}
