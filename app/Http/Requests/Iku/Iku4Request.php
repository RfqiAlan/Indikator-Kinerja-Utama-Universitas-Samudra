<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku4Request extends IkuRequest
{
    protected function aturanIku(): array
    {
        return [
            'total_dosen_pt' => 'required|integer|min:1',
            'total_dosen_rekognisi' => 'required|integer|min:0',
            'karya_tulis_ilmiah' => 'required|integer|min:0',
            'karya_terapan' => 'required|integer|min:0',
            'karya_seni' => 'required|integer|min:0',
            'total_dosen_tetap_pt' => 'required|integer|min:1',
            'total_dosen_s3' => 'required|integer|min:0',
        ];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $rekognisi = $this->integer('total_dosen_rekognisi');
        $dosen = $this->integer('total_dosen_pt');
        if ($rekognisi > $dosen) {
            $validator->errors()->add('total_dosen_rekognisi', "Total dosen rekognisi ({$rekognisi}) tidak boleh melebihi total dosen PT ({$dosen}).");
        }

        $s3 = $this->integer('total_dosen_s3');
        $tetap = $this->integer('total_dosen_tetap_pt');
        if ($s3 > $tetap) {
            $validator->errors()->add('total_dosen_s3', "Total dosen S3 ({$s3}) tidak boleh melebihi total dosen tetap PT ({$tetap}).");
        }
    }
}
