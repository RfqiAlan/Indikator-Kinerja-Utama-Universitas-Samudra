<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku13Request;
use App\Models\Iku13KinerjaAnggaran;
use Illuminate\Http\Request;

class Iku13Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->unit_iku;
        
        $query = Iku13KinerjaAnggaran::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas);
        if ($triwulan && $triwulan !== 'Semua') {
            $query->where('triwulan', $triwulan);
        }
        $data = $query->first();

        $dbYears = Iku13KinerjaAnggaran::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        return view('iku13.index', compact('data', 'tahunAkademik', 'availableYears', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        $fakultas = auth()->user()->unit_iku;

        return view('iku13.create', compact('tahunAkademik'));
    }

    public function store(Iku13Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->unit_iku;
        $existing = Iku13KinerjaAnggaran::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku13.edit', $existing->id)
                ->with('warning', 'Data IKU 13 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU13');

        Iku13KinerjaAnggaran::create($validated);

        return redirect()->route('user.iku13.index')
            ->with('success', 'Data IKU 13 berhasil ditambahkan.');
    }

    public function edit(Iku13KinerjaAnggaran $iku13)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku13->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku13.edit', compact('iku13'));
    }

    public function update(Iku13Request $request, Iku13KinerjaAnggaran $iku13)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU13', $iku13->lampiran_link);
        }

        $iku13->update($validated);

        return redirect()->route('user.iku13.index')
            ->with('success', 'Data IKU 13 berhasil diperbarui.');
    }

    public function destroy(Iku13KinerjaAnggaran $iku13)
    {
        $fakultas = auth()->user()->unit_iku;
        if ($iku13->fakultas !== $fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku13->delete();

        return redirect()->route('user.iku13.index')
            ->with('success', 'Data IKU 13 berhasil dihapus.');
    }
}
