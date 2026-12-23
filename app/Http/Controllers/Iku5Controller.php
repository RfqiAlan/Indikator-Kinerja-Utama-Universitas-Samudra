<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku5Request;
use App\Models\Iku5LuaranKerjasama;
use Illuminate\Http\Request;

class Iku5Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->unit_iku;
        
        $data = Iku5LuaranKerjasama::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku5LuaranKerjasama::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall using DB-level aggregation
        $q = Iku5LuaranKerjasama::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalKerjasamaPt = $q->sum('total_kerjasama_pt');
        $totalLuaran      = $q->sum('total_luaran');
        $overallPercentage = $totalKerjasamaPt > 0 ? ($totalLuaran / $totalKerjasamaPt) * 100 : 0;

        return view('iku5.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'totalKerjasamaPt',
            'totalLuaran',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();

        return view('iku5.create', compact('tahunAkademik'));
    }

    public function store(Iku5Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->unit_iku;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku5LuaranKerjasama::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku5.edit', $existing->id)
                ->with('warning', 'Data IKU 5 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU5');

        Iku5LuaranKerjasama::create($validated);

        return redirect()->route('user.iku5.index')
            ->with('success', 'Data IKU 5 berhasil ditambahkan.');
    }

    public function edit(Iku5LuaranKerjasama $iku5)
    {
        if ($iku5->fakultas !== auth()->user()->unit_iku) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku5.edit', compact('iku5'));
    }

    public function update(Iku5Request $request, Iku5LuaranKerjasama $iku5)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU5', $iku5->lampiran_link);
        }

        $iku5->update($validated);

        return redirect()->route('user.iku5.index')
            ->with('success', 'Data IKU 5 berhasil diperbarui.');
    }

    public function destroy(Iku5LuaranKerjasama $iku5)
    {
        if ($iku5->fakultas !== auth()->user()->unit_iku) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku5->delete();

        return redirect()->route('user.iku5.index')
            ->with('success', 'Data IKU 5 berhasil dihapus.');
    }
}
