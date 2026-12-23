<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku4Request;
use App\Models\Iku4RekognisiDosen;
use Illuminate\Http\Request;

class Iku4Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;
        
        $data = Iku4RekognisiDosen::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku4RekognisiDosen::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Calculate overall using DB-level aggregation
        $q = Iku4RekognisiDosen::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); });
        $totalDosenPt      = $q->sum('total_dosen_pt');
        $totalDosenRekognisi = $q->sum('total_dosen_rekognisi');
        $overallRekognisiPercentage = $totalDosenPt > 0 ? ($totalDosenRekognisi / $totalDosenPt) * 100 : 0;

        $totalDosenS3       = $q->sum('total_dosen_s3');
        $totalDosenTetapPt  = $q->sum('total_dosen_tetap_pt');
        $overallS3Percentage = $totalDosenTetapPt > 0 ? ($totalDosenS3 / $totalDosenTetapPt) * 100 : 0;

        $overallPercentage = $overallRekognisiPercentage;

        return view('iku4.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'overallRekognisiPercentage',
            'overallS3Percentage',
            'overallPercentage', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();

        return view('iku4.create', compact('tahunAkademik'));
    }

    public function store(Iku4Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        $validated['fakultas'] = $fakultas;

        // Check for duplicate
        $existing = Iku4RekognisiDosen::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku4.edit', $existing->id)
                ->with('warning', 'Data IKU 4 untuk triwulan ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU4');

        Iku4RekognisiDosen::create($validated);

        return redirect()->route('user.iku4.index')
            ->with('success', 'Data IKU 4 berhasil ditambahkan.');
    }

    public function edit(Iku4RekognisiDosen $iku4)
    {
        if ($iku4->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku4.edit', compact('iku4'));
    }

    public function update(Iku4Request $request, Iku4RekognisiDosen $iku4)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU4', $iku4->lampiran_link);
        }

        $iku4->update($validated);

        return redirect()->route('user.iku4.index')
            ->with('success', 'Data IKU 4 berhasil diperbarui.');
    }

    public function destroy(Iku4RekognisiDosen $iku4)
    {
        if ($iku4->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku4->delete();

        return redirect()->route('user.iku4.index')
            ->with('success', 'Data IKU 4 berhasil dihapus.');
    }
}
