<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use App\Models\RentalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalRequestController extends Controller
{
    /**
     * Menampilkan pengajuan sewa milik pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $rentalRequests = RentalRequest::with('motor')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Daftar pengajuan sewa berhasil diambil.',
            'data' => $rentalRequests,
        ], 200);
    }

    /**
     * Membuat pengajuan sewa motor baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'motor_id' => ['required', 'integer', 'exists:motors,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $rentalRequest = DB::transaction(function () use ($request, $validated) {
            $motor = Motor::whereKey($validated['motor_id'])
                ->lockForUpdate()
                ->first();

            if (!$motor || $motor->status !== 'available') {
                throw ValidationException::withMessages([
                    'motor_id' => ['Motor tidak tersedia untuk disewa.'],
                ]);
            }

            $pendingCount = RentalRequest::where('user_id', $request->user()->id)
                ->where('status', 'pending')
                ->count();

            if ($pendingCount >= 3) {
                throw ValidationException::withMessages([
                    'rental_request' => ['Maksimal hanya 3 pengajuan sewa berstatus pending.'],
                ]);
            }

            return RentalRequest::create([
                'user_id' => $request->user()->id,
                'motor_id' => $motor->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => 'pending',
            ]);
        });

        return response()->json([
            'message' => 'Pengajuan sewa berhasil dibuat.',
            'data' => $rentalRequest->load('motor'),
        ], 201);
    }
}
