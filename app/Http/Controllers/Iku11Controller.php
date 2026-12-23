<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku11Request;
use App\Models\Iku11TataKelola;
use Illuminate\Http\Request;

class Iku11Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->unit_iku;
        
        $query = Iku11TataKelola::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas);
        if ($triwulan && $triwulan !== 'Semua') {
            $query->where('triwulan', $triwulan);
        }
        $data = $query->first();

        $dbYears = Iku11TataKelola::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        $opiniOptions = Iku11TataKelola::OPINI_OPTIONS;
        $predikatOptions = Iku11TataKelola::PREDIKAT_SAKIP;

        return view('iku11.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'opiniOptions',
            'predikatOptions', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        $fakultas = auth()->user()->unit_iku;

        $opiniOptions = Iku11TataKelola::OPINI_OPTIONS;
        return view('iku11.create', compact('tahunAkademik', 'opiniOptions'));
    }

    public function store(Iku11Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->unit_iku;
        $existing = Iku11TataKelola::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku11.edit', $existing->id)
                ->with('warning', 'Data IKU 11 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU11');

        Iku11TataKelola::create($validated);

        return redirect()->route('user.iku11.index')
            ->with('success', 'Data IKU 11 berhasil ditambahkan.');
    }

    public function edit(Iku11TataKelola $iku11)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku11->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $opiniOptions = Iku11TataKelola::OPINI_OPTIONS;
        return view('iku11.edit', compact('iku11', 'opiniOptions'));
    }

    public function update(Iku11Request $request, Iku11TataKelola $iku11)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU11', $iku11->lampiran_link);
        }

        $iku11->update($validated);

        return redirect()->route('user.iku11.index')
            ->with('success', 'Data IKU 11 berhasil diperbarui.');
    }

    public function destroy(Iku11TataKelola $iku11)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku11->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku11->delete();

        return redirect()->route('user.iku11.index')
            ->with('success', 'Data IKU 11 berhasil dihapus.');
    }
}
