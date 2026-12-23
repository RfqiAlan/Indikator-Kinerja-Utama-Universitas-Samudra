<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku7Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'total_program' => 'required|integer|min:1',
            'sdg_1' => 'required|integer|min:0',
            'sdg_4' => 'required|integer|min:0',
            'sdg_5' => 'required|integer|min:0',
            'sdg_13' => 'required|integer|min:0',
            'sdg_17' => 'required|integer|min:0',
            'pendidikan' => 'required|integer|min:0',
            'penelitian' => 'required|integer|min:0',
            'pkm' => 'required|integer|min:0',
            'kerjasama' => 'required|integer|min:0',
            'kebijakan' => 'required|integer|min:0',
        ];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $jumlah = $this->jumlahkan(['sdg_1', 'sdg_4', 'sdg_5', 'sdg_13', 'sdg_17']);
        $total = $this->integer('total_program');

        if ($jumlah > $total) {
            $validator->errors()->add('total_program', "Total program SDGs ({$jumlah}) tidak boleh melebihi total program ({$total}).");
        }
    }
}
