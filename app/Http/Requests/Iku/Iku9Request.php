<?php

namespace App\Http\Requests\Iku;

class Iku9Request extends IkuRequest
{
    protected bool $tingkatUniversitas = true;

    protected function aturanIku(): array
    {
        return [
            'total_pendapatan' => 'required|numeric|min:0',
            'pendapatan_riset_inovasi' => 'required|numeric|min:0',
            'pendapatan_kerjasama_layanan' => 'required|numeric|min:0',
            'pendapatan_usaha_bisnis' => 'required|numeric|min:0',
            'total_aset' => 'required|numeric|min:0',
            'pendapatan_dipa_apbn' => 'required|numeric|min:0',
            'pendapatan_industri' => 'required|numeric|min:0',
            'dana_abadi' => 'required|numeric|min:0',
            'dana_masyarakat' => 'required|numeric|min:0',
            'alokasi_riset' => 'required|numeric|min:0',
            'alokasi_kompetensi_dosen' => 'required|numeric|min:0',
            'alokasi_laboratorium' => 'required|numeric|min:0',
        ];
    }
}
