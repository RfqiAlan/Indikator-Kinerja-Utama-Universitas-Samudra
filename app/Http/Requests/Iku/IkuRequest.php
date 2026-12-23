<?php

namespace App\Http\Requests\Iku;

use App\Models\PeriodeTriwulan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Aturan bersama untuk tambah dan ubah data IKU, supaya keduanya
 * selalu melewati validasi, kunci triwulan, dan cek duplikat yang sama.
 */
abstract class IkuRequest extends FormRequest
{
    protected string $tipeFile = 'pdf,jpg,jpeg,png,doc,docx,rar,zip';

    /** IKU yang diisi di tingkat universitas oleh akun Tim. */
    protected bool $tingkatUniversitas = false;

    /** Aturan kolom khusus IKU ini. */
    abstract protected function aturanIku(): array;

    /** Kolom pembeda selain tahun, triwulan, dan fakultas. */
    protected function kolomPembeda(): array
    {
        return [];
    }

    /** Pemeriksaan antar kolom, misalnya bagian tidak boleh melebihi total. */
    protected function periksaLogika(Validator $validator): void
    {
    }

    /** Data yang sedang diubah, atau null saat menambah data. */
    protected function dataLama(): ?Model
    {
        foreach ($this->route()->parameters() as $parameter) {
            if ($parameter instanceof Model) {
                return $parameter;
            }
        }

        return null;
    }

    public function authorize(): bool
    {
        $data = $this->dataLama();
        $pemilik = $this->tingkatUniversitas ? $this->user()->unit_iku : $this->user()->fakultas;

        return !$data || $data->fakultas === $pemilik;
    }

    protected function failedAuthorization(): void
    {
        abort(403, 'Anda tidak memiliki akses ke data ini.');
    }

    public function rules(): array
    {
        return array_merge([
            'tahun_akademik' => 'required|string',
            'triwulan' => 'required|integer|between:1,4',
        ], $this->aturanIku(), [
            'keterangan' => 'nullable|string',
            'lampiran' => ($this->dataLama() ? 'nullable' : 'required') . '|array',
            'lampiran.*' => "file|mimes:{$this->tipeFile}|max:51200",
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (['periksaKunci', 'periksaLogika', 'periksaDuplikat'] as $pemeriksaan) {
                    if ($validator->errors()->isNotEmpty()) {
                        return;
                    }
                    $this->{$pemeriksaan}($validator);
                }
            },
        ];
    }

    /**
     * Diperiksa di sini juga (selain di model) supaya file tidak terlanjur
     * diunggah ke Google Drive saat triwulannya sudah ditutup.
     */
    protected function periksaKunci(Validator $validator): void
    {
        $periode = [[$this->input('tahun_akademik'), $this->input('triwulan')]];
        if ($data = $this->dataLama()) {
            array_unshift($periode, [$data->tahun_akademik, $data->triwulan]);
        }

        foreach ($periode as [$tahun, $tw]) {
            if (!PeriodeTriwulan::isOpen($tahun, $tw)) {
                $validator->errors()->add('triwulan', PeriodeTriwulan::pesanTerkunci($tahun, $tw));
                return;
            }
        }
    }

    /**
     * Saat menambah data, duplikat ditangani controller dengan membuka form ubah.
     */
    protected function periksaDuplikat(Validator $validator): void
    {
        $data = $this->dataLama();
        if (!$data) {
            return;
        }

        $sudahAda = $data->newQuery()
            ->whereKeyNot($data->getKey())
            ->where('tahun_akademik', $this->input('tahun_akademik'))
            ->where('triwulan', $this->input('triwulan'))
            ->where('fakultas', $data->fakultas);

        foreach ($this->kolomPembeda() as $kolom) {
            $sudahAda->where($kolom, $this->input($kolom));
        }

        if ($sudahAda->exists()) {
            $validator->errors()->add('triwulan', "Data untuk triwulan {$this->input('triwulan')} tahun {$this->input('tahun_akademik')} sudah ada. Ubah data tersebut, bukan memindahkan data ini.");
        }
    }

    protected function jumlahkan(array $kolom): int
    {
        return array_sum(array_map(fn ($k) => $this->integer($k), $kolom));
    }
}
