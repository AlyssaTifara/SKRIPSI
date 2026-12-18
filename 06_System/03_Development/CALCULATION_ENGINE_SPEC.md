# Spesifikasi Teknis Calculation Engine — ASA Smart Farming

Dokumen ini disusun berdasarkan pembacaan langsung **seluruh source code aktual** pada [domain/calculations/](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations) dan test suite pada [CalculationEngineTest.php](file:///C:/SKRIPSI/06_System/04_Testing/CalculationEngineTest.php).

- **Namespace:** `AsaSmartFarming\Domain\Calculations`
- **Strict typing:** Seluruh file mendeklarasikan `declare(strict_types=1);`
- **Ketergantungan eksternal:** Tidak ada (pure PHP native; diuji pada PHP 8.3.30 CLI)

---

## 1. Tanggung Jawab Setiap File

| File | Jenis | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| [autoload.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/autoload.php) | Bootstrap loader | Memuat seluruh 10 file kelas calculation engine secara berurutan menggunakan `require_once`. |
| [CalculationException.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/CalculationException.php) | Domain Exception | Kelas `final class CalculationException extends InvalidArgumentException` untuk seluruh pelanggaran validasi input, satuan, tanggal, stok, invariant Value Object, pembagian nol, dan batas numerik. |
| [UnitSpec.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/UnitSpec.php) | Spesifikasi Kanonik | Mendefinisikan konstanta satuan kanonik, parameter kerja awal `WORKING_FEED_G_PER_DAY` (`200.0`), serta peta `INPUT_UNITS`, `OUTPUT_UNITS`, dan `EXPECTED_UNITS`. |
| [InputValidator.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/InputValidator.php) | Validator Terpusat | Memvalidasi tipe (`float` vs `int` ketat), batas nilai (non-negatif, positif, proporsi `[0, 1]`), satuan kanonik, peta satuan opsional, tanggal kalender `YYYY-MM-DD`, output berhingga, toleransi IEEE-754 dinamis, normalisasi `-0.0`, dan pemformatan pesan angka. |
| [ProductionEstimate.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/ProductionEstimate.php) | Value Object | Merepresentasikan **estimasi** produksi jagung (`kg`) berbasis `yield_mg_ha` dan `area_m2` dengan invariant matematis dan flag penanda bahwa nilai ini bukan panen aktual dan bukan stok aktual. |
| [ActualHarvestRecord.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/ActualHarvestRecord.php) | Value Object | Merepresentasikan catatan total panen aktual (`kg`) pada tanggal panen manual (`YYYY-MM-DD`) **sebelum** dialokasikan untuk pakan atau kebutuhan lain. |
| [HarvestAllocation.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/HarvestAllocation.php) | Value Object | Merepresentasikan hasil alokasi eksplisit dari `ActualHarvestRecord` menjadi `allocatedForFeedKg`, `allocatedForOtherKg`, dan `unallocatedKg`. Berstatus stok aktual (`isActualStock = true`) hanya jika `allocatedForFeedKg > 0.0`. |
| [ActualFeedStock.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/ActualFeedStock.php) | Value Object | Merepresentasikan saldo stok pakan jagung aktual (`endingStockKg`, `beginningStockKg`, `stockInKg`, `stockOutKg`) dengan invariant keseimbangan stok dan flag `isActualStock = true`. |
| [ProductionEstimator.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/ProductionEstimator.php) | Service / Kalkulator | Menghitung estimasi produksi jagung (`kg`) dan menghasilkan skalar, `ProductionEstimate`, atau array terstruktur. |
| [ActualStockCalculator.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/ActualStockCalculator.php) | Service / Kalkulator | Mengelola alur panen aktual, alokasi eksplisit pakan, pencatatan stok awal opname, mutasi stok pakan, ekstraksi ketat stok tersedia, serta perhitungan stok akhir matematis murni. |
| [FeedAndCapacityCalculator.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/FeedAndCapacityCalculator.php) | Service / Kalkulator | Menghitung kebutuhan jagung pakan (`kg`) dan kapasitas teoritis jumlah ayam (`ekor`, integer `floor`), baik lewat pure mathematical methods maupun operational methods berbasis Value Object. |
| [CalculationEngineTest.php](file:///C:/SKRIPSI/06_System/04_Testing/CalculationEngineTest.php) | Test Suite (CLI) | Runner pengujian PHP native (`CalculationTestRunner`) dengan 18 skenario pengujian yang memverifikasi rumus, validasi, kontrak tipe, regresi floating-point/overflow, invariant VO, dan integrasi alur panen hingga kapasitas. |

---

## 2. Spesifikasi Satuan & Parameter Kerja (`UnitSpec`)

`UnitSpec` adalah kelas `final` dengan private constructor (tidak dapat diinstansiasi).

### 2.1 Konstanta Satuan & Parameter Kerja

| Konstanta | Nilai | Keterangan |
| :--- | :--- | :--- |
| `YIELD_MG_HA` | `'Mg/ha'` | Produktivitas lahan (Megagram/ton per hektar). |
| `AREA_M2` | `'m2'` | Luas lahan dalam meter persegi. |
| `MASS_KG` | `'kg'` | Massa jagung (produksi, panen, alokasi, stok, kebutuhan). |
| `FEED_G_PER_DAY` | `'g/ekor/hari'` | Konsumsi total pakan per ekor ayam per hari. |
| `FRACTION` | `'fraction'` | Proporsi jagung dalam ransum pakan (desimal `0.0`–`1.0`). |
| `DAYS` | `'hari'` | Durasi perencanaan pakan dalam hari. |
| `CHICKEN_COUNT` | `'ekor'` | Jumlah / kapasitas ayam. |
| `WORKING_FEED_G_PER_DAY` | `200.0` | Parameter kerja awal konsumsi pakan (`200 g/ekor/hari`), **bukan** fakta empiris final maupun nilai default otomatis pada parameter metode. |

### 2.2 Peta Satuan Wajib (`INPUT_UNITS`, `OUTPUT_UNITS`, `EXPECTED_UNITS`)

- **`INPUT_UNITS` (13 field):**
  - `'yield_mg_ha' => 'Mg/ha'`
  - `'area_m2' => 'm2'`
  - `'available_maize_kg' => 'kg'`
  - `'total_harvest_kg' => 'kg'`
  - `'allocated_for_feed_kg' => 'kg'`
  - `'allocated_for_other_kg' => 'kg'`
  - `'beginning_stock' => 'kg'`
  - `'stock_in' => 'kg'`
  - `'stock_out' => 'kg'`
  - `'feed_g_per_day' => 'g/ekor/hari'`
  - `'maize_fraction' => 'fraction'`
  - `'planning_days' => 'hari'`
  - `'chicken_count' => 'ekor'`
- **`OUTPUT_UNITS` (6 field):**
  - `'production_kg' => 'kg'`
  - `'ending_stock' => 'kg'`
  - `'unallocated_kg' => 'kg'`
  - `'feed_requirement_kg' => 'kg'`
  - `'maize_requirement_per_chicken_kg' => 'kg'`
  - `'capacity' => 'ekor'`
- **`EXPECTED_UNITS`:** Gabungan `self::INPUT_UNITS + self::OUTPUT_UNITS` (19 field).

---

## 3. Validator Terpusat (`InputValidator`)

`InputValidator` adalah kelas `final` non-instantiable (`private function __construct()`) dengan konstanta `FLOAT_TOLERANCE = 1e-12`.

| Metode | Signature | Kontrak & Aturan Validasi |
| :--- | :--- | :--- |
| `requireFiniteFloat` | `(mixed $value, string $fieldName): float` | Menerima `int`, `float`, atau `string` numerik (`trim($value)` tidak kosong dan `is_numeric($trimmed)`). Menolak `bool`, `array`, `object`, `null`, string kosong/non-numerik (termasuk `'3,5'`), `NaN`, dan `INF`. Menormalkan `-0.0` menjadi `0.0` tanpa menghapus nilai negatif kecil (mis. `-1e-13`). |
| `requireFiniteNumber` | `(mixed $value, string $fieldName): float` | Alias langsung untuk `requireFiniteFloat()`. |
| `requireNonNegativeFloat` | `(mixed $value, string $fieldName): float` | Memanggil `requireFiniteFloat()`, lalu melempar `CalculationException` jika `$number < 0.0`. |
| `requirePositiveFloat` | `(mixed $value, string $fieldName): float` | Memanggil `requireNonNegativeFloat()`, lalu melempar `CalculationException` jika `$number <= 0.0`. |
| `requireNonNegativeNumber` | `(mixed $value, string $fieldName): float` | Alias langsung untuk `requireNonNegativeFloat()`. |
| `requireStrictInteger` | `(mixed $value, string $fieldName): int` | Hanya menerima `int` PHP atau `string` berpola `/^[+-]?\d+$/` yang lolos `filter_var($trimmed, FILTER_VALIDATE_INT)` (sehingga string leading-zero seperti `'010'` dan nilai overflow seperti `'9223372036854775808'` ditolak). Menolak **semua** `float` (termasuk `10.0`, `10.5`, `(float) PHP_INT_MAX`, `NAN`, `INF`), `bool`, `null`, notasi ilmiah `'1e2'`, dan string desimal `'10.0'`. |
| `requireNonNegativeInteger` | `(mixed $value, string $fieldName): int` | Memanggil `requireStrictInteger()`, menolak jika `< 0`. |
| `requirePositiveInteger` | `(mixed $value, string $fieldName): int` | Memanggil `requireNonNegativeInteger()`, menolak jika `<= 0` (wajib `>= 1`). |
| `requireProportion` | `(mixed $value, string $fieldName = 'maize_fraction'): float` | Memanggil `requireFiniteFloat()`, menolak jika `< 0.0` atau `> 1.0`. |
| `requireUnit` | `(string $actualUnit, string $expectedUnit, string $fieldName): void` | Melakukan `trim($actualUnit)`. Menolak jika kosong atau tidak sama persis (`!==`) dengan `$expectedUnit`. Tidak melakukan konversi satuan. |
| `validateUnitsMap` | `(array $units, array $allowedFields): void` | Memvalidasi peta opsional `field => unit`. Menolak jika key tidak ada di `$allowedFields`, nilai satuan bukan `string`, satuan kanonik field tidak terdefinisi di `UnitSpec::INPUT_UNITS`, atau gagal `requireUnit()`. |
| `requireManualDate` | `(string $date, string $fieldName = 'harvest_date'): string` | Mewajibkan string tanggal berformat tepat `YYYY-MM-DD` (`/^\d{4}-\d{2}-\d{2}$/`), valid menurut `checkdate($month, $day, $year)` (menolak `'0000-01-01'`, `'2026-02-29'`, `'2026-04-31'`), dan ter-parse bersih oleh `DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed)` tanpa error/warning. |
| `requireFiniteOutput` | `(float $value, string $outputName): float` | Menolak `NaN`/`INF` pada hasil kalkulasi dan memanggil `normalizeZero($value)`. |
| `scaleFloatTolerance` | `(float ...$values): float` | Menghitung toleransi pembulatan IEEE-754 proporsional skala: `4.0 * PHP_FLOAT_EPSILON * max(|v|)` dari argumen berhingga (`0.0` jika semua `0.0`). Tidak memakai batas bawah tetap `1.0` agar stok mikro (`1e-12`) maupun makro (`1e12`) akurat. |
| `normalizeZero` | `(float $value): float` | Mengembalikan `0.0` jika `$value === 0.0` (menghapus `-0.0`), selain itu mempertahankan `$value`. |
| `formatNumber` | `(float $value): string` | Memformat float dengan `sprintf('%.12F', $value)` lalu memangkas nol/titik desimal berlebih untuk pesan error. |

---

## 4. Hubungan dan Invariant Seluruh Value Object

Keempat Value Object bersifat **immutable** (seluruh properti `public readonly`) dan menegakkan invariant-nya langsung di dalam `__construct()` sehingga instansiasi langsung (`new ...`) yang melanggar kontrak akan langsung melempar `CalculationException`.

```mermaid
flowchart LR
    subgraph JalurA["Jalur A: Estimasi Produksi (Terisolasi)"]
        PE["ProductionEstimate\n(isEstimate=true, isActualStock=false)"]
    end

    subgraph JalurB["Jalur B: Operasional Panen & Stok Pakan Aktual"]
        AHR["ActualHarvestRecord\n(isActualHarvest=true, isActualStock=false,\nallocatedAsFeed=false)"]
        HA["HarvestAllocation\n(isActualStock = allocatedForFeedKg > 0)"]
        AFS["ActualFeedStock\n(isActualStock=true, isEstimate=false)"]
        CAP["Kapasitas Ayam Operasional\n(int ekor)"]

        AHR -->|"allocateHarvest()\n(alokasi eksplisit)"| HA
        HA -->|"allocatedForFeedKg > 0\ncreateFeedStockFromAllocation()\natau applyFeedStockMovement()"| AFS
        AFS -->|"applyFeedStockMovement()"| AFS
        HA -->|"allocatedForFeedKg > 0\ncalculateOperationalCapacity()"| CAP
        AFS -->|"calculateOperationalCapacity()"| CAP
    end

    PE -. "DITOLAK (TypeError / CalculationException)\nuntuk masuk ke stok atau kapasitas" .-> AFS
    PE -. "DITOLAK" .-> CAP
    AHR -. "DITOLAK sebelum alokasi eksplisit" .-> AFS
    AHR -. "DITOLAK sebelum alokasi eksplisit" .-> CAP
```

### 4.1 `ProductionEstimate`

- **Konstruktor:**
  ```php
  public function __construct(
      float $productionKg,
      float $yieldMgHa,
      float $areaM2,
      public readonly bool $activePlot,
      public readonly array $notices = [],
  )
  ```
- **Properti Readonly & Nilai Tetap:**
  - `float $productionKg`, `float $yieldMgHa`, `float $areaM2`, `bool $activePlot`, `array $notices`
  - `string $unit = 'kg'` (`UnitSpec::MASS_KG`)
  - `bool $isEstimate = true`
  - `bool $isActualStock = false`
  - `bool $postHarvestLossDefaultApplied = false`
- **Invariant Konstruktor:**
  1. `yield_mg_ha` harus non-negatif berhingga (`>= 0.0`).
  2. `area_m2` harus positif (`> 0.0`) jika `$activePlot === true`, atau non-negatif (`>= 0.0`) jika `$activePlot === false`.
  3. `production_kg` harus non-negatif berhingga (`>= 0.0`).
  4. Konsistensi rumus: `abs($validProduction - (($validYield * $validArea) / 10.0)) <= scaleFloatTolerance($validProduction, $expectedProduction)`. Jika menyimpang, melempar `CalculationException`.
- **`toArray()` keys:** `production_kg`, `yield_mg_ha`, `area_m2`, `active_plot`, `unit`, `is_estimate` (`true`), `is_actual_stock` (`false`), `post_harvest_loss_default_applied` (`false`), `notices`.

### 4.2 `ActualHarvestRecord`

- **Konstruktor:**
  ```php
  public function __construct(
      float $totalHarvestKg,
      string $harvestDate,
      public readonly array $notices = [],
  )
  ```
- **Properti Readonly & Nilai Tetap:**
  - `float $totalHarvestKg`, `string $harvestDate`, `array $notices`
  - `string $unit = 'kg'` (`UnitSpec::MASS_KG`)
  - `bool $isEstimate = false`
  - `bool $isActualHarvest = true`
  - `bool $isActualStock = false`
  - `bool $allocatedAsFeed = false`
  - `bool $postHarvestLossDefaultApplied = false`
- **Invariant Konstruktor:**
  1. `total_harvest_kg` harus non-negatif berhingga (`>= 0.0`).
  2. `harvest_date` harus tanggal kalender valid berformat `YYYY-MM-DD`.
- **`toArray()` keys:** `total_harvest_kg`, `harvest_date`, `unit`, `is_estimate` (`false`), `is_actual_harvest` (`true`), `is_actual_stock` (`false`), `allocated_as_feed` (`false`), `post_harvest_loss_default_applied` (`false`), `notices`.

### 4.3 `HarvestAllocation`

- **Konstruktor:**
  ```php
  public function __construct(
      public readonly ActualHarvestRecord $harvest,
      float $allocatedForFeedKg,
      float $allocatedForOtherKg,
      float $unallocatedKg,
  )
  ```
- **Properti Readonly & Turunan:**
  - `ActualHarvestRecord $harvest`
  - `float $allocatedForFeedKg`, `float $allocatedForOtherKg`, `float $unallocatedKg`
  - `string $harvestDate` (disalin dari `$harvest->harvestDate`)
  - `string $unit = 'kg'` (`UnitSpec::MASS_KG`)
  - `bool $isEstimate = false`
  - `bool $allocatedAsFeed = ($validFeed > 0.0)`
  - `bool $isActualStock = $this->allocatedAsFeed` (hanya `true` bila bagian pakan `> 0.0`)
  - `bool $postHarvestLossDefaultApplied = false`
- **Invariant Konstruktor:**
  1. `allocated_for_feed_kg`, `allocated_for_other_kg`, dan `unallocated_kg` masing-masing harus non-negatif berhingga (`>= 0.0`).
  2. `sumAllocated = validFeed + validOther` dan `sumAll = sumAllocated + validUnallocated` harus berhingga.
  3. Dengan `tolerance = scaleFloatTolerance($harvest->totalHarvestKg, $sumAll, $sumAllocated)`:
     - `sumAllocated <= $harvest->totalHarvestKg + $tolerance` (total alokasi tidak boleh melebihi panen aktual).
     - `abs($sumAll - $harvest->totalHarvestKg) <= $tolerance` (konservasi massa: `pakan + lain + belum_dialokasikan == total_panen`).
- **`toArray()` keys:** `total_harvest_kg`, `available_for_feed_kg` (bernilai sama dengan `allocatedForFeedKg`), `allocated_for_feed_kg`, `allocated_for_other_kg`, `unallocated_kg`, `harvest_date`, `unit`, `is_estimate` (`false`), `is_actual_stock` (`bool`), `allocated_as_feed` (`bool`), `post_harvest_loss_default_applied` (`false`).

### 4.4 `ActualFeedStock`

- **Konstruktor:**
  ```php
  public function __construct(
      float $endingStockKg,
      float $beginningStockKg,
      float $stockInKg,
      float $stockOutKg,
  )
  ```
- **Properti Readonly & Nilai Tetap:**
  - `float $endingStockKg`, `float $beginningStockKg`, `float $stockInKg`, `float $stockOutKg`
  - `string $unit = 'kg'` (`UnitSpec::MASS_KG`)
  - `bool $isEstimate = false`
  - `bool $isActualStock = true`
- **Invariant Konstruktor:**
  1. Keempat komponen (`beginning_stock`, `stock_in`, `stock_out`, `ending_stock`) harus non-negatif berhingga (`>= 0.0`).
  2. `available = validBeginning + validIn` harus berhingga.
  3. Dengan `tolerance = scaleFloatTolerance($available, $validOut, $validEnding)`:
     - `validOut <= $available + $tolerance` (pengeluaran tidak boleh melebihi stok tersedia).
     - `abs($validEnding - max(0.0, $available - $validOut)) <= $tolerance` (konsistensi saldo akhir).
- **`toArray()` keys:** `ending_stock_kg`, `beginning_stock_kg`, `stock_in_kg`, `stock_out_kg`, `unit`, `is_estimate` (`false`), `is_actual_stock` (`true`).

---

## 5. Pemisahan Pure Mathematical Methods vs Operational Methods

Calculation engine memisahkan metode **matematis murni** (menerima skalar numerik tervalidasi) dari metode **operasional/bisnis** (menerima dan mengembalikan Value Object domain yang terverifikasi asal-usulnya):

| Kategori | Kelas & Metode | Perilaku Penegakan Domain |
| :--- | :--- | :--- |
| **Estimasi Produksi** | `ProductionEstimator::estimateProductionKg()`<br>`ProductionEstimator::estimateObject()`<br>`ProductionEstimator::estimate()` | Selalu menandai hasil sebagai estimasi (`is_estimate = true`, `is_actual_stock = false`). |
| **Pure Mathematical Methods** | `ActualStockCalculator::calculateEndingStockKg()`<br>`FeedAndCapacityCalculator::calculateFeedRequirementKg()`<br>`FeedAndCapacityCalculator::calculateCapacity()`<br>`FeedAndCapacityCalculator::calculateCapacityDetails()` | Menerima angka skalar (`int\|float\|string`) untuk perhitungan rumus langsung. Khusus `calculateEndingStockKg`, `calculateCapacity`, dan `calculateCapacityDetails`, input stok (`beginningStockKg`, `stockInKg`, `availableMaizeKg`) tetap melewati `ActualStockCalculator::rejectNonFeedDomainInputsAndRequireFloat()` sehingga **`ProductionEstimate`**, **`ActualHarvestRecord`**, array `is_estimate === true`, dan array `is_actual_harvest === true` dengan `allocated_as_feed !== true` tetap ditolak dengan `CalculationException`. |
| **Operational / Business Methods (Strict Domain Types)** | `ActualStockCalculator::recordActualHarvest()`<br>`ActualStockCalculator::allocateHarvest()`<br>`ActualStockCalculator::createActualHarvestStockEntry()`<br>`ActualStockCalculator::recordVerifiedOpeningStock()`<br>`ActualStockCalculator::createFeedStockFromAllocation()`<br>`ActualStockCalculator::applyFeedStockMovement()`<br>`ActualStockCalculator::calculateEndingStock()`<br>`FeedAndCapacityCalculator::calculateOperationalCapacity()`<br>`FeedAndCapacityCalculator::calculateOperationalCapacityDetails()` | Mewajibkan tipe parameter Value Object PHP (`ActualHarvestRecord`, `HarvestAllocation`, `ActualFeedStock`). Jika dipanggil dengan `ProductionEstimate`, `ActualHarvestRecord` (pada slot stok/kapasitas), atau angka skalar mentah (`float`/`int`), PHP langsung melempar `\TypeError`. Jika menerima `HarvestAllocation` dengan `allocatedForFeedKg == 0.0`, `extractActualAvailableMaizeKg()` melempar `CalculationException`. |
| **Domain Guard & Extractor Helpers** | `ActualStockCalculator::extractActualAvailableMaizeKg()`<br>`ActualStockCalculator::rejectNonFeedDomainInputsAndRequireFloat()`<br>`ActualStockCalculator::resolveOperationalFeedStockQuantity()` | Menjembatani ekstraksi stok dari `HarvestAllocation`, `ActualFeedStock`, atau array kontrak alokasi panen dengan penolakan ketat terhadap estimasi dan panen non-pakan. |

---

## 6. Kontrak Metode Lengkap per Kalkulator

### 6.1 `ProductionEstimator`

1. **`estimateObject(mixed $yieldMgHa, mixed $areaM2, string $yieldUnit = 'Mg/ha', string $areaUnit = 'm2', bool $activePlot = true): ProductionEstimate`**
   - Validasi satuan `$yieldUnit === 'Mg/ha'` dan `$areaUnit === 'm2'`.
   - `$yieldMgHa`: `requireNonNegativeFloat` (`>= 0.0`, menerima `int|float|string` numerik). Jika `0.0`, menambahkan notice gagal panen/hasil nol.
   - `$areaM2`: jika `$activePlot === true`, wajib `requirePositiveFloat` (`> 0.0`); jika `$activePlot === false`, `requireNonNegativeFloat` (`>= 0.0`). Jika `0.0` pada petak non-aktif, menambahkan notice kedua.
   - Menghitung `($yield * $area) / 10.0` melalui `requireFiniteOutput()`, mengembalikan `ProductionEstimate`.
2. **`estimateProductionKg(mixed $yieldMgHa, mixed $areaM2, string $yieldUnit = 'Mg/ha', string $areaUnit = 'm2', bool $activePlot = true): float`**
   - Mengembalikan `$this->estimateObject(...)->productionKg`.
3. **`estimate(mixed $yieldMgHa, mixed $areaM2, string $yieldUnit = 'Mg/ha', string $areaUnit = 'm2', bool $activePlot = true): array`**
   - Mengembalikan `$this->estimateObject(...)->toArray()`.

### 6.2 `ActualStockCalculator`

1. **`recordActualHarvest(mixed $totalHarvestKg, string $manualHarvestDate, string $massUnit = 'kg'): ActualHarvestRecord`**
   - Validasi `$massUnit === 'kg'`, `$totalHarvestKg >= 0.0` (`requireNonNegativeFloat`), `$manualHarvestDate` valid `YYYY-MM-DD` (`requireManualDate`).
   - Jika panen `0.0`, menambahkan notice ke `ActualHarvestRecord::$notices`.
2. **`allocateHarvest(ActualHarvestRecord $harvest, mixed $allocatedForFeedKg, mixed $allocatedForOtherKg, string $feedUnit = 'kg', string $otherUnit = 'kg'): HarvestAllocation`**
   - Validasi `$feedUnit === 'kg'` dan `$otherUnit === 'kg'`.
   - Kedua nilai alokasi harus `>= 0.0` (`requireNonNegativeFloat`).
   - `totalAllocated = feedKg + otherKg` harus berhingga dan `<= $harvest->totalHarvestKg + $tolerance` (dengan `scaleFloatTolerance`), jika tidak melempar `CalculationException`.
   - `unallocatedKg` dihitung dari `$harvest->totalHarvestKg - $totalAllocated` dan dinormalkan menjadi `0.0` jika `<= 0.0` atau `<= $tolerance`.
3. **`createActualHarvestStockEntry(mixed $actualFeedMaizeKg, string $manualHarvestDate, bool $allocatedAsFeed, string $massUnit = 'kg'): array`**
   - Menolak (`CalculationException`) jika `$allocatedAsFeed === false`.
   - Mencatat panen via `recordActualHarvest()`, mewajibkan `totalHarvestKg > 0.0` (`requirePositiveFloat`), lalu mengalokasikan seluruhnya sebagai pakan (`allocatedForOtherKg = 0.0`) dan mengembalikan `HarvestAllocation::toArray()`.
4. **`recordVerifiedOpeningStock(mixed $verifiedFeedKg, string $stocktakeDate, string $massUnit = 'kg'): ActualFeedStock`**
   - Validasi `$massUnit === 'kg'`, `$verifiedFeedKg >= 0.0`, `$stocktakeDate` valid `YYYY-MM-DD`.
   - Mengembalikan `ActualFeedStock` dengan `endingStockKg = beginningStockKg = $beginningKg`, `stockInKg = 0.0`, `stockOutKg = 0.0`. *(Catatan: `$stocktakeDate` divalidasi tetapi tidak disimpan pada objek `ActualFeedStock`)*.
5. **`createFeedStockFromAllocation(HarvestAllocation $allocation): ActualFeedStock`**
   - Mengekstrak stok pakan via `extractActualAvailableMaizeKg($allocation)` (wajib `allocatedAsFeed === true`, `isActualStock === true`, `available_for_feed_kg > 0`).
   - Mengembalikan `ActualFeedStock(endingStockKg: $feedInKg, beginningStockKg: 0.0, stockInKg: $feedInKg, stockOutKg: 0.0)`.
6. **`applyFeedStockMovement(ActualFeedStock $beginningStock, ?HarvestAllocation $feedAllocationIn, mixed $stockOutKg, array $units = []): ActualFeedStock`**
   - Validasi opsional `$units` dengan field yang diizinkan `['beginning_stock', 'stock_in', 'stock_out']`.
   - Mengambil `$beginning = $beginningStock->endingStockKg`, `$in = $feedAllocationIn !== null ? extractActualAvailableMaizeKg($feedAllocationIn) : 0.0`, dan `$out = requireNonNegativeFloat($stockOutKg, 'stock_out')`.
   - Memanggil `buildValidatedStock($beginning, $in, $out)` untuk mengembalikan `ActualFeedStock` baru.
7. **`calculateEndingStock(ActualFeedStock $beginningStock, ?HarvestAllocation $feedAllocationIn, mixed $stockOutKg, array $units = []): ActualFeedStock`**
   - Alias operasional untuk `applyFeedStockMovement()`.
8. **`calculateEndingStockKg(mixed $beginningStockKg, mixed $stockInKg, mixed $stockOutKg, array $units = []): float`** *(Pure mathematical method)*
   - Validasi opsional `$units` (`['beginning_stock', 'stock_in', 'stock_out']`).
   - `$beginningStockKg` dan `$stockInKg` divalidasi melalui `rejectNonFeedDomainInputsAndRequireFloat()`.
   - `$stockOutKg` divalidasi melalui `requireNonNegativeFloat()`.
   - Memanggil `buildValidatedStock($beginning, $in, $out)->endingStockKg`.
9. **`extractActualAvailableMaizeKg(mixed $record): float`**
   - Menolak `ProductionEstimate` dan `ActualHarvestRecord`.
   - Hanya menerima `HarvestAllocation` (dikonversi lewat `toArray()`) atau `array` terstruktur. Tipe lain melempar `CalculationException`.
   - Syarat wajib pada array `$data`:
     - `($data['is_estimate'] ?? false) !== true`
     - `($data['is_actual_stock'] ?? false) === true`
     - `($data['allocated_as_feed'] ?? false) === true`
     - `$data['unit']` bertipe `string` dan `=== 'kg'`
     - `$data['harvest_date']` bertipe `string` dan lolos `requireManualDate()` (`YYYY-MM-DD`)
     - `array_key_exists('available_for_feed_kg', $data)` dan nilainya lolos `requirePositiveFloat()` (`> 0.0`).
10. **`rejectNonFeedDomainInputsAndRequireFloat(mixed $input, string $fieldName): float`** *(static)*
    - Menolak `ProductionEstimate`, `ActualHarvestRecord`, array dengan `'is_estimate' === true`, dan array dengan `'is_actual_harvest' === true && 'allocated_as_feed' !== true`.
    - Selain itu mendelegasikan ke `InputValidator::requireNonNegativeFloat($input, $fieldName)`.
11. **`resolveOperationalFeedStockQuantity(ActualFeedStock|HarvestAllocation $stock): float`** *(static)*
    - Jika `ActualFeedStock`: mengembalikan `$stock->endingStockKg`.
    - Jika `HarvestAllocation`: memanggil `(new self())->extractActualAvailableMaizeKg($stock)`.

### 6.3 `FeedAndCapacityCalculator`

Konstanta kelas: `public const WORKING_FEED_G_PER_DAY = UnitSpec::WORKING_FEED_G_PER_DAY;` (`200.0`).

1. **`calculateFeedRequirementKg(mixed $chickenCount, mixed $feedGPerDay, mixed $maizeFraction, mixed $planningDays, array $units = []): float`**
   - Validasi opsional `$units`: `['chicken_count', 'feed_g_per_day', 'maize_fraction', 'planning_days']`.
   - `$chickenCount`: `requireNonNegativeInteger` (`int >= 0` atau string integer form).
   - `$feedGPerDay`: `requireNonNegativeFloat` (`>= 0.0`).
   - `$maizeFraction`: `requireProportion` (`[0.0, 1.0]`).
   - `$planningDays`: `requirePositiveInteger` (`int >= 1` atau string integer form).
   - Aturan khusus nol: jika `$chickens > 0 && $days > 0 && $feed === 0.0`, melempar `CalculationException`. (`$chickens === 0` atau `$fraction === 0.0` diizinkan dan menghasilkan `0.0`).
   - Mengembalikan `requireFiniteOutput(((float) $chickens * $feed * $fraction * (float) $days) / 1000.0, 'feed_requirement_kg')`.
2. **`calculateCapacity(mixed $availableMaizeKg, mixed $feedGPerDay, mixed $maizeFraction, mixed $planningDays, array $units = []): int`** *(Pure mathematical method)*
   - Mengembalikan `$this->calculateCapacityDetails(...)['capacity']`.
3. **`calculateCapacityDetails(mixed $availableMaizeKg, mixed $feedGPerDay, mixed $maizeFraction, mixed $planningDays, array $units = []): array`** *(Pure mathematical method)*
   - Validasi opsional `$units`: `['available_maize_kg', 'feed_g_per_day', 'maize_fraction', 'planning_days']`.
   - Validasi `$availableMaizeKg` via `ActualStockCalculator::rejectNonFeedDomainInputsAndRequireFloat()`.
   - Memanggil `computeCapacityBreakdown()`.
4. **`calculateOperationalCapacity(ActualFeedStock|HarvestAllocation $availableFeedStock, mixed $feedGPerDay, mixed $maizeFraction, mixed $planningDays, array $units = []): int`** *(Operational method)*
   - Mengembalikan `$this->calculateOperationalCapacityDetails(...)['capacity']`.
5. **`calculateOperationalCapacityDetails(ActualFeedStock|HarvestAllocation $availableFeedStock, mixed $feedGPerDay, mixed $maizeFraction, mixed $planningDays, array $units = []): array`** *(Operational method)*
   - Validasi opsional `$units`: `['available_maize_kg', 'feed_g_per_day', 'maize_fraction', 'planning_days']`.
   - Mengekstrak `$availableKg = ActualStockCalculator::resolveOperationalFeedStockQuantity($availableFeedStock)`.
   - Memanggil `computeCapacityBreakdown()`.
6. **Struktur return array dari `calculateCapacityDetails()` & `calculateOperationalCapacityDetails()`:**
   ```php
   [
       'capacity' => int,
       'unit' => 'ekor', // UnitSpec::CHICKEN_COUNT
       'available_maize_kg' => float,
       'feed_g_per_day' => float,
       'maize_fraction' => float,
       'planning_days' => int,
       'maize_requirement_per_chicken_kg' => float,
   ]
   ```
   - **Validasi dalam `computeCapacityBreakdown()`:**
     - `$feedGPerDay >= 0.0`, `$maizeFraction` dalam `[0.0, 1.0]`, `$planningDays >= 1` (integer).
     - Jika `$feed === 0.0` dan/atau `$fraction === 0.0`, melempar `CalculationException` pembagian nol dengan mencantumkan parameter penyebab (`feed_g_per_day`, `maize_fraction`).
     - Menjaga overflow `denominatorGramsPerBird`, `numeratorGrams`, `rawCapacity >= (float) PHP_INT_MAX`, `flooredCapacity >= (float) PHP_INT_MAX`, dan `$capacity < 0`.

---

## 7. Alur Estimasi Produksi hingga Kapasitas Ayam

1. **Jalur Estimasi (Perencanaan Lahan — Tidak Masuk Stok):**
   - Input produktivitas (`Mg/ha`) dan luas petak (`m2`, plus flag `activePlot`).
   - Panggil `ProductionEstimator::estimateObject()` -> menghasilkan `ProductionEstimate` (`isEstimate = true`, `isActualStock = false`, `postHarvestLossDefaultApplied = false`).
   - Jalur ini **berhenti di level estimasi** dan tidak pernah boleh diteruskan ke pencatatan stok maupun perhitungan kapasitas ayam.
2. **Jalur Operasional Aktual (Panen -> Alokasi -> Stok -> Kapasitas):**
   - **Langkah 1 (Catat Panen Aktual):** Panggil `ActualStockCalculator::recordActualHarvest($totalHarvestKg, $manualHarvestDate)` -> menghasilkan `ActualHarvestRecord` (`isActualStock = false`, `allocatedAsFeed = false`).
   - **Langkah 2 (Alokasi Eksplisit):** Panggil `ActualStockCalculator::allocateHarvest($harvest, $allocatedForFeedKg, $allocatedForOtherKg)` -> menghasilkan `HarvestAllocation`. Hanya jika `allocatedForFeedKg > 0.0` objek ini berstatus stok pakan aktual (`isActualStock = true`, `allocatedAsFeed = true`).
   - **Langkah 3 (Bentuk/Mutasi Saldo Stok Pakan):**
     - Dari opname awal: `recordVerifiedOpeningStock($verifiedFeedKg, $stocktakeDate)` -> `ActualFeedStock`.
     - Atau langsung dari alokasi panen: `createFeedStockFromAllocation($allocation)` -> `ActualFeedStock`.
     - Mutasi periodik: `applyFeedStockMovement($beginningStock, $feedAllocationIn /* atau null */, $stockOutKg)` -> `ActualFeedStock` baru.
   - **Langkah 4 (Hitung Kebutuhan & Kapasitas Ayam):**
     - Kebutuhan pakan untuk rencana populasi tertentu: `FeedAndCapacityCalculator::calculateFeedRequirementKg($chickenCount, $feedGPerDay, $maizeFraction, $planningDays)`.
     - Kapasitas maksimum ayam dari stok pakan aktual: `FeedAndCapacityCalculator::calculateOperationalCapacityDetails($endingStock /* atau $feedAllocation */, $feedGPerDay, $maizeFraction, $planningDays)`.

---

## 8. Rumus Matematis & Contoh Numerik Terverifikasi

Seluruh rumus dan contoh di bawah ini sesuai dengan implementasi aktual dan terverifikasi pada [CalculationEngineTest.php](file:///C:/SKRIPSI/06_System/04_Testing/CalculationEngineTest.php).

### 8.1 Estimasi Produksi Jagung
$$\text{production\_kg} = \frac{\text{yield\_mg\_ha} \times \text{area\_m2}}{10.0}$$
*(Konversi satuan: $1\text{ Mg/ha} = 1000\text{ kg} / 10000\text{ m}^2 = 0.1\text{ kg/m}^2$)*

- **Contoh 1 (Wajib 1):** `yield = 3.5 Mg/ha`, `area = 90 m2` $\rightarrow \frac{3.5 \times 90}{10} = \mathbf{31.5\text{ kg}}$ (`is_estimate = true`, `is_actual_stock = false`, `post_harvest_loss_default_applied = false`).
- **Contoh 2 (Wajib 2):** `yield = 3.5 Mg/ha`, `area = 30 m2` $\rightarrow \frac{3.5 \times 30}{10} = \mathbf{10.5\text{ kg}}$.
- **Contoh 3 (Integration Test):** `yield = 4.0 Mg/ha`, `area = 90 m2` $\rightarrow \frac{4.0 \times 90}{10} = \mathbf{36.0\text{ kg}}$.

### 8.2 Alokasi Panen Aktual
$$\text{total\_allocated\_kg} = \text{allocated\_for\_feed\_kg} + \text{allocated\_for\_other\_kg} \le \text{total\_harvest\_kg} + \text{tolerance}$$
$$\text{unallocated\_kg} = \max\left(0,\ \text{total\_harvest\_kg} - \text{total\_allocated\_kg}\right) \quad \text{(dinormalkan ke } 0.0 \text{ bila dalam } \text{tolerance}\text{)}$$

- **Contoh 1 (Alokasi parsial):** Panen `40.0 kg` (`2026-10-15`), alokasi pakan `21.6 kg`, kebutuhan lain `10.0 kg` $\rightarrow$ `unallocated_kg = 8.4 kg`, `allocated_as_feed = true`, `is_actual_stock = true`.
- **Contoh 2 (Alokasi non-pakan penuh):** Panen `40.0 kg`, alokasi pakan `0.0 kg`, kebutuhan lain `40.0 kg` $\rightarrow$ `unallocated_kg = 0.0 kg`, `allocated_as_feed = false`, `is_actual_stock = false` (ditolak untuk kapasitas/stok).
- **Contoh 3 (Integration Test):** Panen `50.0 kg` (`2026-11-20`), alokasi pakan `30.0 kg`, lain `12.0 kg` $\rightarrow$ `unallocated_kg = 8.0 kg`.

### 8.3 Saldo Stok Akhir Pakan Aktual
$$\text{available\_stock} = \text{beginning\_stock} + \text{stock\_in}$$
$$\text{ending\_stock} = \text{available\_stock} - \text{stock\_out} \quad (\text{syarat: } \text{stock\_out} \le \text{available\_stock} + \text{tolerance})$$
Jika selisih $\le 0.0$ atau $|\text{diff}| \le \text{tolerance}$, `ending_stock` dinormalkan menjadi `0.0`.

- **Contoh 1 (Wajib 5):** `50 + 20 - 15 = 55.0 kg`.
- **Contoh 2 (Presisi IEEE-754):** `0.1 + 0.2 - 0.3 = 0.0 kg`; `0.1 + 0.7 - 0.8 = 0.0 kg`; `50.1 + 20.2 - 70.3 = 0.0 kg`.
- **Contoh 3 (Stok mikro):** `1e-12 + 0 - 5e-13 = 5e-13 kg` (tidak terhapus menjadi `0.0`).
- **Contoh 4 (Integration Test):** Stok awal opname `20.0 kg` + masuk dari alokasi panen `30.0 kg` - keluar `6.8 kg` = **`43.2 kg`**. Hari berikutnya tanpa panen baru (`null`): `43.2 + 0 - 3.2 = 40.0 kg`.

### 8.4 Kebutuhan Jagung Pakan
$$\text{feed\_requirement\_kg} = \frac{\text{chicken\_count} \times \text{feed\_g\_per\_day} \times \text{maize\_fraction} \times \text{planning\_days}}{1000.0}$$

- **Contoh (Wajib 3):** `100 ekor` $\times$ `200.0 g/ekor/hari` $\times$ `0.36` $\times$ `30 hari` $/ 1000.0 = \mathbf{216.0\text{ kg}}$.

### 8.5 Kebutuhan Jagung per Ekor & Kapasitas Ayam Teoritis
$$\text{denominator\_grams\_per\_bird} = \text{feed\_g\_per\_day} \times \text{maize\_fraction} \times \text{planning\_days}$$
$$\text{maize\_requirement\_per\_chicken\_kg} = \frac{\text{denominator\_grams\_per\_bird}}{1000.0}$$
$$\text{raw\_capacity} = \frac{\text{available\_maize\_kg} \times 1000.0}{\text{denominator\_grams\_per\_bird}}$$
$$\epsilon = \min\left(10^{-9},\ \max\left(10^{-12},\ \text{raw\_capacity} \times 10^{-12}\right)\right)$$
$$\text{capacity} = \begin{cases} 0, & \text{jika } \text{available\_maize\_kg} = 0.0 \\ \lfloor \text{raw\_capacity} + \epsilon \rfloor, & \text{jika } \text{available\_maize\_kg} > 0.0 \end{cases}$$

- **Contoh 1 (Wajib 4):** `216 kg`, `200 g/ekor/hari`, `0.36`, `30 hari` $\rightarrow$ kebutuhan per ekor `2.16 kg`, `capacity = 100 ekor`.
- **Contoh 2 (Variasi parameter):** `45 kg`, `120 g/ekor/hari`, `0.60`, `30 hari` $\rightarrow$ kebutuhan per ekor `2.16 kg`, `capacity = floor(45000 / 2160) = 20 ekor`.
- **Contoh 3 (Batas presisi IEEE-754):** `1.4 kg`, `200 g/ekor/hari`, `0.14`, `1 hari` $\rightarrow$ kebutuhan per ekor `0.028 kg`, `floor((1400 / 28) + epsilon) = 50 ekor`; untuk `1.3999 kg` $\rightarrow$ `floor(49.996428... + epsilon) = 49 ekor`.
- **Contoh 4 (Integration Test):** Dari saldo stok `43.2 kg` (`200 g`, `0.36`, `30 hari`) $\rightarrow$ `capacity = 20 ekor`; langsung dari `HarvestAllocation` `30.0 kg` $\rightarrow$ `floor(30000 / 2160) = 13 ekor`.

---

## 9. Skenario Pengujian yang Tersedia (`CalculationEngineTest.php`)

Test suite dijalankan dengan `php C:\SKRIPSI\06_System\04_Testing\CalculationEngineTest.php` menggunakan `CalculationTestRunner` (native PHP CLI, tanpa PHPUnit/dependensi luar). Hasil eksekusi aktual pada **PHP 8.3.30 (cli)**: **18/18 lulus, 0 gagal**.

| # | Nama Skenario di `CalculationEngineTest.php` | Aspek yang Diuji |
| :--- | :--- | :--- |
| 1 | `Wajib 1` | Estimasi `3.5 Mg/ha * 90 m2 = 31.5 kg`, verifikasi flag `is_estimate = true`, `is_actual_stock = false`, `post_harvest_loss_default_applied = false`. |
| 2 | `Wajib 2` | Estimasi `3.5 Mg/ha * 30 m2 = 10.5 kg`. |
| 3 | `Wajib 3` | Konstanta `WORKING_FEED_G_PER_DAY === 200.0` dan kebutuhan `100 * 200 * 0.36 * 30 / 1000 = 216.0 kg`. |
| 4 | `Wajib 4` | Kapasitas `216 kg` (`200 g`, `0.36`, `30 hari`) `= 100 ekor`. |
| 5 | `Wajib 5` | Stok akhir `50 + 20 - 15 = 55.0 kg`. |
| 6 | `Wajib 6` | Penolakan pengeluaran stok melebihi tersedia (`50 + 20 - 70.1`). |
| 7 | `Wajib 7a` | Penolakan input negatif (termasuk `-1e-13`) di seluruh modul perhitungan dan `recordActualHarvest`. |
| 8 | `Wajib 7b` | Penolakan `maize_fraction` di luar `[0, 1]` (`-0.01`, `1.01`, `36`, `1.5`, `-0.2`). |
| 9 | `Kontrak tipe` | Penerimaan string numerik/integer form valid (`'100'`, `'30'`, `'216.0'`, `'3.5'`) dan penolakan float/desimal/notasi ilmiah/leading-zero pada `chicken_count` & `planning_days` (`10.5`, `10.0`, `'10.0'`, `'1e2'`, `'010'`, `30.5`, `30.0`). |
| 10 | `Validasi kontekstual nilai nol` | `yield = 0` valid dengan 1 notice; `area = 0` ditolak saat `activePlot = true` namun valid saat `activePlot = false` (1 atau 2 notice); `chicken_count = 0` & `maize_fraction = 0` valid; `planning_days = 0` & `feed_g_per_day = 0` (saat `chickens > 0`) ditolak; stok 0 & `-0.0` / `'-0'` serta pembatalan floating-point (`0.1 + 0.2 - 0.3`) bernilai `0.0`. |
| 11 | `Pembagian nol dan hari tidak positif` | Penolakan `feed_g_per_day = 0`, `maize_fraction = 0`, keduanya `0`, dan `planning_days = 0` pada `calculateCapacity()`. |
| 12 | `Regresi overflow PHP_INT_MAX` | Penolakan `(float) PHP_INT_MAX`, `'9223372036854775808'`, dan kapasitas yang melampaui batas `PHP_INT_MAX` atau `1e305` tanpa menghasilkan integer negatif. |
| 13 | `Regresi stok` | Penolakan penjumlahan overflow (`1e308 + 1e308`), penolakan overdraw kecil (`5e-13`), akurasi stok mikro (`1e-12 - 5e-13 = 5e-13`), dan penolakan overdraw pada stok mikro (`1e-16` vs `3e-16`) maupun makro (`1e12` vs `1e12 + 0.001`). |
| 14 | `Proporsi jagung & floor IEEE-754` | Variasi parameter (`45 kg, 120 g, 0.60, 30 hari = 20`), batas presisi `1.4 kg` -> `50` vs `1.3999 kg` -> `49`, serta verifikasi struktur `calculateCapacityDetails()`. |
| 15 | `Validasi satuan dan input tidak valid` | Penolakan satuan salah (`'kg/ha'`, `'ha'`, `'%'`, `'kg/ekor/hari'`, `'bulan'`, `'g'`, `'ton'`), nilai satuan non-string (`123`), key satuan tidak dikenal, serta `'abc'`, `'3,5'`, `NAN`, `INF`, `null`, `true`. |
| 16 | `Desain panen aktual & alokasi eksplisit` | Pemisahan `ActualHarvestRecord` -> `HarvestAllocation` (parsial pakan/lain/unallocated), penolakan over-alokasi, dan penolakan alokasi `0.0 kg` pakan sebagai stok pakan. |
| 17 | `Validasi ketat extractActualAvailableMaizeKg, tanggal, VO invariants, & penolakan estimasi` | Penolakan `ProductionEstimate` & `ActualHarvestRecord` di helper murni (`CalculationException`) dan di metode operasional (`\TypeError`), penolakan skalar mentah di metode operasional (`\TypeError`), verifikasi invariant langsung konstruktor 4 VO, validasi array rusak, validasi tanggal kalender (`2024-02-29` valid; `2026-02-29`, `2026-04-31`, `0000-01-01`, `15-10-2026`, kosong ditolak), serta `createActualHarvestStockEntry()`. |
| 18 | `Integration test alur penuh` | Alur lengkap terpisah: estimasi `4.0 * 90 / 10 = 36.0 kg`, panen aktual `50.0 kg`, alokasi `30.0` pakan / `12.0` lain / `8.0` sisa, penolakan alokasi `0 kg` pakan, opname `20.0 + 30.0 - 6.8 = 43.2 kg` $\rightarrow$ kapasitas `20 ekor`, mutasi lanjut `-3.2 = 40.0 kg`, serta kapasitas langsung dari `HarvestAllocation` `30.0 kg` $\rightarrow$ `13 ekor`. |

---

## 10. Status Implementasi vs Rencana Integrasi yang Belum Ada & Keterbatasan

### 10.1 Yang Sudah Diimplementasikan vs yang Belum Ada

| Aspek | Status di Kode Aktual |
| :--- | :--- |
| **Core calculation engine & Value Objects** | **Sudah diimplementasikan & teruji** pada `03_Development/domain/calculations/` dan `04_Testing/CalculationEngineTest.php` (18/18 skenario lulus). |
| **Validasi tipe, satuan, tanggal manual, invariant VO, dan pemisahan estimasi vs stok aktual** | **Sudah diimplementasikan & teruji** di `InputValidator`, `UnitSpec`, keempat Value Object, dan ketiga kelas kalkulator. |
| **Integrasi UI / Form Web / HTTP API / Controller** | **Belum ada.** Tidak ditemukan file frontend, endpoint REST/HTTP, maupun controller yang memanggil `AsaSmartFarming\Domain\Calculations\*` di `06_System/03_Development/` (selain engine ini, di `03_Development/` hanya ada `config/branding.php` dan `assets/`). |
| **Integrasi Database / Persistence (Repository/SQL/PDO)** | **Belum ada.** Seluruh Value Object berada di memori dan belum terhubung ke skema tabel database atau lapisan penyimpanan permanen. |
| **Integrasi Model ML (Prediksi Produktivitas `Mg/ha`)** | **Belum ada.** Docblock `ProductionEstimator` hanya mendokumentasikan batasan bahwa jika ML dipakai di luar modul ini, perannya sebatas memprediksi `yield_mg_ha`; belum ada jembatan/klien ML di `03_Development/`. |
| **Integrasi Dataset Chiapas** | **Belum ada** di dalam modul `domain/calculations/`. |

### 10.2 Keterbatasan Teknis & Domain yang Belum Ditangani di Implementasi Saat Ini

1. **Tidak ada konversi satuan otomatis:** `InputValidator::requireUnit()` hanya memeriksa kesamaan string kanonik (`'Mg/ha'`, `'m2'`, `'kg'`, `'g/ekor/hari'`, `'fraction'`, `'hari'`). Input dalam satuan lain (mis. `gram`, `ton`, `ha`, `%`) langsung ditolak alih-alih dikonversi.
2. **Validasi satuan di parameter `$units` bersifat opsional (opt-in):** Jika pemanggil mengosongkan argumen `$units = []` pada `calculateEndingStockKg`, `applyFeedStockMovement`, `calculateFeedRequirementKg`, `calculateCapacity*`, atau `calculateOperationalCapacity*`, satuan input tidak diperiksa.
3. **`ActualFeedStock` tidak menyimpan tanggal opname maupun jejak waktu transaksi:** Pada `recordVerifiedOpeningStock()`, `$stocktakeDate` divalidasi dengan `requireManualDate()`, tetapi tidak disimpan pada properti `ActualFeedStock`. Begitu pula `applyFeedStockMovement()` tidak menerima tanggal transaksi, dan `HarvestAllocation` hanya menyimpan `harvestDate` (bukan tanggal alokasi terpisah).
4. **Tidak ada identitas entitas / multi-plot / multi-batch:** Value Object tidak memiliki `plot_id`, `farm_id`, `batch_id`, atau `record_id`, dan `ActualHarvestRecord::$notices` tidak diteruskan ke `HarvestAllocation`.
5. **Mutasi stok hanya mendukung 1 sumber pemasukan panen per panggilan:** `applyFeedStockMovement()` menerima `?HarvestAllocation $feedAllocationIn` tunggal; belum ada agregasi beberapa panen sekaligus, pelacakan sumber stok non-panen (pembelian) sebagai entitas terpisah selain `recordVerifiedOpeningStock()`, atau pelacakan FIFO/umur simpan pakan.
6. **Tidak ada pemodelan susut pascapanen, kadar air, atau fase pakan dinamis:** Susut pascapanen tidak dihitung (`postHarvestLossDefaultApplied = false`), dan perhitungan kapasitas/kebutuhan mengasumsikan `feed_g_per_day` serta `maize_fraction` konstan sepanjang `planning_days` (belum memodelkan fase starter/grower/finisher atau mortalitas).
7. **Konstanta `WORKING_FEED_G_PER_DAY` (`200.0`) tidak menjadi nilai default parameter metode:** Pemanggil tetap wajib meneruskan `$feedGPerDay` secara eksplisit pada semua metode `FeedAndCapacityCalculator`.
8. **Keterbatasan format angka string form & struktur `createActualHarvestStockEntry()`:** `InputValidator::requireFiniteFloat()` hanya menerima titik desimal (menolak format koma seperti `'3,5'`), `requireStrictInteger()` menolak leading zero (`'010'`), dan `createActualHarvestStockEntry()` menolak panen `0.0 kg` meskipun `$allocatedAsFeed === true` (karena memanggil `requirePositiveFloat()`).
9. **Pemuatan file statis:** [autoload.php](file:///C:/SKRIPSI/06_System/03_Development/domain/calculations/autoload.php) memuat semua kelas secara eager dengan `require_once`, belum memakai PSR-4 / `spl_autoload_register`.
