<?php

namespace App\Http\Requests\Iku;

class Iku5Request extends IkuRequest
{
    protected bool $tingkatUniversitas = true;

    protected function aturanIku(): array
    {
        return [
            'total_kerjasama_pt' => 'required|integer|min:1',
            'karya_tulis_ilmiah' => 'required|integer|min:0',
            'karya_terapan' => 'required|integer|min:0',
            'karya_seni' => 'required|integer|min:0',
        ];
    }
}
