<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckAvailabilityRequest;
use App\Models\Barang;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function barang(CheckAvailabilityRequest $request, Barang $barang): JsonResponse
    {
        $validated = $request->validated();

        return response()->json(
            $this->availabilityService->getBarangAvailability(
                $barang,
                (string) $validated['tgl_mulai'],
                (string) $validated['tgl_selesai'],
            ),
        );
    }
}
