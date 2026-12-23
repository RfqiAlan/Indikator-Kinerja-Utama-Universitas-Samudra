<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MengunggahLampiran;
use App\Http\Requests\Iku\Iku10Request;
use App\Models\Iku10ZonaIntegritas;
use Illuminate\Http\Request;

class Iku10Controller extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    use MengunggahLampiran;

    public static function middleware(): array
    {
        return [
            new \Illuminate\Routing\Controllers\Middleware(function ($request, $next) {
                $user = auth()->user();
                // Block role 'user' array who don't belong to fakultas 'fp' or 'feb'.
                if ($user && $user->role === 'user' && !in_array($user->fakultas, ['fp', 'feb'])) {
                    return redirect()->route('dashboard')->with('error', 'Fakultas Anda tidak memiliki akses ke IKU 10. Hanya Fakultas Pertanian dan Ekonomi yang dapat mengaksesnya.');
                }
                return $next($request);
            }),
        ];
    }

    public function index(Request $request)
    {
        $tahunAkademik = $request->get('tahun', get_tahun_akademik());
        $triwulan = $request->get('triwulan');
        $fakultas = auth()->user()->fakultas;
        
        $data = Iku10ZonaIntegritas::where('tahun_akademik', $tahunAkademik)
            ->where('fakultas', $fakultas)
            ->orderBy('nama_unit')
            ->when($triwulan && $triwulan !== 'Semua', function($q) use ($triwulan) { return $q->where('triwulan', $triwulan); })->get();

        $dbYears = Iku10ZonaIntegritas::where('fakultas', $fakultas)
            ->select('tahun_akademik')
            ->distinct()
            ->pluck('tahun_akademik');

        $availableYears = collect(get_tahun_akademik_list())
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();

        // Count by status
        $totalUnit = $data->count();
        $countByStatus = $data->groupBy('status')->map->count();

        return view('iku10.index', compact(
            'data', 
            'tahunAkademik', 
            'availableYears',
            'totalUnit',
            'countByStatus', 'triwulan'));
    }

    public function create()
    {
        $tahunAkademik = get_tahun_akademik();
        $statusOptions = Iku10ZonaIntegritas::STATUS_OPTIONS;
        return view('iku10.create', compact('tahunAkademik', 'statusOptions'));
    }

    public function store(Iku10Request $request)
    {
        $validated = $request->validated();

        $validated['dokumen_lengkap'] = $request->has('dokumen_lengkap');
        $validated['terdaftar_kemenpan'] = $request->has('terdaftar_kemenpan');
        $validated['fakultas'] = auth()->user()->fakultas;

        // Check for duplicate
        $existing = Iku10ZonaIntegritas::where('tahun_akademik', $validated['tahun_akademik'])
            ->where('triwulan', $validated['triwulan'])
            ->where('fakultas', $validated['fakultas'])
            ->where('nama_unit', $validated['nama_unit'])
            ->first();

        if ($existing) {
            return redirect()->route('user.iku10.edit', $existing->id)
                ->with('warning', 'Data IKU 10 untuk unit ini sudah ada. Silakan edit data yang sudah ada.');
        }

        $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU10');

        Iku10ZonaIntegritas::create($validated);

        return redirect()->route('user.iku10.index')
            ->with('success', 'Data IKU 10 berhasil ditambahkan.');
    }

    public function edit(Iku10ZonaIntegritas $iku10)
    {
        if ($iku10->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $statusOptions = Iku10ZonaIntegritas::STATUS_OPTIONS;
        return view('iku10.edit', compact('iku10', 'statusOptions'));
    }

    public function update(Iku10Request $request, Iku10ZonaIntegritas $iku10)
    {
        $validated = $request->validated();

        $validated['dokumen_lengkap'] = $request->has('dokumen_lengkap');
        $validated['terdaftar_kemenpan'] = $request->has('terdaftar_kemenpan');

        if ($request->hasFile('lampiran')) {
            $validated['lampiran_link'] = $this->unggahLampiran($request, 'IKU10', $iku10->lampiran_link);
        }

        $iku10->update($validated);

        return redirect()->route('user.iku10.index')
            ->with('success', 'Data IKU 10 berhasil diperbarui.');
    }

    public function destroy(Iku10ZonaIntegritas $iku10)
    {
        if ($iku10->fakultas !== auth()->user()->fakultas) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        $iku10->delete();

        return redirect()->route('user.iku10.index')
            ->with('success', 'Data IKU 10 berhasil dihapus.');
    }
}
