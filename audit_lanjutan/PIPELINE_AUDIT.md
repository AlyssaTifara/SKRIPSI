# AUDIT PIPELINE PREPROCESSING & IMPLEMENTASI FITUR (`PIPELINE_AUDIT.md`)
## Eksperimen: `05_Modeling/exp_cultivar_comparison` (Chiapas Field Data 2012–2018)
### Audit Lanjutan Non-Destruktif Berbasis Bukti Kode, Konfigurasi, dan Data

---

## 1. Ringkasan Eksekutif & Batasan Audit

Dokumen ini mengaudit implementasi aktual *pipeline* pemrosesan data pada eksperimen [exp_cultivar_comparison](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/), melengkapi audit dataset yang telah selesai pada [AUDIT_GAP_REPORT.md](file:///C:/SKRIPSI/audit_lanjutan/AUDIT_GAP_REPORT.md) dan [FEATURE_ELIGIBILITY_MATRIX.md](file:///C:/SKRIPSI/audit_lanjutan/FEATURE_ELIGIBILITY_MATRIX.md) tanpa menduplikasi isinya. Seluruh temuan didasarkan pada pemeriksaan langsung berkas kode sumber, konfigurasi, artefak eksperimen, serta eksekusi inspeksi *read-only* tanpa pelatihan ulang model maupun perubahan data mentah.

Setiap klaim dikategorikan menjadi **[FAKTA TERVERIFIKASI]**, **[INFERENSI]**, atau **[BELUM TERVERIFIKASI]**.

### Kesimpulan Cepat Status Pipeline
1. **Pencegahan Kebocoran Data (*Preprocessing Leakage*):** **LOLOS / BERSIH.** Seluruh transformasi berparameter (*median imputer*, penentuan kamus frekuensi `Cultivar`, dan `OneHotEncoder`) dibungkus dalam `sklearn.pipeline.Pipeline` dan di-`fit()` secara terisolasi hanya pada data *training fold* berjalan (`train_df`).
2. **Rekayasa Fitur Cuaca (`rain_pre60d` dkk.):** **AMAN SECARA STATISTIK, KURANG RAPI SECARA ARSITEKTURAL.** Rumus sesuai dengan konvensi unit fisik (`10 * sum(prcp_V1..V6)` dalam mm), bersifat *stateless row-wise* sehingga tidak membocorkan informasi antar-baris meskipun dihitung sebelum pemisahan *fold*, namun berada di luar objek `sklearn.pipeline.Pipeline` dan memicu `PerformanceWarning` fragmentasi DataFrame.
3. **Kesesuaian Horizon Prediksi:** **PERLU KLARIFIKASI HORIZON (H2 vs H1).** Dokumen eksperimen menyebut skenario *pra-tanam* dan mengeluarkan `Planting` sebagai *anchor leakage*, padahal fitur `V1–V6` dihitung mundur 60 hari dari tanggal tanam aktual `Planting` (secara metodologis setara **Horizon H2 / Saat Tanam** pada `FEATURE_ELIGIBILITY_MATRIX.md`, bukan H1 Pra-Tanam murni).
4. **Diskrepansi Kode vs Konfigurasi/Audit:** Ditemukan tiga ketidaksinkronan minor-menengah: (a) `SimpleImputer(strategy="median")` ada di kode tetapi tidak tercantum di konfigurasi; (b) token kosong `Cultivar` pada kode memakai `"UNKNOWN"` sementara audit lanjutan 23 November merekomendasikan `"UNKNOWN_HYBRID"`; (c) `CultivarPreprocessor` tidak mengimplementasikan `get_feature_names_out()`, sehingga memicu `AttributeError` saat inspeksi nama fitur Skenario B.

---

## 2. Peta Aliran Data & Komponen Pipeline Aktual

**[FAKTA TERVERIFIKASI]** Aliran transformasi data dari berkas mentah hingga estimator diimplementasikan pada tiga skrip berikut:

1. [run_single_fold.py](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/src/run_single_fold.py#L61-L157):
   - Membaca `C:\SKRIPSI\02_Raw_Data\Dataset_03_Chiapas\Chiapas_Data.csv` (4.585 baris $\times$ 169 kolom).
   - Menambahkan 5 kolom agregasi cuaca pra-tanam (`V1–V6`) ke `df` (L67–71).
   - Memisahkan `train_df` dan `test_df` berdasarkan `Year` (L82–83).
   - Memanggil `build_pipeline(scenario, model_name)` baru untuk setiap kombinasi `(fold, scenario, model)` (L150), lalu `pipe.fit(train_df, y_train)` (L153) dan `pipe.predict(test_df)` (L156).
2. [pipeline_builder.py](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/src/pipeline_builder.py#L40-L91):
   - Menyusun `ColumnTransformer` dengan `remainder="drop"` untuk Skenario A (`num`, `sys`) dan Skenario B (`num`, `sys`, `cult`).
   - Merangkai `Pipeline([("preprocessor", preprocessor), ("regressor", model)])`.
3. [cultivar_preprocessor.py](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/src/cultivar_preprocessor.py#L5-L42):
   - *Custom transformer* `CultivarPreprocessor(min_freq=5, unknown_token="UNKNOWN", rare_token="RARE_OR_UNSEEN")`.

---

## 3. Verifikasi Detail Komponen Preprocessing

### 3.1 Feature Engineering (`run_single_fold.py` L66–71)

**[FAKTA TERVERIFIKASI]**
Lima fitur cuaca pra-tanam dibentuk langsung pada DataFrame `df` sebelum pemisahan `train_df`/`test_df`:

| Fitur Rekayasa | Rumus Aktual di Kode (`run_single_fold.py` L67–71) | Konsistensi dengan Konfigurasi & Audit | Status Leakage |
|---|---|---|---|
| `rain_pre60d` | `10 * df[["prcp_V1", ..., "prcp_V6"]].sum(axis=1)` | Cocok 100% dengan `experiment_config.json` & rumus fisik mm di `AUDIT_GAP_REPORT.md` | **Aman** (*row-wise stateless*) |
| `srad_mean_pre60d` | `df[["srad_V1", ..., "srad_V6"]].mean(axis=1)` | Cocok 100% dengan `experiment_config.json` | **Aman** (*row-wise stateless*) |
| `tmax_mean_pre60d` | `df[["tmax_V1", ..., "tmax_V6"]].mean(axis=1)` | Cocok 100% dengan `experiment_config.json` | **Aman** (*row-wise stateless*) |
| `tmin_mean_pre60d` | `df[["tmin_V1", ..., "tmin_V6"]].mean(axis=1)` | Cocok 100% dengan `experiment_config.json` | **Aman** (*row-wise stateless*) |
| `vp_mean_pre60d` | `df[["vp_V1", ..., "vp_V6"]].mean(axis=1)` | Cocok 100% dengan `experiment_config.json` | **Aman** (*row-wise stateless*) |

**[INFERENSI]**
- Meskipun eksekusinya berada sebelum split temporal, kelima operasi menggunakan `axis=1` (hanya membaca 6 kolom dari baris yang sama), sehingga **tidak ada kebocoran informasi statistik antar-baris atau antar-tahun**.
- Namun secara rekayasa perangkat lunak, menempatkan *feature engineering* di luar `sklearn.pipeline.Pipeline` membuat objek `pipe` yang terlatih tidak dapat menerima DataFrame mentah 169 kolom secara langsung saat inferensi masa depan tanpa menjalankan ulang helper agregasi yang sama.
- **[FAKTA TERVERIFIKASI]** Penambahan 5 kolom satu per satu ke DataFrame 169 kolom memicu `pd.errors.PerformanceWarning: DataFrame is highly fragmented` (diamati langsung saat inspeksi skrip *read-only*), yang pada kode asli disembunyikan melalui `warnings.filterwarnings("ignore", category=pd.errors.PerformanceWarning)` di `run_single_fold.py` L14.

---

### 3.2 Seleksi Fitur, `remainder="drop"`, dan Audit Horizon

**[FAKTA TERVERIFIKASI]**
1. Daftar `NUMERIC_FEATURES` pada `pipeline_builder.py` L11–14 identik 100% urutan dan ejaannya dengan `experiment_config.json` L8–20 dan `feature_specification.json` L5–17 (11 fitur: 6 tanah/topografi `Clay, CEC, SOM, PH, Elev, Slope` + 5 agregat cuaca pra-tanam).
2. `ColumnTransformer(..., remainder="drop")` di `pipeline_builder.py` L67 & L80 secara ketat hanya meneruskan:
   - **Skenario A:** 11 fitur numerik + `System` (12 fitur input mentah $\rightarrow$ **13 kolom matriks tertransformasi**: 11 numerik + 2 *dummy* `System_Hybrid`, `System_Landrace`).
   - **Skenario B:** 11 fitur numerik + `System` + `Cultivar` (13 fitur input mentah $\rightarrow$ **40, 49, 61, dan 74 kolom** pada Fold 1–4).
3. Seluruh 10 variabel pada `strictly_excluded` (`Field_ID`, `Lat`, `Long`, `Mun_yield`, `Year`, `Nitrogen`, `Phosphorus`, `Potassium`, `Planting`, `Tillage`), target `YIELD`, serta 120 kolom cuaca pasca-V6 (`V7–V30`) dan 30 kolom cuaca mentah `V1–V6` dibuang otomatis oleh `remainder="drop"`.

**[INFERENSI KRITIS — KETIDAKTEPATAN LABEL HORIZON]**
- `AUDIT_TRAIL.md` L46 dan `EXPERIMENT_REPORT.md` L42 menyebut `Planting` dikeluarkan untuk mencegah *"anchor leakage pada horizon pra-tanam"*.
- Padahal seluruh jendela cuaca `V1–V6` didefinisikan relatif terhadap `Planting` (`[Planting-60, Planting-1]`). Mengacu pada `FEATURE_ELIGIBILITY_MATRIX.md` Bagian 3 & 4, kondisi di mana `V1–V6` lengkap 100% dan `System`/`Cultivar` sudah final adalah **Horizon H2 (Saat Tanam / At-Planting, $T = 0$)**, bukan H1 (Pra-Tanam murni). Tidak ada *look-ahead leakage* dari cuaca in-season (`V7–V30`), `Mun_yield`, atau `NPK`, tetapi klaim naskah skripsi harus menyatakan secara tepat bahwa model dieksekusi pada titik waktu **Saat Tanam (H2)** (atau mengasumsikan jadwal tanam rencana telah ditetapkan).

---

### 3.3 Imputasi Nilai Kosong (`SimpleImputer` & `Cultivar`)

**[FAKTA TERVERIFIKASI]**
1. **Cabang Numerik (`pipeline_builder.py` L53–55):**
   - Menggunakan `Pipeline([("imputer", SimpleImputer(strategy="median"))])`.
   - Pemeriksaan terhadap `Chiapas_Data.csv` pada 11 fitur numerik (termasuk 30 kolom `*_V1..V6` penyusunnya) membuktikan **0 missing value** (0 NaN). Oleh karena itu, pada dataset ini `SimpleImputer` beroperasi sebagai *pass-through* tanpa mengubah nilai apa pun.
   - **Celah Dokumentasi:** Langkah `SimpleImputer(strategy="median")` **tidak tercantum** di `experiment_config.json`, `feature_specification.json`, maupun `AUDIT_TRAIL.md`.
2. **Cabang `System` (`pipeline_builder.py` L57–59):**
   - Tidak memiliki `SimpleImputer`; langsung masuk ke `OneHotEncoder(handle_unknown="ignore", sparse_output=False)`.
   - Pada `Chiapas_Data.csv`, `System` memiliki **0 missing value** (`Hybrid`: 3.034; `Landrace`: 1.551).
3. **Cabang `Cultivar` (`cultivar_preprocessor.py` L14–41 & `pipeline_builder.py` L70–73):**
   - Nilai `NaN` (310 baris pada dataset mentah, 100% berpasangan dengan `System == 'Hybrid'`) diisi oleh `CultivarPreprocessor` dengan string `"UNKNOWN"`.
   - **Diskrepansi Penamaan Token:** Kode dan konfigurasi memakai `"UNKNOWN"`, sedangkan dokumen audit lanjutan tanggal 23 November (`AUDIT_GAP_REPORT.md` L97 dan `FEATURE_ELIGIBILITY_MATRIX.md` L81) merekomendasikan `"UNKNOWN_HYBRID"`. Karena 100% baris `Cultivar` kosong di dataset Chiapas berasal dari `Hybrid`, secara fungsional efeknya identik pada dataset ini, tetapi nama token pada kode eksperimen belum diperbarui mengikuti rekomendasi audit terbaru.

---

### 3.4 Encoding & Kebijakan Kategori Langka/Tak Terlihat (`CultivarPreprocessor` + `OneHotEncoder`)

**[FAKTA TERVERIFIKASI]**
1. **Mekanisme `CultivarPreprocessor.fit()` (`cultivar_preprocessor.py` L19–30):**
   - Mengonversi kolom ke `pd.Series`, mengisi `NaN` dengan `"UNKNOWN"`, memaksa `.astype(str)`, menghitung frekuensi dengan `value_counts()`, dan menyimpan himpunan `self.frequent_categories_ = set(counts[counts >= 5].index)`.
   - Dipanggil di dalam `pipe.fit(train_df, y_train)` (`run_single_fold.py` L153), sehingga ambang batas frekuensi `< 5` **100% dihitung murni dari training fold**, bebas dari *frequency/vocabulary leakage* dari *test fold*.
2. **Mekanisme `CultivarPreprocessor.transform()` (`cultivar_preprocessor.py` L32–42):**
   - Mengisi `NaN` dengan `"UNKNOWN"`, lalu memetakan setiap nilai yang **tidak** ada dalam `self.frequent_categories_` menjadi `"RARE_OR_UNSEEN"` — mencakup baik kategori langka di *train* (`1..4` kemunculan) maupun kategori baru yang baru muncul di *test fold* (`0` kemunculan di *train*).
   - Mengembalikan array NumPy 2D `(n_samples, 1)`.
3. **Encoding OHE (`pipeline_builder.py` L72):**
   - Meneruskan output `CultivarPreprocessor` ke `OneHotEncoder(handle_unknown="ignore", sparse_output=False)`.
   - Karena `OneHotEncoder` mengurutkan kategori unik secara leksikografis pada `.fit()`, penggunaan `set()` di `self.frequent_categories_` **tidak** menimbulkan ketidakdeterministikan urutan kolom matriks fitur.
4. **Pengukuran Empiris Dimensi & Proporsi `RARE_OR_UNSEEN` per Fold (Verifikasi Read-Only):**

| Fold | Train Years ($N$) | Test Year ($N$) | Kategori Sering ($\ge 5$ di Train) | Kolom OHE `Cultivar` | Total Kolom Skenario B | Baris Train $\rightarrow$ `RARE_OR_UNSEEN` | Baris Test $\rightarrow$ `RARE_OR_UNSEEN` | Rincian Test: Unseen vs Rare di Train ($<5$) |
|:---:|---|---|:---:|:---:|:---:|---|---|---|
| **1** | 2012–2014 (1.578) | 2015 (424) | 26 (termasuk `UNKNOWN`=264) | 27 | 40 | 124 (7,86%) | **307 / 424 (72,41%)** | Unseen: 45 (10,61%); Rare $<5$: 262 (61,79%) |
| **2** | 2012–2015 (2.002) | 2016 (816) | 35 (termasuk `UNKNOWN`=278) | 36 | 49 | 131 (6,54%) | **135 / 816 (16,54%)** | Unseen: 104 (12,75%); Rare $<5$: 31 (3,80%) |
| **3** | 2012–2016 (2.818) | 2017 (960) | 47 (termasuk `UNKNOWN`=293) | 48 | 61 | 170 (6,03%) | **156 / 960 (16,25%)** | Unseen: 103 (10,73%); Rare $<5$: 53 (5,52%) |
| **4** | 2012–2017 (3.778) | 2018 (807) | 60 (termasuk `UNKNOWN`=302) | 61 | 74 | 221 (5,85%) | **127 / 807 (15,74%)** | Unseen: 79 (9,79%); Rare $<5$: 48 (5,95%) |

**[FAKTA TERVERIFIKASI — PENYEBAB LONJAKAN 72,41% PADA FOLD 1]**
- Pada uji tahun 2015 (Fold 1), lonjakan pemetaan `RARE_OR_UNSEEN` sebesar **72,41%** bukan terutama akibat kultivar benar-benar baru (`10,61%`), melainkan **61,79%** berasal dari kultivar yang hanya muncul 1–4 kali pada 2012–2014 lalu diadopsi massal pada 2015, khususnya `DEKALB 7500` (166 baris di 2015 vs hanya 2 baris di 2012–2014), `DEKALB 395` (37 vs 1), dan `IMPACTO` (36 vs 4).

5. **Audit Edge Case & Kepatuhan Scikit-Learn `CultivarPreprocessor`:**
   - **[FAKTA TERVERIFIKASI]** `sklearn.base.clone(CultivarPreprocessor(...))` berjalan sukses (`get_params()` identik).
   - **[FAKTA TERVERIFIKASI — DEFISIENSI KODE]** `CultivarPreprocessor` **tidak** mendefinisikan metode `get_feature_names_out()`, sehingga pemanggilan `prep_b.get_feature_names_out()` pada `ColumnTransformer` Skenario B gagal dengan `AttributeError: Estimator cultivar_clean does not provide get_feature_names_out`.
   - **[INFERENSI — EDGE CASE]**
     1. Jika pada skenario/dataset lain seluruh kategori train memiliki frekuensi $\ge 5$ (0 baris train langka), `OneHotEncoder` pada train tidak akan melihat token `"RARE_OR_UNSEEN"`; lalu kategori *unseen* di test yang dipetakan menjadi `"RARE_OR_UNSEEN"` akan diubah oleh `OneHotEncoder(handle_unknown="ignore")` menjadi vektor nol semua (aman tidak error, tetapi bermakna berbeda dari vektor `[..., 1]` untuk bucket `RARE_OR_UNSEEN`). Pada 4 fold Chiapas, `train_rare_rows` selalu $> 0$ (124–221 baris), sehingga kolom `RARE_OR_UNSEEN` selalu terbentuk di setiap fold.
     2. Jika `"UNKNOWN"` berjumlah `< 5` di training fold, kode saat ini akan ikut menggabungkannya ke `"RARE_OR_UNSEEN"` karena `fillna("UNKNOWN")` dijalankan *sebelum* filter `counts >= 5`. Pada 4 fold Chiapas, `"UNKNOWN"` selalu berjumlah 264–302 ($\ge 5$), sehingga tidak terdampak.
     3. Tidak terdapat normalisasi string (`.str.strip().str.upper()`); aman pada Chiapas (sudah terverifikasi 249 kategori bersih di `AUDIT_GAP_REPORT.md`), namun rentan jika diterapkan pada input mentah eksternal.

---

### 3.5 Urutan Transformasi & Skala Fitur

**[FAKTA TERVERIFIKASI]**
Urutan eksekusi aktual:
1. Pembacaan CSV $\rightarrow$ Rekayasa 5 fitur agregat cuaca `V1–V6` (row-wise).
2. Pemisahan temporal *train/test* per fold berdasarkan `Year`.
3. `ColumnTransformer` paralel:
   - Cabang `num`: `SimpleImputer(strategy="median")` pada 11 kolom numerik (tanpa `StandardScaler` / `RobustScaler`).
   - Cabang `sys`: `OneHotEncoder(handle_unknown="ignore", sparse_output=False)` pada `System` (menghasilkan 2 kolom, bukan `drop="if_binary"`).
   - Cabang `cult` (khusus Skenario B): `CultivarPreprocessor` $\rightarrow$ `OneHotEncoder(handle_unknown="ignore", sparse_output=False)`.
4. Estimator: `RandomForestRegressor` atau `XGBRegressor`.

**[INFERENSI]** Ketiadaan *feature scaling* (`StandardScaler`) dan tidak dipakainya `drop="if_binary"` pada `System` **tepat dan aman** untuk model berbasis pohon (*Random Forest* dan *XGBoost*) yang bersifat *scale-invariant* terhadap transformasi monotonik, namun perlu ditambahkan bila ke depan diuji model berbasis jarak/gradien linier (mis. Ridge, SVR, MLP).

---

## 4. Matriks Konsistensi Pipeline (Konfigurasi vs Kode vs Dokumentasi)

| Aspek | `configs/experiment_config.json` & `feature_specification.json` | Implementasi Kode (`src/*.py`) | `AUDIT_TRAIL.md` & `EXPERIMENT_REPORT.md` | Status Konsistensi |
|---|---|---|---|---|
| **11 Fitur Numerik & Rumus Cuaca** | Terdaftar lengkap & rumus `10*sum`, `mean` | Identik (`pipeline_builder.py`, `run_single_fold.py`) | Identik | **KONSISTEN** |
| **10 Fitur Dikecualikan + V7–V30** | `strictly_excluded` 10 kolom | Dibuang otomatis via `remainder="drop"` | Identik | **KONSISTEN** |
| **Imputasi Numerik** | **Tidak disebutkan** | `SimpleImputer(strategy="median")` terpasang | **Tidak disebutkan** | **TIDAK TERDOKUMENTASI** (no-op di Chiapas) |
| **Token Missing `Cultivar`** | `"UNKNOWN"` | `"UNKNOWN"` | `"UNKNOWN"` (`AUDIT_GAP_REPORT` 23 Nov: `"UNKNOWN_HYBRID"`) | **KONSISTEN INTERNAL** / tertinggal dari saran audit 23 Nov |
| **Ambang Langka `Cultivar`** | `< 5` $\rightarrow$ `"RARE_OR_UNSEEN"` | `min_freq=5`, `rare_token="RARE_OR_UNSEEN"` | Identik | **KONSISTEN** |
| **Hyperparameter RF & XGB** | `n_estimators=300`, dst. | Identik 100% seluruh kunci parameter (`get_params()`) | Identik | **KONSISTEN** |
| **Klaim Horizon Pra-Tanam** | Tidak mengunci label horizon | Memakai `V1–V6` (jangkar `Planting`) | Menyebut `Planting` *anchor leakage* pra-tanam | **PERLU KLARIFIKASI** (aktual = Horizon H2 Saat Tanam) |

---

## 5. Temuan Penting & Rekomendasi Tindak Lanjut (Non-Destruktif)

1. **[TEMUAN KONDISIONAL — TIDAK PERLU RE-TRAINING SEKARANG]** Pipeline `exp_cultivar_comparison` **bebas dari preprocessing data leakage**; seluruh statistik fold-dependent (`median`, kamus frekuensi `Cultivar`, OHE vocabulary) benar-benar hanya melihat `train_df`.
2. **[PERBAIKAN DOKUMENTASI SKRIPSI]** Perjelas di naskah skripsi bahwa eksperimen `exp_cultivar_comparison` merepresentasikan **Horizon H2 (Saat Tanam / At-Planting)** karena fitur `V1–V6` mengacu pada tanggal tanam aktual `Planting`, serta catat penggunaan `SimpleImputer(strategy="median")` sebagai pengaman defensif dalam pipeline.
3. **[PERBAIKAN KODE BILA DILANJUTKAN KE EKSPERIMEN BARU]**
   - Bungkus agregasi `V1–V6` ke dalam *custom transformer* di dalam `Pipeline` (dan gunakan `pd.concat` / `assign` untuk menghindari fragmentasi DataFrame).
   - Tambahkan `get_feature_names_out()` pada `CultivarPreprocessor` agar kompatibel penuh dengan inspeksi fitur `ColumnTransformer` (misal untuk SHAP / *feature importance*).
   - Selaraskan `unknown_token="UNKNOWN_HYBRID"` jika mengadopsi konvensi `AUDIT_GAP_REPORT.md` pada eksperimen berikutnya.
