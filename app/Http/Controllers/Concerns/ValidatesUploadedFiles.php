<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

trait ValidatesUploadedFiles
{
    /**
     * Memeriksa kondisi error unggahan PHP sebelum validasi Laravel dijalankan.
     */
    protected function validateUploadedFile(
        Request $request,
        string $field,
        string $emptyMessage,
        bool $required = true,
        string $logContext = 'File'
    ): ?RedirectResponse {
        $file = $request->file($field);

        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            if (! $required) {
                return null;
            }

            return back()->withErrors([$field => $emptyMessage])->withInput();
        }

        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            return back()->withErrors([$field => 'Ukuran berkas melebihi batas maksimal server.'])->withInput();
        }

        if (! $file->isValid()) {
            Log::warning("{$logContext} upload invalid", [
                'error_code' => $file->getError(),
                'error_msg' => $file->getErrorMessage(),
                'client_name' => $file->getClientOriginalName(),
            ]);

            $errorMessage = match ($file->getError()) {
                UPLOAD_ERR_PARTIAL => 'Pengunggahan berkas terputus atau berkas sedang dibuka/terkunci oleh aplikasi lain. Silakan tutup aplikasi pembaca berkas dan coba lagi.',
                UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis berkas ke direktori sementara.',
                UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara penyimpanan berkas tidak ditemukan di server.',
                default => 'Terjadi kesalahan saat mengunggah berkas: '.$file->getErrorMessage(),
            };

            return back()->withErrors([$field => $errorMessage])->withInput();
        }

        return null;
    }
}
