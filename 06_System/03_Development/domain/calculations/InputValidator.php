<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

use DateTimeImmutable;

/**
 * Validator terpusat untuk kontrak tipe data (integer vs float), batas domain,
 * satuan kanonik, toleransi floating-point, dan tanggal panen manual.
 */
final class InputValidator
{
    public const FLOAT_TOLERANCE = 1e-12;

    private function __construct()
    {
    }

    /**
     * Memastikan input berupa angka berhingga bertipe float (menerima int, float, atau string numerik form).
     * Menolak null, bool, array, object, string kosong/non-numerik, NaN, dan Infinity.
     */
    public static function requireFiniteFloat(mixed $value, string $fieldName): float
    {
        if (is_bool($value) || is_array($value) || is_object($value) || $value === null) {
            throw new CalculationException(
                sprintf('Input "%s" harus berupa angka desimal yang valid, diterima tipe %s.', $fieldName, get_debug_type($value))
            );
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || !is_numeric($trimmed)) {
                throw new CalculationException(
                    sprintf('Input "%s" harus berupa angka desimal yang valid, diterima string "%s".', $fieldName, $value)
                );
            }
            $number = (float) $trimmed;
        } elseif (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } else {
            throw new CalculationException(
                sprintf('Input "%s" harus berupa angka yang valid.', $fieldName)
            );
        }

        if (!is_finite($number)) {
            throw new CalculationException(
                sprintf('Input "%s" harus bernilai berhingga (bukan NaN atau Infinity).', $fieldName)
            );
        }

        // Normalkan -0.0 menjadi 0.0 tanpa menyembunyikan angka negatif kecil (mis. -1e-13).
        return $number === 0.0 ? 0.0 : $number;
    }

    /**
     * Alias kompatibel untuk requireFiniteFloat().
     */
    public static function requireFiniteNumber(mixed $value, string $fieldName): float
    {
        return self::requireFiniteFloat($value, $fieldName);
    }

    /**
     * Memastikan nilai float tidak negatif (>= 0.0).
     */
    public static function requireNonNegativeFloat(mixed $value, string $fieldName): float
    {
        $number = self::requireFiniteFloat($value, $fieldName);
        if ($number < 0.0) {
            throw new CalculationException(
                sprintf('Input "%s" tidak boleh bernilai negatif (diterima %s).', $fieldName, self::formatNumber($number))
            );
        }

        return $number;
    }

    /**
     * Memastikan nilai float bernilai positif (> 0.0).
     */
    public static function requirePositiveFloat(mixed $value, string $fieldName): float
    {
        $number = self::requireNonNegativeFloat($value, $fieldName);
        if ($number <= 0.0) {
            throw new CalculationException(
                sprintf('Input "%s" harus lebih besar dari 0 (diterima %s).', $fieldName, self::formatNumber($number))
            );
        }

        return $number;
    }

    /**
     * Alias kompatibel untuk requireNonNegativeFloat().
     */
    public static function requireNonNegativeNumber(mixed $value, string $fieldName): float
    {
        return self::requireNonNegativeFloat($value, $fieldName);
    }

    /**
     * Memastikan input wajib bertipe integer murni (int PHP atau string integer form yang valid).
     * Menolak float (seperti 10.5, 10.0000000000001, 10.0, 9223372036854775808.0),
     * string desimal/notasi ilmiah, bool, null, dan nilai di luar rentang integer PHP.
     */
    public static function requireStrictInteger(mixed $value, string $fieldName): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new CalculationException(
                    sprintf('Input "%s" harus bernilai integer berhingga (bukan NaN atau Infinity).', $fieldName)
                );
            }

            throw new CalculationException(
                sprintf(
                    'Input "%s" wajib bertipe integer (bilangan bulat), bukan float (diterima %s).',
                    $fieldName,
                    self::formatNumber($value)
                )
            );
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || preg_match('/^[+-]?\d+$/', $trimmed) !== 1) {
                throw new CalculationException(
                    sprintf(
                        'Input "%s" wajib berupa bilangan bulat (integer tanpa pecahan desimal), diterima string "%s".',
                        $fieldName,
                        $value
                    )
                );
            }

            $validated = filter_var($trimmed, FILTER_VALIDATE_INT);
            if ($validated === false) {
                throw new CalculationException(
                    sprintf(
                        'Input "%s" tidak valid sebagai integer dalam batas bilangan bulat PHP (diterima "%s").',
                        $fieldName,
                        $value
                    )
                );
            }

            return $validated;
        }

        throw new CalculationException(
            sprintf('Input "%s" wajib bertipe integer, diterima tipe %s.', $fieldName, get_debug_type($value))
        );
    }

    /**
     * Memastikan input berupa integer non-negatif (>= 0).
     */
    public static function requireNonNegativeInteger(mixed $value, string $fieldName): int
    {
        $integer = self::requireStrictInteger($value, $fieldName);
        if ($integer < 0) {
            throw new CalculationException(
                sprintf('Input "%s" tidak boleh bernilai negatif (diterima %d).', $fieldName, $integer)
            );
        }

        return $integer;
    }

    /**
     * Memastikan input berupa integer positif (>= 1).
     */
    public static function requirePositiveInteger(mixed $value, string $fieldName): int
    {
        $integer = self::requireNonNegativeInteger($value, $fieldName);
        if ($integer <= 0) {
            throw new CalculationException(
                sprintf('Input "%s" harus berupa integer positif (>= 1; diterima %d).', $fieldName, $integer)
            );
        }

        return $integer;
    }

    /**
     * Memastikan proporsi jagung berada pada rentang [0.0, 1.0].
     */
    public static function requireProportion(mixed $value, string $fieldName = 'maize_fraction'): float
    {
        $fraction = self::requireFiniteFloat($value, $fieldName);
        if ($fraction < 0.0 || $fraction > 1.0) {
            throw new CalculationException(
                sprintf(
                    'Proporsi "%s" harus berada pada rentang 0 sampai 1 (fraksi desimal, bukan persen bulat; diterima %s).',
                    $fieldName,
                    self::formatNumber($fraction)
                )
            );
        }

        return $fraction;
    }

    /**
     * Memvalidasi kesesuaian satuan input terhadap satuan kanonik yang disyaratkan rumus.
     */
    public static function requireUnit(string $actualUnit, string $expectedUnit, string $fieldName): void
    {
        $normalizedActual = trim($actualUnit);
        if ($normalizedActual === '') {
            throw new CalculationException(
                sprintf('Satuan untuk "%s" tidak boleh kosong; diharapkan "%s".', $fieldName, $expectedUnit)
            );
        }

        if ($normalizedActual !== $expectedUnit) {
            throw new CalculationException(
                sprintf(
                    'Satuan untuk "%s" tidak sesuai: diterima "%s", sedangkan rumus mewajibkan "%s".',
                    $fieldName,
                    $normalizedActual,
                    $expectedUnit
                )
            );
        }
    }

    /**
     * Memvalidasi peta satuan opsional untuk field input yang diizinkan.
     *
     * @param array<string, string> $units
     * @param array<int, string> $allowedFields
     */
    public static function validateUnitsMap(array $units, array $allowedFields): void
    {
        foreach ($units as $field => $actualUnit) {
            if (!in_array($field, $allowedFields, true)) {
                throw new CalculationException(
                    sprintf('Field satuan "%s" tidak dikenal untuk perhitungan ini.', (string) $field)
                );
            }

            if (!is_string($actualUnit)) {
                throw new CalculationException(
                    sprintf('Nilai satuan untuk "%s" harus berupa string.', $field)
                );
            }

            $expectedUnit = UnitSpec::INPUT_UNITS[$field] ?? null;
            if ($expectedUnit === null) {
                throw new CalculationException(
                    sprintf('Satuan kanonik input untuk "%s" belum terdefinisi.', $field)
                );
            }

            self::requireUnit($actualUnit, $expectedUnit, $field);
        }
    }

    /**
     * Memvalidasi tanggal panen yang diinput manual (format wajib YYYY-MM-DD dan tanggal kalender valid).
     */
    public static function requireManualDate(string $date, string $fieldName = 'harvest_date'): string
    {
        $trimmed = trim($date);
        if ($trimmed === '') {
            throw new CalculationException(
                sprintf('Tanggal "%s" wajib diinput manual dalam format YYYY-MM-DD.', $fieldName)
            );
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $matches) !== 1) {
            throw new CalculationException(
                sprintf('Tanggal "%s" tidak valid ("%s"); gunakan tanggal kalender valid berformat YYYY-MM-DD.', $fieldName, $date)
            );
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        if (!checkdate($month, $day, $year)) {
            throw new CalculationException(
                sprintf('Tanggal "%s" tidak valid secara kalender ("%s"); pastikan bulan dan tanggal benar.', $fieldName, $date)
            );
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        $errors = DateTimeImmutable::getLastErrors();
        $hasErrors = is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);

        if ($parsed === false || $hasErrors || $parsed->format('Y-m-d') !== $trimmed) {
            throw new CalculationException(
                sprintf('Tanggal "%s" tidak valid ("%s"); gunakan tanggal kalender valid berformat YYYY-MM-DD.', $fieldName, $date)
            );
        }

        return $trimmed;
    }

    /**
     * Memastikan hasil perhitungan berhingga dan menormalkan noise nol.
     */
    public static function requireFiniteOutput(float $value, string $outputName): float
    {
        if (!is_finite($value)) {
            throw new CalculationException(
                sprintf('Hasil perhitungan "%s" melampaui batas numerik berhingga.', $outputName)
            );
        }

        return self::normalizeZero($value);
    }

    /**
     * Menghitung toleransi pembulatan IEEE-754 yang proporsional terhadap skala nilai
     * (tanpa batas bawah 1.0 agar aman untuk nilai stok sangat kecil maupun sangat besar).
     */
    public static function scaleFloatTolerance(float ...$values): float
    {
        $maxMagnitude = 0.0;
        foreach ($values as $value) {
            if (!is_finite($value)) {
                continue;
            }
            $abs = abs($value);
            if ($abs > $maxMagnitude) {
                $maxMagnitude = $abs;
            }
        }

        if ($maxMagnitude === 0.0) {
            return 0.0;
        }

        return 4.0 * PHP_FLOAT_EPSILON * $maxMagnitude;
    }

    /**
     * Menormalkan -0.0 menjadi 0.0 tanpa menghapus nilai positif/negatif sah yang sangat kecil.
     */
    public static function normalizeZero(float $value): float
    {
        return $value === 0.0 ? 0.0 : $value;
    }

    public static function formatNumber(float $value): string
    {
        return rtrim(rtrim(sprintf('%.12F', $value), '0'), '.') ?: '0';
    }
}
