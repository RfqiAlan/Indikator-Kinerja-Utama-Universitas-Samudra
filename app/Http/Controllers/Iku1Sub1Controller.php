<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku1Sub1Request;
use App\Models\Iku1Sub1;
use Illuminate\Http\Request;

class Iku1Sub1Controller extends Controller
{
    use MengunggahLampiran;

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;

        $data = Iku1Sub1::where('tahun_akademik', $tahunAkademik);
        if ($triwulan && $triwulan !== 'Semua') {
            $data = $data->where('triwulan', $triwulan);
        }
        if ($fakultas) {
            $data->where('fakultas', $fakultas);
        }
        $data = $data->get();

        $dbYears = Iku1Sub1::select('tahun_akademik')->distinct()->pluck('tahun_akademik');
        $availableYears = collect(get_tahun_akademik_list())->merge($dbYears)->unique()->sortDesc()->values();

        return view('iku1_sub1.index', compact('data', 'tahunAkademik', 'availableYears', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        return view('iku1_sub1.create', compact('tahunAkademik'));
    }

    public function store(Iku1Sub1Request $request)
    {
        $validated = $request->validated();

        $fakultas = auth()->user()->fakultas;
        
        $existing = Iku1Sub1::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $fakultas)
            ->first();

        if ($existing) {
            return redirect()->route('user.iku1_sub1.edit', $existing->id)
                ->with('warning', 'Data untuk fakultas ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['fakultas'] = $fakultas;

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU1_SUB1');

        Iku1Sub1::create($validated);

        return redirect()->route('user.iku1_sub1.index', ['tahun' => $validated['tahun_akademik']])
            ->with('success', 'Data IKU 1.1 berhasil ditambahkan!');
    }

    public function edit(Iku1Sub1 $iku1Sub1)
    {
        if ($iku1Sub1->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return view('iku1_sub1.edit', compact('iku1Sub1'));
    }

    public function update(Iku1Sub1Request $request, Iku1Sub1 $iku1Sub1)
    {
        $validated = $request->validated();

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU1_SUB1', $iku1Sub1->lampiran_link);
        }

        $iku1Sub1->update($validated);

        return redirect()->route('user.iku1_sub1.index', ['tahun' => $validated['tahun_akademik']])
            ->with('success', 'Data IKU 1.1 berhasil diperbarui!');
    }

    public function destroy(Iku1Sub1 $iku1Sub1)
    {
        if ($iku1Sub1->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $tahun = $iku1Sub1->tahun_akademik;
        
        $iku1Sub1->delete();

        return redirect()->route('user.iku1_sub1.index', ['tahun' => $tahun])
            ->with('success', 'Data IKU 1.1 berhasil dihapus!');
    }
}
