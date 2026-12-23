<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku8Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'total_sdm' => 'required|integer|min:1',
            'tim_penyusun' => 'required|integer|min:0',
            'narasumber' => 'required|integer|min:0',
            'kontributor_regulasi' => 'required|integer|min:0',
        ];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $jumlah = $this->jumlahkan(['tim_penyusun', 'narasumber', 'kontributor_regulasi']);
        $total = $this->integer('total_sdm');

        if ($jumlah > $total) {
            $validator->errors()->add('total_sdm', "Total yang terlibat ({$jumlah}) tidak boleh melebihi total SDM ({$total}).");
        }
    }
}
