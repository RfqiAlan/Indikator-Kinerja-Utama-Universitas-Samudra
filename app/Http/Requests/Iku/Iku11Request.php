<?php

namespace App\Http\Requests\Iku;

use Illuminate\Validation\Validator;

class Iku11Request extends IkuRequest
{
    protected bool $tingkatUniversitas = true;

    protected function aturanIku(): array
    {
        return [
            'opini_audit' => 'nullable|in:wtp,wdp',
            'nilai_sakip' => 'nullable|numeric|min:0|max:100',
            'pelanggaran_plagiarisme' => 'required|integer|min:0',
            'pelanggaran_fabrikasi' => 'required|integer|min:0',
            'pelanggaran_falsifikasi' => 'required|integer|min:0',
            'pelanggaran_penyalahgunaan' => 'required|integer|min:0',
            'pelanggaran_etika_publikasi' => 'required|integer|min:0',
            'kegiatan_direncanakan' => 'required|integer|min:0',
            'kegiatan_terlaksana' => 'required|integer|min:0',
        ];
    }

    protected function periksaLogika(Validator $validator): void
    {
        $rencana = $this->integer('kegiatan_direncanakan');
        $terlaksana = $this->integer('kegiatan_terlaksana');

        if ($rencana > 0 && $terlaksana > $rencana) {
            $validator->errors()->add('kegiatan_terlaksana', "Kegiatan terlaksana ({$terlaksana}) tidak boleh melebihi kegiatan direncanakan ({$rencana}).");
        }
    }
}
