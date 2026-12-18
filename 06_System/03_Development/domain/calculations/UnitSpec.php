<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Spesifikasi satuan kanonik dan parameter kerja untuk calculation engine ASA.
 *
 * Catatan metodologis:
 * - WORKING_FEED_G_PER_DAY (200.0 g/ekor/hari) adalah parameter kerja awal,
 *   bukan fakta empiris aktual mitra ASA maupun standar nutrisi final.
 * - Tidak ada nilai susut pascapanen default yang ditetapkan di sini.
 */
final class UnitSpec
{
    public const YIELD_MG_HA = 'Mg/ha';
    public const AREA_M2 = 'm2';
    public const MASS_KG = 'kg';
    public const FEED_G_PER_DAY = 'g/ekor/hari';
    public const FRACTION = 'fraction';
    public const DAYS = 'hari';
    public const CHICKEN_COUNT = 'ekor';

    /**
     * Konsumsi pakan kerja yang dapat digunakan sebagai referensi awal (200 g/ekor/hari).
     */
    public const WORKING_FEED_G_PER_DAY = 200.0;

    /**
     * Pemetaan field input ke satuan kanonik yang diwajibkan.
     *
     * @var array<string, string>
     */
    public const INPUT_UNITS = [
        'yield_mg_ha' => self::YIELD_MG_HA,
        'area_m2' => self::AREA_M2,
        'available_maize_kg' => self::MASS_KG,
        'total_harvest_kg' => self::MASS_KG,
        'allocated_for_feed_kg' => self::MASS_KG,
        'allocated_for_other_kg' => self::MASS_KG,
        'beginning_stock' => self::MASS_KG,
        'stock_in' => self::MASS_KG,
        'stock_out' => self::MASS_KG,
        'feed_g_per_day' => self::FEED_G_PER_DAY,
        'maize_fraction' => self::FRACTION,
        'planning_days' => self::DAYS,
        'chicken_count' => self::CHICKEN_COUNT,
    ];

    /**
     * Pemetaan field output ke satuan kanonik yang dihasilkan.
     *
     * @var array<string, string>
     */
    public const OUTPUT_UNITS = [
        'production_kg' => self::MASS_KG,
        'ending_stock' => self::MASS_KG,
        'unallocated_kg' => self::MASS_KG,
        'feed_requirement_kg' => self::MASS_KG,
        'maize_requirement_per_chicken_kg' => self::MASS_KG,
        'capacity' => self::CHICKEN_COUNT,
    ];

    /**
     * Gabungan satuan input + output untuk referensi cepat.
     *
     * @var array<string, string>
     */
    public const EXPECTED_UNITS = self::INPUT_UNITS + self::OUTPUT_UNITS;

    private function __construct()
    {
    }
}
