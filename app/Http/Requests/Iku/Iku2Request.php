<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku2Request extends IkuRequest
{
    private const KATEGORI = [
        'bekerja_bobot_1_0', 'bekerja_bobot_0_8',
        'bekerja_bobot_0_6', 'studi_lanjut',
        'wirausaha_founder_1_2', 'wirausaha_founder_1_0',
        'wirausaha_founder_0_8', 'wirausaha_founder_0_6',
        'wirausaha_freelancer_0_5', 'wirausaha_freelancer_0_4',
        'wirausaha_freelancer_0_3', 'wirausaha_freelancer_0_2',
    ];

    protected function aturanIku(): array
    {
        return [
            'program_studi' => 'required|string',
            'total_lulusan' => 'required|integer|min:1',
            'total_responden' => 'required|integer|min:0',
        ] + array_fill_keys(self::KATEGORI, 'required|integer|min:0');
    }

    protected function kolomPembeda(): array
    {
        return ['program_studi'];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $responden = $this->integer('total_responden');
        $kategori = $this->jumlahkan(self::KATEGORI);

        if ($responden > $this->integer('total_lulusan')) {
            $validator->errors()->add('total_responden', 'Total responden tidak boleh melebihi total lulusan.');
        } elseif ($kategori > $responden) {
            $validator->errors()->add('total_responden', "Total kategori (Bekerja + Studi Lanjut + Wirausaha = {$kategori}) tidak boleh melebihi total responden ({$responden}).");
        }
    }
}
