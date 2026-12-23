<?php

namespace App\Http\Controllers;

use App\Models\Iku10ZonaIntegritas;
use App\Models\Iku11TataKelola;
use App\Models\Iku1Aee;
use App\Models\Iku2LulusanBekerja;
use App\Models\Iku3KegiatanMahasiswa;
use App\Models\Iku4RekognisiDosen;
use App\Models\Iku5LuaranKerjasama;
use App\Models\Iku6Publikasi;
use App\Models\Iku7Sdgs;
use App\Models\Iku8SdmKebijakan;
use App\Models\Iku9Pendapatan;
use App\Models\RekapIku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RekapIkuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tahunAkademik = request()->get('tahun', get_tahun_akademik());
        $fakultas = auth()->user()->fakultas;
        $unit = auth()->user()->unit_iku;

        $iku1Data = Iku1Aee::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku2Data = Iku2LulusanBekerja::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku3Data = Iku3KegiatanMahasiswa::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku4Data = Iku4RekognisiDosen::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku5Data = Iku5LuaranKerjasama::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit)->get();
        $iku6Data = Iku6Publikasi::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku7Data = Iku7Sdgs::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku8Data = Iku8SdmKebijakan::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku9Data = Iku9Pendapatan::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit)->get();
        $iku10Data = Iku10ZonaIntegritas::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->get();
        $iku11Data = Iku11TataKelola::where('tahun_akademik', $tahunAkademik)->first();
        $iku12Data = \App\Models\Iku12KesejahteraanDosen::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit)->orderByDesc('triwulan')->first();
        $iku13Data = \App\Models\Iku13KinerjaAnggaran::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit)->first();

        // ----- IKU 2 aggregation (DB-level) -----
        $iku2q = Iku2LulusanBekerja::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku2TotalLulusan = $iku2q->sum('total_lulusan');
        $iku2TotalBekerja = $iku2q->sum('skor_bekerja');
        $iku2TotalStudiLanjut = $iku2q->sum('studi_lanjut');
        $iku2TotalWirausaha = $iku2q->sum('skor_wirausaha');
        $iku2Percentage = $iku2Data->isEmpty()
            ? null
            : ($iku2TotalLulusan > 0
                ? (($iku2TotalBekerja + $iku2TotalStudiLanjut + $iku2TotalWirausaha) / $iku2TotalLulusan) * 100
                : 0);

        // ----- IKU 3 aggregation (DB-level) -----
        $iku3q = Iku3KegiatanMahasiswa::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku3TotalMahasiswa = $iku3q->sum('total_mahasiswa');
        $iku3TotalBerkegiatan = $iku3q->sum('total_berkegiatan');
        $iku3Percentage = $iku3Data->isEmpty()
            ? null
            : ($iku3TotalMahasiswa > 0 ? ($iku3TotalBerkegiatan / $iku3TotalMahasiswa) * 100 : 0);

        // ----- IKU 4 aggregation (DB-level) -----
        $iku4q = Iku4RekognisiDosen::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku4TotalDosen = $iku4q->sum('total_dosen_pt');
        $iku4TotalRekognisi = $iku4q->sum('total_dosen_rekognisi');
        $iku4Percentage = $iku4Data->isEmpty()
            ? null
            : ($iku4TotalDosen > 0 ? ($iku4TotalRekognisi / $iku4TotalDosen) * 100 : 0);

        // ----- IKU 5 aggregation (DB-level) -----
        $iku5q = Iku5LuaranKerjasama::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit);
        $iku5TotalDosen = $iku5q->sum('total_kerjasama_pt');
        $iku5TotalLuaran = $iku5q->sum('total_luaran');
        $iku5Percentage = $iku5Data->isEmpty()
            ? null
            : ($iku5TotalDosen > 0 ? ($iku5TotalLuaran / $iku5TotalDosen) * 100 : 0);

        // ----- IKU 6 aggregation (DB-level) -----
        $iku6q = Iku6Publikasi::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku6TotalPublikasi = $iku6q->sum('total_publikasi');
        $iku6SkorPublikasi = $iku6q->sum('skor_publikasi');
        $iku6Percentage = $iku6Data->isEmpty()
            ? null
            : ($iku6TotalPublikasi > 0 ? ($iku6SkorPublikasi / $iku6TotalPublikasi) * 100 : 0);

        // ----- IKU 7 aggregation (DB-level) -----
        $iku7q = Iku7Sdgs::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku7TotalProgram = $iku7q->sum('total_program');
        $iku7TotalProgramSdgs = $iku7q->sum('total_program_sdgs');
        $iku7Percentage = $iku7Data->isEmpty()
            ? null
            : ($iku7TotalProgram > 0 ? ($iku7TotalProgramSdgs / $iku7TotalProgram) * 100 : 0);

        // ----- IKU 8 aggregation (DB-level) -----
        $iku8q = Iku8SdmKebijakan::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku8TotalSdm = $iku8q->sum('total_sdm');
        $iku8TotalTerlibat = $iku8q->sum('total_terlibat');
        $iku8Percentage = $iku8Data->isEmpty()
            ? null
            : ($iku8TotalSdm > 0 ? ($iku8TotalTerlibat / $iku8TotalSdm) * 100 : 0);

        // ----- IKU 9 aggregation (DB-level) -----
        $iku9q = Iku9Pendapatan::where('tahun_akademik', $tahunAkademik)->where('fakultas', $unit);
        $iku9TotalPendapatan = $iku9q->sum('total_pendapatan');
        $iku9TotalNonUkt = $iku9q->sum('pendapatan_non_mahasiswa');
        $iku9Percentage = $iku9Data->isEmpty()
            ? null
            : ($iku9TotalPendapatan > 0 ? ($iku9TotalNonUkt / $iku9TotalPendapatan) * 100 : 0);

        // ----- IKU 10 aggregation (DB-level) -----
        $iku10q = Iku10ZonaIntegritas::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas);
        $iku10TotalUnit = $iku10Data->count();
        $iku10Percentage = $iku10Data->isEmpty()
            ? null
            : $iku10TotalUnit;

        $ikuStats = [
            'IKU 1' => $iku1Data->isEmpty()
                ? null
                : Iku1Aee::where('tahun_akademik', $tahunAkademik)->where('fakultas', $fakultas)->avg('tingkat_pencapaian'),
            'IKU 2' => $iku2Percentage,
            'IKU 3' => $iku3Percentage,
            'IKU 4' => $iku4Percentage,
            'IKU 5' => $iku5Percentage,
            'IKU 6' => $iku6Percentage,
            'IKU 7' => $iku7Percentage,
            'IKU 8' => $iku8Percentage,
            'IKU 9' => $iku9Percentage,
            'IKU 10' => $iku10Percentage,
            'IKU 11' => $iku11Data && $iku11Data->nilai_sakip !== null
                ? (float) $iku11Data->nilai_sakip
                : null,
            'IKU 12' => $iku12Data ? ($iku12Data->status_validasi ? 100 : 0) : null,
            'IKU 13' => $iku13Data ? 100 : null,
        ];

        $ikuStats = collect($ikuStats)->map(fn($value) => $value === null ? null : round($value, 2));

        $ikus = RekapIku::orderBy('jenis_iku')->get();
        $activeIku = null;
        return view('iku.index', compact('ikus', 'activeIku', 'ikuStats'));
    }

    /**
     * Filter by specific IKU
     */
    public function filter(Request $request)
    {
        $ikuType = $request->query('iku', 'IKU 1');
        $ikus = RekapIku::where('jenis_iku', $ikuType)->get();
        $activeIku = $ikuType;
        $ikuInfo = config('iku.daftar')[$ikuType] ?? ['title' => $ikuType, 'desc' => ''];

        return view('iku.filter', compact('ikus', 'activeIku', 'ikuType', 'ikuInfo'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $defaultIku = $request->query('iku', null);
        $activeIku = $defaultIku;
        return view('iku.create', compact('defaultIku', 'activeIku'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_iku' => 'required|string|max:50',
            'kriteria' => 'required|string',
            'jumlah' => 'nullable|numeric',
            'persentase_capaian' => 'nullable|numeric',
            'target' => 'nullable|numeric',
        ]);

        $iku = RekapIku::create($validated);

        // Log activity
        activity_log('create', 'RekapIku', $iku->id, "Menambahkan data IKU: {$iku->jenis_iku}");

        return redirect()->route('user.iku.filter', ['iku' => $iku->jenis_iku])->with('success', 'Data IKU berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(RekapIku $iku)
    {
        $activeIku = $iku->jenis_iku;
        return view('iku.show', compact('iku', 'activeIku'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RekapIku $iku)
    {
        $activeIku = $iku->jenis_iku;
        return view('iku.edit', compact('iku', 'activeIku'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RekapIku $iku)
    {
        $validated = $request->validate([
            'jenis_iku' => 'required|string|max:50',
            'kriteria' => 'required|string',
            'jumlah' => 'nullable|numeric',
            'persentase_capaian' => 'nullable|numeric',
            'target' => 'nullable|numeric',
        ]);

        $iku->update($validated);

        // Log activity
        activity_log('update', 'RekapIku', $iku->id, "Mengupdate data IKU: {$iku->jenis_iku}");

        return redirect()->route('user.iku.filter', ['iku' => $iku->jenis_iku])->with('success', 'Data IKU berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RekapIku $iku)
    {
        $jenisIku = $iku->jenis_iku;
        $ikuId = $iku->id;
        $iku->delete();

        // Log activity
        activity_log('delete', 'RekapIku', $ikuId, "Menghapus data IKU: {$jenisIku}");

        return redirect()->route('user.iku.filter', ['iku' => $jenisIku])->with('success', 'Data IKU berhasil dihapus.');
    }
}
