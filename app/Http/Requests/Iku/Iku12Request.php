<?php

namespace App\Http\Requests\Iku;

class Iku12Request extends IkuRequest
{
    protected bool $tingkatUniversitas = true;

    protected function aturanIku(): array
    {
        return [
            'ada_dokumen_perencanaan' => 'boolean',
            'memuat_kesejahteraan_finansial' => 'boolean',
            'memuat_kesejahteraan_non_finansial' => 'boolean',
            'memenuhi_standar_penghasilan' => 'boolean',
            'ada_indikator_kinerja' => 'boolean',
            'ditetapkan_pimpinan' => 'boolean',
            'terintegrasi_renstra' => 'boolean',
        ];
    }
}
