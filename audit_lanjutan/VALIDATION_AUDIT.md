# AUDIT VALIDASI TEMPORAL & KONSISTENSI HASIL (`VALIDATION_AUDIT.md`)
## Eksperimen: `05_Modeling/exp_cultivar_comparison` (Chiapas Field Data 2012–2018)
### Verifikasi Expanding Window, Pembagian Tahun, Pelatihan per Fold, OOF Prediction, dan Laporan Akhir

---

## 1. Ringkasan Eksekutif & Batasan Audit

Dokumen ini mengaudit implementasi protokol validasi temporal dan rekonsiliasi angka hasil eksperimen pada [exp_cultivar_comparison](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/), tanpa mengulang audit dataset ([AUDIT_GAP_REPORT.md](file:///C:/SKRIPSI/audit_lanjutan/AUDIT_GAP_REPORT.md)) maupun diagnostik OOF mentah yang telah selesai. Seluruh pemeriksaan dilakukan secara *read-only* terhadap kode sumber, `manifest.json`, `checkpoints/`, `predictions/`, `metrics/`, dan `EXPERIMENT_REPORT.md`.

### Kesimpulan Cepat Status Validasi
1. **Integritas Skema *Expanding Window* & Pembagian Tahun:** **LOLOS 100%.** Keempat fold terisolasi secara kronologis ketat (*out-of-year*), 0 baris tumpang tindih, total OOF tepat `N = 3.007` (100% observasi 2015–2018 dengan `Field_ID` unik).
2. **Isolasi Pelatihan & Rekonsiliasi OOF/Metrik:** **LOLOS 100% (Presisi $\le 10^{-12}$).** Pipeline diinstansiasi ulang setiap `(fold, scenario, model)`, baseline dihitung murni dari `y_train` fold berjalan, dan seluruh file prediksi OOF cocok eksak terhadap `metrics_fold_1..4.json`, `metrics_by_fold.csv`, `metrics_pooled_oof.csv`, serta `metrics_summary.json` (baik Overall maupun irisan `Hybrid`/`Landrace`).
3. **Temuan Metodologis Kritis pada Validasi:**
   - **Kontradiksi Besar pada `EXPERIMENT_REPORT.md` & `orchestrator.py`:** Teks laporan mengklaim Skenario A *"mengungguli atau menyamai"* Skenario B dan $R^2$ berada di kisaran `0,43–0,45`, padahal angka empiris di tabelnya sendiri menunjukkan **Skenario B unggul konsisten atas Skenario A** ($R^2 = 0{,}5482\text{ vs }0{,}5131$ untuk RF; $0{,}5497\text{ vs }0{,}5117$ untuk XGB) dan rentang $R^2$ aktual adalah **`0,5117–0,5497`**.
   - **Ilusi $R^2$ Global vs *Within-System*:** Pada Skenario A, $R^2$ global `~0,51` hampir seluruhnya berasal dari pemisahan dua rezim bimodal (`Hybrid` vs `Landrace`), sedangkan $R^2$ di dalam subgrup `Hybrid` hanya `0,0203` (RF) dan `0,0271` (XGB), serta bernilai **negatif pada Fold 1 (2015)** (`-0,0917` dan `-0,0787`).
   - **Pengulangan Lokasi Spasial Antar-Tahun:** Meski `Lat`/`Long` dibuang, **21,70% hingga 74,23%** baris uji berada pada koordinat `(Lat, Long)` yang sama dengan data latih, sehingga validasi ini menguji generalisasi *antar-tahun pada hub Chiapas*, bukan transferabilitas geografis ke lokasi baru seperti Sumenep.

---

## 2. Verifikasi Skema Expanding Window & Pembagian Tahun

**[FAKTA TERVERIFIKASI]** Berdasarkan pemeriksaan langsung terhadap `experiment_config.json`, `run_single_fold.py` L74–99, `data_audit.json`, `manifest.json`, dan file prediksi OOF `oof_predictions_fold_1..4.csv`:

| Fold | Tahun Latih (*Train*) | $N_{\text{train}}$ | Tahun Uji (*Test*) | $N_{\text{test}}$ | Overlap Indeks / `Field_ID` | Proporsi `Hybrid` Uji | $R^2$ Baseline |
|:---:|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **1** | 2012, 2013, 2014 | 1.578 | 2015 | 424 | 0 | **93,16%** (395/424) | -0,0008 |
| **2** | 2012–2015 | 2.002 | 2016 | 816 | 0 | 45,34% (370/816) | -0,1217 |
| **3** | 2012–2016 | 2.818 | 2017 | 960 | 0 | 58,54% (562/960) | -0,0127 |
| **4** | 2012–2017 | 3.778 | 2018 | 807 | 0 | 52,42% (423/807) | -0,0247 |
| **Total OOF** | — | — | **2015–2018** | **3.007** | **0** (3.007 `Field_ID` unik) | **58,20%** (1.750/3.007) | **-0,0209** |

- **[FAKTA TERVERIFIKASI]** Sebanyak 1.578 baris tahun 2012–2014 (`723 + 479 + 376`) hanya pernah digunakan sebagai *training set* awal (tidak termasuk dalam himpunan OOF 3.007 baris). Hal ini sesuai secara matematis dengan desain *expanding window forward-chaining*.
- **[FAKTA TERVERIFIKASI]** Pemeriksaan keselarasan baris per fold membuktikan kolom `Field_ID`, `Year`, `System`, dan `YIELD_actual` pada `oof_predictions_fold_1..4.csv` **identik 100% baris-demi-baris** dengan irisan `Chiapas_Data.csv` pada masing-masing tahun uji.

---

## 3. Verifikasi Isolasi Training per Fold, Baseline, & Rekonsiliasi OOF

**[FAKTA TERVERIFIKASI]**
1. **Isolasi Pelatihan (`run_single_fold.py` L147–162):**
   - Setiap model (`rf_scenario_a`, `xgb_scenario_a`, `rf_scenario_b`, `xgb_scenario_b`) membangun `Pipeline` baru via `build_pipeline()` di dalam loop, di-`fit(train_df, y_train)` dan `predict(test_df)`. Tidak ada objek model atau transformer yang dibagi antar-fold atau antar-skenario.
   - Seluruh prediksi diverifikasi berhingga (`np.isfinite(y_pred).all()`) tanpa `NaN` atau `Inf`.
2. **Baseline Rata-Rata Latih (`run_single_fold.py` L105–106):**
   - Nilai `pred_baseline` di setiap fold cocok persis dengan $\bar{y}_{\text{train}}$ fold bersangkutan (deviasi absolut maksimum = `0,00e+00`): Fold 1 = `3,7956`, Fold 2 = `3,7858`, Fold 3 = `3,5893`, Fold 4 = `3,6452`.
3. **Rekonsiliasi Numerik Eksak (OOF $\leftrightarrow$ JSON $\leftrightarrow$ CSV):**
   - Penggabungan `oof_predictions_fold_1..4.csv` identik dengan `oof_predictions_all.csv` (3.007 baris $\times$ 11 kolom).
   - Kalkulasi ulang `MAE`, `RMSE`, dan `R2` langsung dari `oof_predictions_fold_1..4.csv` dan `oof_predictions_all.csv` cocok **100% eksak (toleransi $\le 10^{-12}$)** terhadap seluruh angka di `metrics_fold_1..4.json` dan `metrics_summary.json` (untuk `Overall`, `Hybrid` $N=1.750$, maupun `Landrace` $N=1.257$), serta cocok terhadap `metrics_by_fold.csv` dan `metrics_pooled_oof.csv` pada pembulatan 4 desimal.

---

## 4. Temuan Struktural & Metodologis dalam Validasi Temporal

### 4.1 Pergeseran Distribusi Tahun Uji & Kegagalan Skenario A pada Fold 1 (2015)

**[FAKTA TERVERIFIKASI]** Komposisi `System` dan distribusi target `YIELD` bergeser tajam antar-tahun:
- **2014 (Train akhir Fold 1):** 48,1% `Hybrid`, rata-rata `YIELD = 2,6960`, rata-rata `Elev = 1.204,3 m`.
- **2015 (Test Fold 1):** **93,2% `Hybrid`** (395 `Hybrid`, hanya 29 `Landrace`), rata-rata `YIELD = 3,7495`, rata-rata `Elev = 734,4 m`.
- **2016 (Test Fold 2):** **45,3% `Hybrid`** (370 `Hybrid`, 446 `Landrace`), rata-rata `YIELD = 3,1071`, rata-rata `Elev = 1.031,5 m`.

**[INFERENSI]**
- Pada Fold 1 (2015), **kedua model Skenario A menghasilkan $R^2$ negatif** (`RF = -0,0917`, `XGB = -0,0787`), lebih buruk daripada sekadar menebak rata-rata `YIELD` latih (`Baseline R2 = -0,0008`).
- Penyebab utamanya adalah kombinasi: (a) 2015 didominasi 93,2% oleh sistem `Hybrid` sehingga model tidak mendapat "keuntungan mudah" dari membedakan `Hybrid` vs `Landrace`; dan (b) fitur yang tersisa pada Skenario A (tanah INEGI resolusi kasar + topografi + cuaca 60 hari pra-tanam) hanya mampu menjelaskan sedikit variansi di dalam kelas `Hybrid` (pada Fold 1, `Hybrid R2` Skenario A adalah `-0,2776` RF dan `-0,2915` XGB).

---

### 4.2 Disparitas Tajam antara *Pooled Overall $R^2$* dan *Within-System $R^2$*

**[FAKTA TERVERIFIKASI]** Dari `metrics_summary.json` (`N = 3.007` Pooled OOF):

| Model & Skenario | Overall $R^2$ ($N=3.007$) | Hybrid $R^2$ ($N=1.750$) | Landrace $R^2$ ($N=1.257$) |
|---|:---:|:---:|:---:|
| Baseline (Train Mean) | -0,0209 | -0,3772 | -3,2257 |
| RF Skenario A (`Env+System`) | 0,5131 | **0,0203** | **0,1101** |
| XGB Skenario A (`Env+System`) | 0,5117 | **0,0271** | **0,0741** |
| RF Skenario B (`Env+System+Cultivar`) | 0,5482 | **0,1041** | **0,1279** |
| XGB Skenario B (`Env+System+Cultivar`) | 0,5497 | **0,1064** | **0,1331** |

**[INFERENSI KRITIS UNTUK NASKAH SKRIPSI]**
- Angka **Overall $R^2 \approx 0{,}51\text{–}0{,}55$** pada Skenario A tidak boleh ditafsirkan bahwa model mampu memprediksi variasi hasil antar-petak hibrida dengan akurat. Sebagian besar varian yang dijelaskan berasal dari **pergeseran rata-rata antar-rezim (`Hybrid` vs `Landrace`)**.
- Di dalam subgrup `Hybrid` saja, Skenario A memiliki $R^2$ hanya **2,0%–2,7%** (RMSE `~1,56 Mg/ha`), sedangkan penambahan `Cultivar` (Skenario B) menaikkan $R^2$ `Hybrid` menjadi **10,4%–10,6%** (karena identitas kultivar komersial membawa sinyal spesifik manajemen/genetik dan rezim hibrida). Namun nilai `0,10` tetap tergolong rendah akibat dikeluarkannya faktor manajemen penentu seperti dosis `NPK`, `Tillage`, `Planting`, dan cuaca in-season (`V7–V24`).

---

### 4.3 Pengulangan Koordinat Spasial Lintas Tahun (*Repeated-Location Clustering*)

**[FAKTA TERVERIFIKASI]** Meskipun kolom `Lat` dan `Long` dikeluarkan dari matriks prediktor $X$, pemeriksaan irisan pasangan koordinat `(Lat, Long)` (yang mengalami *blurring* 2 desimal / ~1,1 km) antara *train* dan *test* pada setiap fold menunjukkan:
- **Fold 1 (2015):** **92 / 424 baris uji (21,70%)** berbagi koordinat `(Lat, Long)` yang sama dengan *train* (50 dari 238 koordinat unik uji pernah terlihat di *train*).
- **Fold 2 (2016):** **200 / 816 baris uji (24,51%)** berbagi koordinat dengan *train* (106 dari 435 koordinat unik uji).
- **Fold 3 (2017):** **369 / 960 baris uji (38,44%)** berbagi koordinat dengan *train* (236 dari 675 koordinat unik uji).
- **Fold 4 (2018):** **599 / 807 baris uji (74,23%)** berbagi koordinat dengan *train* (353 dari 502 koordinat unik uji).

**[INFERENSI]**
- Karena tanah INEGI (`Clay, CEC, SOM, PH`) dan topografi (`Elev, Slope`) bersifat statis per lokasi, pada Fold 4 hampir tiga perempat sampel uji memiliki profil tanah-elevasi yang sudah pernah dilihat model pada tahun-tahun sebelumnya.
- Validasi temporal *expanding window* ini **sah untuk mengevaluasi generalisasi waktu di dalam jejaring hub Chiapas**, namun **bukan bukti validasi spasial (*spatial out-of-region*)** untuk memprediksi lahan baru di luar Chiapas (seperti Sumenep, Madura).

---

## 5. Audit Konsistensi `EXPERIMENT_REPORT.md` & `orchestrator.py` vs Hasil Empiris

**[FAKTA TERVERIFIKASI — DITEMUKAN KONTRADIKSI MAYOR DALAM NARASI LAPORAN]**
Pemeriksaan baris-per-baris terhadap [EXPERIMENT_REPORT.md](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/EXPERIMENT_REPORT.md) dan template generatornya di [orchestrator.py](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/src/orchestrator.py#L178-L323) menemukan beberapa kontradiksi langsung antara narasi teks dan tabel angka empiris di berkas yang sama:

| Lokasi di `EXPERIMENT_REPORT.md` (dan `orchestrator.py`) | Klaim Tertulis dalam Narasi | Fakta Empiris Terverifikasi di `metrics_summary.json` / Tabel Laporan | Tingkat Keparahan |
|---|---|---|---|
| L13–15 (`orchestrator.py` L190–192) | *"Skenario A (Tanpa Cultivar) Mengungguli atau Menyamai Skenario B secara Konsisten... Penambahan Cultivar tidak memberikan perbaikan substansial"* | **Salah arah.** Skenario B **mengalahkan** Skenario A pada Pooled OOF untuk kedua algoritma (RF: `R2 0,5482 vs 0,5131`, `RMSE 1,2930 vs 1,3423`; XGB: `R2 0,5497 vs 0,5117`, `RMSE 1,2909 vs 1,3442`) serta unggul di **seluruh 4 fold** pada metrik $R^2$ dan RMSE. | **KRITIS** (Kesimpulan utama bertolak belakang dengan tabel angka) |
| L100 (`orchestrator.py` L256) | *"menurunkan error MAE sekitar ~28% dan RMSE sekitar ~25%, serta meningkatkan variansi terjelaskan R2 dari negatif menjadi kisaran 0,43–0,45"* | **Angka usang (*hardcoded stale draft*).** Penurunan MAE aktual vs Baseline (`1,6570`) adalah **38,0%–40,2%**, penurunan RMSE vs Baseline (`1,9437`) adalah **30,8%–33,6%**, dan $R^2$ aktual adalah **0,5117–0,5497** (bukan `0,43–0,45`). | **TINGGI** (Salah angka metrik utama) |
| L111 (`orchestrator.py` L267) | *"Random Forest menunjukkan ketahanan (robustness) yang sedikit lebih unggul dalam stabilitas generalisasi temporal lintas fold, menghasilkan R2 yang konsisten..."* | **Tidak sepenuhnya akurat.** Kedua model nyaris imbang (RF lebih baik di Skenario A: `0,5131 vs 0,5117`; **XGB lebih baik di Skenario B**: `0,5497 vs 0,5482`), dan XGB unggul pada $R^2$ di Fold 1 (Skenario A), Fold 3 (A & B), dan Fold 4 (A & B). Selain itu, keduanya menghasilkan $R^2$ negatif pada Fold 1 Skenario A. | **SEDANG** |
| L17 (`orchestrator.py` L194) | *"Pada Fold 1 (Test 2015), sebanyak 72,4% observasi pengujian memiliki kultivar yang belum pernah muncul atau muncul < 5 kali"* | **Benar untuk Fold 1** (`307/424 = 72,41%`), tetapi **tidak menyebutkan** bahwa angka tersebut turun tajam menjadi **16,54% (Fold 2)**, **16,25% (Fold 3)**, dan **15,74% (Fold 4)** seiring bertambahnya data historis latih. | **SEDANG** (Generalisasi selektif dari 1 fold) |

### Catatan Metodologis untuk Keputusan Akhir Skripsi (`Cultivar` Ya/Tidak)
**[INFERENSI]** Kesimpulan bahwa `Cultivar` sebaiknya *tidak* dijadikan fitur inti untuk aplikasi DSS di Sumenep **tetap memiliki argumen transferabilitas domain yang valid** (karena varietas komersial Meksiko tidak ditanam di Madura dan 15,7%–72,4% observasi uji masuk `RARE_OR_UNSEEN`). Namun, **klaim empiris pada dataset Chiapas tidak boleh menyatakan Skenario A mengungguli Skenario B**, melainkan harus jujur melaporkan bahwa:
- Secara statistik OOF di Chiapas, **Skenario B sedikit lebih akurat** ($\Delta R^2 \approx +0{,}035\text{ s/d }+0{,}038$, terutama karena menaikkan $R^2$ subgrup `Hybrid` dari `0,02–0,03` ke `~0,10`),
- **Namun** peningkatan tersebut bergantung pada identitas merek lokal Meksiko yang tidak *transferable* ke Madura dan rentan terhadap pergantian varietas antar-tahun (seperti keruntuhan cakupan 72,4% di 2015).

---

## 6. Rekomendasi Tindak Lanjut

1. **Perbaiki Narasi Evaluasi sebelum Dikutip di Bab IV Skripsi:** Jangan menyalin ringkasan teks `EXPERIMENT_REPORT.md` mentah-mentah karena memuat klaim terbalik (`Skenario A > B`) dan angka usang (`R2 0,43–0,45`); gunakan angka terverifikasi dari `metrics_summary.json` / `metrics_pooled_oof.csv` dan jelaskan perbedaan *Overall $R^2$* vs *Within-System $R^2$*.
2. **Jangan Mengklaim Validasi Lintas Wilayah dari Eksperimen Ini:** Nyatakan secara eksplisit sebagai batasan bahwa *expanding window* pada Chiapas masih mengandung 21,7%–74,2% pengulangan koordinat lokasi antar-tahun, sehingga pengujian ke Sumenep tetap memerlukan validasi eksternal lokal (mengikuti batasan $N=3$ pada `LAPORAN_VERIFIKASI_KRITIS_CHIAPAS.md`).
