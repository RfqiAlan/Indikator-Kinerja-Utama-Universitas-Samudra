<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku9Request;
use App\Models\Iku9Pendapatan;
use Illuminate\Http\Request;

class Iku9Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->unit_iku;
        
        $query = Iku9Pendapatan::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas);
        if ($triwulan && $triwulan !== 'Semua') {
            $query->where('triwulan', $triwulan);
        }
        $data = $query->first();

        $dbYears = Iku9Pendapatan::where('fakultas', $fakultas)
            ->select('tahun_akademik')->distinct()->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)->unique()->sortDesc()->values();

        return view('iku9.index', compact('data', 'tahunAkademik', 'availableYears', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        $fakultas = auth()->user()->unit_iku;

        return view('iku9.create', compact('tahunAkademik'));
    }

    public function store(Iku9Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->unit_iku;
        $existing = Iku9Pendapatan::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)->first();

        if ($existing) {
            return redirect()->route('user.iku9.edit', $existing->id)
                ->with('warning', 'Data IKU 9 untuk triwulan ini sudah ada.');
        }

        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU9');

        Iku9Pendapatan::create($validated);

        return redirect()->route('user.iku9.index')
            ->with('success', 'Data IKU 9 berhasil ditambahkan.');
    }

    public function edit(Iku9Pendapatan $iku9)
    {
        if ($iku9->fakultas !== auth()->user()->unit_iku) abort(403);
        return view('iku9.edit', compact('iku9'));
    }

    public function update(Iku9Request $request, Iku9Pendapatan $iku9)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU9', $iku9->lampiran_link);
        }

        $iku9->update($validated);

        return redirect()->route('user.iku9.index')
            ->with('success', 'Data IKU 9 berhasil diperbarui.');
    }

    public function destroy(Iku9Pendapatan $iku9)
    {
        if ($iku9->fakultas !== auth()->user()->unit_iku) abort(403);
        $iku9->delete();
        return redirect()->route('user.iku9.index')
            ->with('success', 'Data IKU 9 berhasil dihapus.');
    }
}
