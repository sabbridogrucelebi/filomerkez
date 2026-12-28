<?php

namespace App\Http\Controllers;

use App\Models\Fleet\Driver;
use App\Models\Leave;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Personel izin kayıtları (personel kartındaki İzinler sekmesi; aynı uçlar mobil için /api/v1/leaves altındadır). */
class LeaveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('drivers.view'), 403);
        $driver = $this->driver($request);

        return response()->json(Leave::where('driver_id', $driver->id)->orderByDesc('start_date')->get()->map(fn (Leave $l) => [
            'id' => $l->id,
            'start_date' => $l->start_date->toDateString(),
            'end_date' => $l->end_date->toDateString(),
            'leave_type' => $l->leave_type,
            'status' => $l->status,
            'notes' => $l->notes,
        ]));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeWrite($request);
        $driver = $this->driver($request);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'leave_type' => ['required', 'in:paid,unpaid,sick'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['end_date.after_or_equal' => 'Bitiş tarihi başlangıçtan önce olamaz.']);

        $overlaps = Leave::where('driver_id', $driver->id)
            ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->exists();
        if ($overlaps) {
            return response()->json(['message' => 'Bu tarihlerde personelin zaten bir izin kaydı var.'], 422);
        }

        $leave = Leave::create($data + ['company_id' => $driver->company_id, 'driver_id' => $driver->id, 'status' => 'approved']);

        return response()->json(['id' => $leave->id], 201);
    }

    public function destroy(Request $request, int $leave): JsonResponse
    {
        $this->authorizeWrite($request);
        Leave::where('company_id', $request->user()->company_id)->findOrFail($leave)->delete();

        return response()->json(['success' => true]);
    }

    private function driver(Request $request): Driver
    {
        return Driver::where('company_id', $request->user()->company_id)->findOrFail((int) $request->input('driver_id'));
    }

    private function authorizeWrite(Request $request): void
    {
        abort_unless($request->user()->hasPermission('drivers.edit') && !$request->user()->isViewer(), 403, 'Bu işlem için yetkiniz yok.');
    }
}
