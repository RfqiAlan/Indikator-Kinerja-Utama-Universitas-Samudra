<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku6Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'total_publikasi' => 'required|integer|min:1',
            'publikasi_top_tier' => 'required|integer|min:0',
            'publikasi_q1' => 'required|integer|min:0',
            'publikasi_q2' => 'required|integer|min:0',
            'publikasi_q3' => 'required|integer|min:0',
            'publikasi_q4' => 'required|integer|min:0',
            'prosiding_internasional' => 'required|integer|min:0',
            'publikasi_kolaborasi' => 'required|integer|min:0',
        ];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $jumlah = $this->jumlahkan(['publikasi_top_tier', 'publikasi_q1', 'publikasi_q2', 'publikasi_q3', 'publikasi_q4', 'prosiding_internasional']);
        $total = $this->integer('total_publikasi');

        if ($jumlah > $total) {
            $validator->errors()->add('total_publikasi', "Total publikasi quartile dan prosiding ({$jumlah}) tidak boleh melebihi total publikasi ({$total}).");
        }
    }
}
