<?php

namespace App\Http\Controllers;

use App\Models\Penyewaan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateFileController extends Controller
{
    public function buktiBayar(Penyewaan $penyewaan): BinaryFileResponse
    {
        Gate::authorize('viewBuktiBayar', $penyewaan);

        $path = $penyewaan->bukti_bayar_path;
        if (! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
