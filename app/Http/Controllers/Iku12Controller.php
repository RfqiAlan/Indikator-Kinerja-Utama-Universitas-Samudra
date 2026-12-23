<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku12Request;
use App\Models\Iku12KesejahteraanDosen;
use Illuminate\Http\Request;

class Iku12Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->unit_iku;
        
        $query = Iku12KesejahteraanDosen::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas);
        if ($triwulan && $triwulan !== 'Semua') {
            $query->where('triwulan', $triwulan);
        }
        $data = $query->first();

        $dbYears = Iku12KesejahteraanDosen::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        return view('iku12.index', compact('data', 'tahunAkademik', 'availableYears', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        $fakultas = auth()->user()->unit_iku;

        return view('iku12.create', compact('tahunAkademik'));
    }

    public function store(Iku12Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->unit_iku;
        $existing = Iku12KesejahteraanDosen::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku12.edit', $existing->id)
                ->with('warning', 'Data IKU 12 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        // Convert checkboxes to boolean since unchecked checkboxes aren't sent in the request
        $checkboxes = [
            'ada_dokumen_perencanaan',
            'memuat_kesejahteraan_finansial',
            'memuat_kesejahteraan_non_finansial',
            'memenuhi_standar_penghasilan',
            'ada_indikator_kinerja',
            'ditetapkan_pimpinan',
            'terintegrasi_renstra',
        ];

        foreach ($checkboxes as $field) {
            $validated[$field] = $request->has($field);
        }

        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU12');

        Iku12KesejahteraanDosen::create($validated);

        return redirect()->route('user.iku12.index')
            ->with('success', 'Data IKU 12 berhasil ditambahkan.');
    }

    public function edit(Iku12KesejahteraanDosen $iku12)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku12->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku12.edit', compact('iku12'));
    }

    public function update(Iku12Request $request, Iku12KesejahteraanDosen $iku12)
    {
        $validated = $request->validated();

        $checkboxes = [
            'ada_dokumen_perencanaan',
            'memuat_kesejahteraan_finansial',
            'memuat_kesejahteraan_non_finansial',
            'memenuhi_standar_penghasilan',
            'ada_indikator_kinerja',
            'ditetapkan_pimpinan',
            'terintegrasi_renstra',
        ];

        foreach ($checkboxes as $field) {
            $validated[$field] = $request->has($field);
        }

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU12', $iku12->lampiran_link);
        }

        $iku12->update($validated);

        return redirect()->route('user.iku12.index')
            ->with('success', 'Data IKU 12 berhasil diperbarui.');
    }

    public function destroy(Iku12KesejahteraanDosen $iku12)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku12->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku12->delete();

        return redirect()->route('user.iku12.index')
            ->with('success', 'Data IKU 12 berhasil dihapus.');
    }
}
