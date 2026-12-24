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
    // User melihat pengajuan miliknya sendiri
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

    // User membuat pengajuan sewa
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
                    'rental_request' => [
                        'Maksimal hanya 3 pengajuan sewa berstatus pending.',
                    ],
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

    // Admin melihat seluruh pengajuan dari semua user
    public function adminIndex(): JsonResponse
    {
        $rentalRequests = RentalRequest::with([
            'user:id,name,email',
            'motor',
        ])->latest()->get();

        return response()->json([
            'message' => 'Seluruh pengajuan sewa berhasil diambil.',
            'data' => $rentalRequests,
        ], 200);
    }

    // Admin menyetujui pengajuan
    public function approve(RentalRequest $rentalRequest): JsonResponse
    {
        $updatedRequest = DB::transaction(function () use ($rentalRequest) {
            $rentalRequest = RentalRequest::whereKey($rentalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rentalRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan pending yang dapat disetujui.'],
                ]);
            }

            $motor = Motor::whereKey($rentalRequest->motor_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($motor->status !== 'available') {
                throw ValidationException::withMessages([
                    'motor_id' => ['Motor sudah tidak tersedia.'],
                ]);
            }

            $motor->update([
                'status' => 'rented',
            ]);

            $rentalRequest->update([
                'status' => 'approved',
            ]);

            return $rentalRequest;
        });

        return response()->json([
            'message' => 'Pengajuan sewa berhasil disetujui.',
            'data' => $updatedRequest->load(['user:id,name,email', 'motor']),
        ], 200);
    }

    // Admin menolak pengajuan
    public function reject(RentalRequest $rentalRequest): JsonResponse
    {
        $updatedRequest = DB::transaction(function () use ($rentalRequest) {
            $rentalRequest = RentalRequest::whereKey($rentalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rentalRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan pending yang dapat ditolak.'],
                ]);
            }

            $rentalRequest->update([
                'status' => 'rejected',
            ]);

            return $rentalRequest;
        });

        return response()->json([
            'message' => 'Pengajuan sewa berhasil ditolak.',
            'data' => $updatedRequest->load(['user:id,name,email', 'motor']),
        ], 200);
    }
}
