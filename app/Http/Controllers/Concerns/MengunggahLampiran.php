<?php

namespace App\Http\Controllers\Concerns;

use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait MengunggahLampiran
{
    /**
     * Unggah semua lampiran ke Google Drive dan kembalikan daftar link-nya.
     * Bila ada satu file yang gagal, seluruh proses dibatalkan supaya data
     * tidak tersimpan tanpa bukti pendukung.
     *
     * @throws ValidationException
     */
    protected function unggahLampiran(Request $request, string $folder, ?array $linkLama = null): array
    {
        $drive = app(GoogleDriveService::class);
        $namaFakultas = $request->user()->fakultas_nama ?? 'Umum';
        $linkBaru = [];

        foreach ($request->file('lampiran', []) as $file) {
            $link = $drive->upload($file, $folder, $namaFakultas, $request->input('triwulan'));

            if (!$link) {
                foreach ($linkBaru as $terunggah) {
                    $drive->deleteByLink($terunggah);
                }

                throw ValidationException::withMessages([
                    'lampiran' => 'File "' . $file->getClientOriginalName() . '" gagal diunggah ke Google Drive. '
                        . 'Data belum disimpan. Periksa koneksi Google Drive Anda, pilih ulang file, lalu coba lagi.',
                ]);
            }

            $linkBaru[] = $link;
        }

        return array_merge($linkLama ?? [], $linkBaru);
    }
}
