<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku2Request;
use App\Models\Iku2LulusanBekerja;
use Illuminate\Http\Request;

class Iku2Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;

        $data = Iku2LulusanBekerja::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)
            ->orderBy('program_studi')
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku2LulusanBekerja::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall IKU 2 using DB-level aggregation
        $q = Iku2LulusanBekerja::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalLulusan     = $q->sum('total_lulusan');
        $totalResponden   = $q->sum('total_responden');
        $totalBekerja     = $q->sum('skor_bekerja');
        $totalStudiLanjut = $q->sum('studi_lanjut');
        $totalWirausaha   = $q->sum('skor_wirausaha');
        $overallPercentage = $totalResponden > 0
            ? (($totalBekerja + ($totalStudiLanjut * 0.6) + $totalWirausaha) / $totalResponden) * 100
            : 0;

        return view('iku2.index', compact(
            'data',
            'tahunAkademik',
            'availableYears',
            'totalLulusan',
            'totalResponden',
            'totalBekerja',
            'totalStudiLanjut',
            'totalWirausaha',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        return view('iku2.create', compact('tahunAkademik'));
    }

    public function store(Iku2Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku2LulusanBekerja::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $validated['fakultas'])
            ->where('program_studi', $validated['program_studi'])
            ->first();
        
        if ($existing) {
            return redirect()->route('user.iku2.edit', $existing->id)
                ->with('warning', 'Data untuk prodi ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU2');

        Iku2LulusanBekerja::create($validated);

        return redirect()->route('user.iku2.index')
            ->with('success', 'Data IKU 2 berhasil ditambahkan.');
    }

    public function edit(Iku2LulusanBekerja $iku2)
    {
        if ($iku2->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku2.edit', compact('iku2'));
    }

    public function update(Iku2Request $request, Iku2LulusanBekerja $iku2)
    {
        $validated = $request->validated();

        $validated['fakultas'] = auth()->user()->fakultas;

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU2', $iku2->lampiran_link);
        }

        $iku2->update($validated);

        return redirect()->route('user.iku2.index')
            ->with('success', 'Data IKU 2 berhasil diperbarui.');
    }

    public function destroy(Iku2LulusanBekerja $iku2)
    {
        if ($iku2->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku2->delete();

        return redirect()->route('user.iku2.index')
            ->with('success', 'Data IKU 2 berhasil dihapus.');
    }
}
