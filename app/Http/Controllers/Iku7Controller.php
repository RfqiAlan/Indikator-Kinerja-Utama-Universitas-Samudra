<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku7Request;
use App\Models\Iku7Sdgs;
use Illuminate\Http\Request;

class Iku7Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;
        
        $data = Iku7Sdgs::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku7Sdgs::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall using DB-level aggregation
        $q = Iku7Sdgs::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalProgram    = $q->sum('total_program');
        $totalProgramSdgs = $q->sum('total_program_sdgs');
        $overallPercentage = $totalProgram > 0 ? ($totalProgramSdgs / $totalProgram) * 100 : 0;

        return view('iku7.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'totalProgram',
            'totalProgramSdgs',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();

        return view('iku7.create', compact('tahunAkademik'));
    }

    public function store(Iku7Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku7Sdgs::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku7.edit', $existing->id)
                ->with('warning', 'Data IKU 7 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU7');

        Iku7Sdgs::create($validated);

        return redirect()->route('user.iku7.index')
            ->with('success', 'Data IKU 7 berhasil ditambahkan.');
    }

    public function edit(Iku7Sdgs $iku7)
    {
        if ($iku7->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku7.edit', compact('iku7'));
    }

    public function update(Iku7Request $request, Iku7Sdgs $iku7)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU7', $iku7->lampiran_link);
        }

        $iku7->update($validated);

        return redirect()->route('user.iku7.index')
            ->with('success', 'Data IKU 7 berhasil diperbarui.');
    }

    public function destroy(Iku7Sdgs $iku7)
    {
        if ($iku7->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku7->delete();

        return redirect()->route('user.iku7.index')
            ->with('success', 'Data IKU 7 berhasil dihapus.');
    }
}
