<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

use InvalidArgumentException;

/**
 * Exception domain untuk kesalahan validasi input, satuan, stok, dan pembagian nol
 * pada calculation engine inti ASA Smart Farming.
 */
final class CalculationException extends InvalidArgumentException
{
}
