<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku8Request;
use App\Models\Iku8SdmKebijakan;
use Illuminate\Http\Request;

class Iku8Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;
        
        $data = Iku8SdmKebijakan::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku8SdmKebijakan::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall using DB-level aggregation
        $q = Iku8SdmKebijakan::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalSdm      = $q->sum('total_sdm');
        $totalTerlibat = $q->sum('total_terlibat');
        $overallPercentage = $totalSdm > 0 ? ($totalTerlibat / $totalSdm) * 100 : 0;

        return view('iku8.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'totalSdm',
            'totalTerlibat',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();

        return view('iku8.create', compact('tahunAkademik'));
    }

    public function store(Iku8Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku8SdmKebijakan::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku8.edit', $existing->id)
                ->with('warning', 'Data IKU 8 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU8');

        Iku8SdmKebijakan::create($validated);

        return redirect()->route('user.iku8.index')
            ->with('success', 'Data IKU 8 berhasil ditambahkan.');
    }

    public function edit(Iku8SdmKebijakan $iku8)
    {
        if ($iku8->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku8.edit', compact('iku8'));
    }

    public function update(Iku8Request $request, Iku8SdmKebijakan $iku8)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU8', $iku8->lampiran_link);
        }

        $iku8->update($validated);

        return redirect()->route('user.iku8.index')
            ->with('success', 'Data IKU 8 berhasil diperbarui.');
    }

    public function destroy(Iku8SdmKebijakan $iku8)
    {
        if ($iku8->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku8->delete();

        return redirect()->route('user.iku8.index')
            ->with('success', 'Data IKU 8 berhasil dihapus.');
    }
}
