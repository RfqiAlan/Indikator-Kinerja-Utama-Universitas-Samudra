<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku6Request;
use App\Models\Iku6Publikasi;
use Illuminate\Http\Request;

class Iku6Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;
        
        $data = Iku6Publikasi::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku6Publikasi::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall using DB-level aggregation
        $q = Iku6Publikasi::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalPublikasi = $q->sum('total_publikasi');
        $skorPublikasi  = $q->sum('skor_publikasi');
        $overallPercentage = $totalPublikasi > 0 ? ($skorPublikasi / $totalPublikasi) * 100 : 0;

        return view('iku6.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'totalPublikasi',
            'skorPublikasi',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();

        return view('iku6.create', compact('tahunAkademik'));
    }

    public function store(Iku6Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku6Publikasi::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku6.edit', $existing->id)
                ->with('warning', 'Data IKU 6 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU6');

        Iku6Publikasi::create($validated);

        return redirect()->route('user.iku6.index')
            ->with('success', 'Data IKU 6 berhasil ditambahkan.');
    }

    public function edit(Iku6Publikasi $iku6)
    {
        if ($iku6->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku6.edit', compact('iku6'));
    }

    public function update(Iku6Request $request, Iku6Publikasi $iku6)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU6', $iku6->lampiran_link);
        }

        $iku6->update($validated);

        return redirect()->route('user.iku6.index')
            ->with('success', 'Data IKU 6 berhasil diperbarui.');
    }

    public function destroy(Iku6Publikasi $iku6)
    {
        if ($iku6->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku6->delete();

        return redirect()->route('user.iku6.index')
            ->with('success', 'Data IKU 6 berhasil dihapus.');
    }
}
