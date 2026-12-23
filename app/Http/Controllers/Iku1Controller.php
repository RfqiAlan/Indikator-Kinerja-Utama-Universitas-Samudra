<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku1Request;
use App\Models\Iku1Aee;
use App\Models\Prodi;
use Illuminate\Http\Request;

class Iku1Controller extends Controller
{
    use MengunggahLampiran;

    private function resolveFakultas(?string $userFakultas, ?string $programStudi): ?string
    {
        if ($userFakultas) {
            return $userFakultas;
        }

        if (!$programStudi) {
            return null;
        }

        foreach (\App\Models\Fakultas::getAllAsConfig() as $key => $fakultas) {
            if (!empty($fakultas['prodi'][$programStudi])) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Display IKU 1 dashboard
     */
    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = $this->resolveFakultas(auth()->user()->fakultas, null);
        
        $data = Iku1Aee::where('tahun_akademik', $tahunAkademik)
                       ->where('fakultas', $fakultas)
                       ->orderBy('jenjang')
                       ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();
        
        $aeePt = Iku1Aee::calculateAeePt($tahunAkademik, $fakultas, $triwulan);
        
        // Get available years
        $dbYears = Iku1Aee::where('fakultas', $fakultas)
                                 ->select('tahun_akademik')
                                 ->distinct()
                                 ->pluck('tahun_akademik');
        
        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        return view('iku1.index', compact('data', 'aeePt', 'tahunAkademik', 'availableYears', 'triwulan'));
    }

    /**
     * Show form to create new entry
     */
    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        
        return view('iku1.create', compact('tahunAkademik'));
    }

    /**
     * Store new IKU 1 data
     */
    public function store(Iku1Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        
        // Auto-lookup jenjang from Prodi
        $prodi = Prodi::where('kode', $validated['program_studi'])->first();
        $validated['jenjang'] = $prodi->jenjang ?? 'S1';
        
        // Check for duplicate - same prodi, tahun, fakultas, triwulan
        $existing = Iku1Aee::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->where('program_studi', $validated['program_studi'])
            ->first();
        
        if ($existing) {
            return redirect()->route('user.iku1.edit', $existing->id)
                ->with('warning', 'Data untuk prodi ini sudah ada. Silakan edit data yang sudah ada.');
        }

        // Set AEE Ideal based on jenjang
        $validated['aee_ideal'] = Iku1Aee::getAeeIdeal($validated['jenjang']);
        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU1');

        Iku1Aee::create($validated);

        return redirect()->route('user.iku1.index', ['tahun' => $validated['tahun_akademik']])
                         ->with('success', 'Data IKU 1 berhasil ditambahkan!');
    }

    /**
     * Show edit form
     */
    public function edit(Iku1Aee $iku1)
    {
        // Ownership check: ensure user can only edit their own faculty's data
        if ($iku1->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku1.edit', compact('iku1'));
    }

    /**
     * Update IKU 1 data
     */
    public function update(Iku1Request $request, Iku1Aee $iku1)
    {
        $validated = $request->validated();

        // Auto-lookup jenjang from Prodi
        $prodi = Prodi::where('kode', $validated['program_studi'])->first();
        $validated['jenjang'] = $prodi->jenjang ?? $iku1->jenjang ?? 'S1';

        // Set AEE Ideal based on jenjang
        $validated['aee_ideal'] = Iku1Aee::getAeeIdeal($validated['jenjang']);

        $resolvedFakultas = $this->resolveFakultas(auth()->user()->fakultas, $validated['program_studi'] ?? $iku1->program_studi);
        $validated['fakultas'] = $resolvedFakultas ?? $iku1->fakultas;

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU1', $iku1->lampiran_link);
        }

        $iku1->update($validated);

        return redirect()->route('user.iku1.index', ['tahun' => $validated['tahun_akademik']])
                         ->with('success', 'Data IKU 1 berhasil diperbarui!');
    }

    /**
     * Delete IKU 1 data
     */
    public function destroy(Iku1Aee $iku1)
    {
        // Ownership check
        if ($iku1->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $tahun = $iku1->tahun_akademik;
        
        $iku1->delete();

        return redirect()->route('user.iku1.index', ['tahun' => $tahun])
                         ->with('success', 'Data IKU 1 berhasil dihapus!');
    }
}
