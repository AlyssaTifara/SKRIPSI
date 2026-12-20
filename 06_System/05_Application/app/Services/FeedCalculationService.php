<?php

namespace App\Services;

use App\Models\FeedCalculation;
use App\Models\PopulationUpdate;
use AsaSmartFarming\Domain\Calculations\CalculationException;
use AsaSmartFarming\Domain\Calculations\FeedAndCapacityCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FeedCalculationService
{
    public function __construct(
        private readonly FeedAndCapacityCalculator $calculator
    ) {}

    public function calculate(array $data): FeedCalculation
    {
        $data = array_merge([
            'feed_per_bird_g' => 200,
        ], $data);

        $validated = Validator::make($data, [
            'population_update_id' => ['required', 'integer', 'exists:population_updates,id'],
            'created_by' => ['required', 'integer', 'exists:users,id'],
            'feed_per_bird_g' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'maize_percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'period_days' => ['required', 'integer', 'min:1', 'max:36500'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $populationUpdate = PopulationUpdate::query()
                ->lockForUpdate()
                ->findOrFail($validated['population_update_id']);

            $population = (int) $populationUpdate->population;
            $feedPerBird = (float) $validated['feed_per_bird_g'];
            $maizePercentage = (float) $validated['maize_percentage'];
            $maizeFraction = $maizePercentage / 100;
            $days = (int) $validated['period_days'];

            try {
                $maizeRequirement = $this->calculator->calculateFeedRequirementKg(
                    $population,
                    $feedPerBird,
                    $maizeFraction,
                    $days
                );
            } catch (CalculationException $exception) {
                throw ValidationException::withMessages([
                    'calculation' => $exception->getMessage(),
                ]);
            }

            $totalFeed = (
                $population * $feedPerBird * $days
            ) / 1000;

            if (!is_finite($totalFeed)) {
                throw ValidationException::withMessages([
                    'calculation' => 'Hasil kebutuhan pakan melampaui batas numerik.',
                ]);
            }

            return FeedCalculation::create([
                'population_update_id' => $populationUpdate->id,
                'created_by' => $validated['created_by'],
                'population_snapshot' => $population,
                'feed_per_bird_g' => $feedPerBird,
                'maize_percentage' => $maizePercentage,
                'period_days' => $days,
                'total_feed_kg' => round($totalFeed, 3),
                'maize_requirement_kg' => round($maizeRequirement, 3),
                'calculated_at' => now(),
            ]);
        });
    }
}
