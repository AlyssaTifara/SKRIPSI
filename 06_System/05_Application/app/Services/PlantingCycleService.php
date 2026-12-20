<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Plot;
use App\Models\PlantingCycle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PlantingCycleService
{
    public function create(array $data): PlantingCycle
    {
        $validated = Validator::make($data, [
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
            'created_by' => ['required', 'integer', 'exists:users,id'],
            'planted_at' => ['required', 'date'],
            'expected_harvest_at' => ['nullable', 'date', 'after_or_equal:planted_at'],
            'cultivation_system' => ['required', 'string', 'max:50'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $plot = Plot::query()
                ->lockForUpdate()
                ->findOrFail($validated['plot_id']);

            $hasOngoingCycle = PlantingCycle::query()
                ->where('plot_id', $plot->id)
                ->where('status', 'ongoing')
                ->exists();

            if ($hasOngoingCycle) {
                throw ValidationException::withMessages([
                    'plot_id' => 'Plot ini masih memiliki siklus tanam yang berstatus ongoing.',
                ]);
            }

            $cycleNumber = ((int) PlantingCycle::query()
                ->where('plot_id', $plot->id)
                ->max('cycle_number')) + 1;

            return PlantingCycle::create([
                'plot_id' => $plot->id,
                'created_by' => $validated['created_by'],
                'cycle_number' => $cycleNumber,
                'planted_at' => $validated['planted_at'],
                'expected_harvest_at' => $validated['expected_harvest_at'] ?? null,
                'cultivation_system' => $validated['cultivation_system'],
                'status' => 'ongoing',
            ]);
        });
    }

    public function complete(
        PlantingCycle $cycle,
        string $harvestedAt
    ): PlantingCycle {
        Validator::make(
            ['harvested_at' => $harvestedAt],
            ['harvested_at' => ['required', 'date']]
        )->validate();

        return DB::transaction(function () use ($cycle, $harvestedAt) {
            Plot::query()
                ->lockForUpdate()
                ->findOrFail($cycle->plot_id);

            $lockedCycle = PlantingCycle::query()
                ->lockForUpdate()
                ->findOrFail($cycle->id);

            if ($lockedCycle->status !== 'ongoing') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya siklus ongoing yang dapat diselesaikan.',
                ]);
            }

            if (Carbon::parse($harvestedAt)->lt($lockedCycle->planted_at)) {
                throw ValidationException::withMessages([
                    'harvested_at' => 'Tanggal panen tidak boleh lebih awal daripada tanggal tanam.',
                ]);
            }

            $lockedCycle->update([
                'harvested_at' => $harvestedAt,
                'status' => 'completed',
            ]);

            return $lockedCycle->refresh();
        });
    }

    public function cancel(PlantingCycle $cycle): PlantingCycle
    {
        return DB::transaction(function () use ($cycle) {
            Plot::query()
                ->lockForUpdate()
                ->findOrFail($cycle->plot_id);

            $lockedCycle = PlantingCycle::query()
                ->lockForUpdate()
                ->findOrFail($cycle->id);

            if ($lockedCycle->status !== 'ongoing') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya siklus ongoing yang dapat dibatalkan.',
                ]);
            }

            $lockedCycle->update([
                'status' => 'cancelled',
            ]);

            return $lockedCycle->refresh();
        });
    }
}