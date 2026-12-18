# AUDIT KHUSUS VARIABEL PEMUPUKAN (`Nitrogen`, `Phosphorus`, `Potassium`)
## Dataset: Chiapas Field Data 2012–2018 (`Chiapas_Data.csv`, $N = 4.585$ Observasi)
### Verifikasi Definisi & Satuan Berdasarkan Trevisan et al. (2022), Evaluasi Statistik, dan Implikasi sebagai Input Skenario Prediksi Produktivitas Jagung

---

## 1. Ringkasan Eksekutif & Prinsip Audit

Dokumen ini menyajikan audit khusus non-destruktif terhadap tiga variabel manajemen pemupukan—`Nitrogen`, `Phosphorus`, dan `Potassium`—pada dataset Chiapas dalam proyek skripsi. Seluruh pemeriksaan dilakukan secara *read-only* terhadap berkas CSV utuh [Chiapas_Data.csv](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas_Data.csv) ($4.585$ baris $\times$ $169$ kolom) dan diverifikasi terhadap artikel data pendamping Trevisan et al. (2022), [*Multiyear Maize Management Dataset collected in Chiapas, Mexico*](file:///C:/SKRIPSI/07_Documentation/01_Literature_Review/Multiyear%20Maize%20Management%20Dataset%20collected%20in%20Chiapas%2C%20Mexico.pdf) (*Data in Brief* 40, 107837), serta [DATA_DICTIONARY.md](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/DATA_DICTIONARY.md).

Sesuai mandat audit:
1. Tidak ada dataset, konfigurasi eksperimen, skrip, maupun model yang diubah.
2. Laporan ini memisahkan secara tegas antara **Fakta Dataset & Sumber**, **Hasil Perhitungan Audit**, **Interpretasi & Implikasi Skenario Prediksi**, serta **Rekomendasi**.
3. **Nilai nol (`0`) tidak diasumsikan otomatis sebagai ketiadaan pemupukan**, dan **asosiasi deskriptif dengan `YIELD` tidak disimpulkan sebagai hubungan kausal**.

### Temuan Utama (Ringkas)
1. **Kelengkapan & Tipe Data:** Ketiga kolom terisi $100\%$ ($4.585$ baris valid, `float64`, **0 missing value**, **0 `Inf`**, **0 nilai negatif**).
2. **Satuan Resmi Terverifikasi:** `Nitrogen` = $\text{kg N ha}^{-1}$ (nitrogen elemental), sedangkan `Phosphorus` = $\text{kg P}_2\text{O}_5\text{ ha}^{-1}$ dan `Potassium` = $\text{kg K}_2\text{O ha}^{-1}$ (bentuk oksida, bukan P atau K elemental).
3. **Proporsi Nol & Makna Agronomis:** Nilai `0` berjumlah **$218$ ($4{,}75\%$)** pada `Nitrogen`, **$1.882$ ($41{,}05\%$)** pada `Phosphorus`, dan **$3.025$ ($65{,}98\%$)** pada `Potassium`. Trevisan et al. (2022) menyatakan sebagian besar nilai nol nitrogen berasal dari petani yang **tidak melaporkan aplikasi** atau **menggunakan sumber lain seperti pupuk kandang (*manure*)**. Secara empiris di data, plot `N = 0` justru memiliki median hasil panen sedikit lebih tinggi daripada kelompok `0 < N <= 50` baik pada `Hybrid` maupun `Landrace`.
4. **Anomali Dosis Mikro & Ekor Ekstrem:** Ditemukan nilai positif sangat kecil ($0 < x < 1$) pada `Nitrogen` ($61$ baris), `Phosphorus` ($191$ baris), dan `Potassium` ($337$ baris), serta pecahan desimal halus di atas dosis standar (mis. `46,08`, `30,06`, `156,075`). Di sisi atas, `Nitrogen` mencapai $349{,}00\text{ kg N ha}^{-1}$, `Phosphorus` mencapai $143{,}00\text{ kg P}_2\text{O}_5\text{ ha}^{-1}$, dan `Potassium` mencapai $99{,}996\text{ kg K}_2\text{O ha}^{-1}$.
5. **Implikasi Skenario Prediksi:** `NPK` valid dimasukkan hanya pada **skenario preskriptif / simulasi rencana dosis** (Horizon H2 saat tanam atau H3 setelah pemupukan susulan rampung), dengan syarat menghindari klaim kausalitas murni, menandai ambiguitas nilai `0` dan dosis mikro, serta melakukan konversi satuan yang jelas jika dihubungkan ke aplikasi pengguna di lapangan.

---

## 2. Fakta Dataset & Verifikasi Sumber (Trevisan et al., 2022)

Bagian ini hanya memuat **fakta eksplisit** yang tertulis pada berkas sumber, kamus data, dan publikasi Trevisan et al. (2022).

### 2.1 Identitas Sumber & Kondisi Berkas
- **Sumber CSV utama:** [Chiapas_Data.csv](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas_Data.csv) ($4.585$ baris $\times$ $169$ kolom, terbaca utuh tanpa error parsing).
- **Catatan status berkas Excel:** Pada pemeriksaan saat ini, salinan [Chiapas Field Data 2012-2018.xlsx](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas%20Field%20Data%202012-2018.xlsx) di disk mengalami kerusakan direktori ZIP (`Bad magic number for central directory`, sebagaimana juga tercatat dalam [EXPERIMENT_REPRODUCIBILITY_REPORT.md](file:///C:/SKRIPSI/audit_lanjutan/EXPERIMENT_REPRODUCIBILITY_REPORT.md#L39)), sehingga [Chiapas_Data.csv](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas_Data.csv) digunakan sebagai sumber primer audit ini.
- **Mekanisme pengumpulan data (Trevisan et al., 2022, Bagian 2, hal. 5–6):**
  - Data agronomi dan pengelolaan lahan dicatat oleh penyuluh lapangan (*farm advisors*) melalui kunjungan berkala ke *demonstration modules* dan *extension areas* di Chiapas menggunakan sistem **Bitácora Electrónica MasAgro (BEM)**.
  - Setiap baris merepresentasikan satu kejadian tanam (*crop event*) pada satu petak lahan (umumnya $< 5\text{ ha}$) pada periode tujuh musim tanam (**2012–2018**).
  - Kutipan metode pencatatan pemupukan (hal. 6): *"Farm advisors recorded field management data obtained from farmers that included cultivar planted, tillage practice used, planting date and fertilization dose and timing (dataset contains N, P2O5, K2O dose)."*
  - Data telah melalui penyaringan awal oleh penulis paper untuk menghapus titik di luar batas wilayah, observasi dengan nilai kosong pada variabel yang digunakan, dan sebagian nilai ekstrem (*"the observations with missing data for the variables used, and some extreme values"*, hal. 6).

### 2.2 Verifikasi Definisi, Satuan, dan Keterangan Nilai Nol dari Sumber

| Nama Kolom (CSV & Legend) | Nama di Paper (Tabel 1) | Definisi Sumber (`Legend` / Paper Tabel 1) | Satuan Sumber Terverifikasi | Catatan Kimia / Satuan |
|---|---|---|---|---|
| `Nitrogen` | `Nitrogen` | *Nitrogen added as fertilizer* | **`kg N ha-1`** ($\text{kg N/ha}$) | Unsur Nitrogen elemental ($\text{N}$). |
| `Phosphorus` | `Phosphorus` | *Phosphorus added as fertilizer* | **`kg P2O5 ha-1`** ($\text{kg P}_2\text{O}_5\text{/ha}$) | Bentuk oksida fosfat ($\text{P}_2\text{O}_5$), bukan elemental P ($\text{P} \approx 0{,}436 \times \text{P}_2\text{O}_5$). |
| `Potassium` | `Potassium` | *Potassium added as fertilizer* | **`kg K2O ha-1`** ($\text{kg K}_2\text{O/ha}$) | Bentuk oksida kalium ($\text{K}_2\text{O}$), bukan elemental K ($\text{K} \approx 0{,}830 \times \text{K}_2\text{O}$). |

**Fakta penting dari narasi paper (Trevisan et al., 2022, Bagian 1, hal. 3):**
1. *"More than 25% of farmers did not use phosphorus fertilizer, while more than 50% did not use potassium fertilizer (Table 2)."*
2. *"The average nitrogen rate was 110 kg N ha−1, with some farmers applying up to triple this amount."*
3. **Pernyataan kunci mengenai nilai nol:** *"Most zero nitrogen rates were attributed to farmers not reporting the application or applying nitrogen from other sources such as manure."*
4. **Informasi yang TIDAK tersedia pada tabel publik:** Meskipun penyuluh mencatat *timing* pemupukan di BEM (hal. 6), tabel dataset publik hanya berisi **3 kolom dosis total per musim** (`Nitrogen`, `Phosphorus`, `Potassium`). Waktu aplikasi (*basal* vs *top-dressing*), jenis produk/merek pupuk, dan penggunaan pupuk organik/kandang tidak disertakan sebagai kolom dalam dataset.

---

## 3. Hasil Perhitungan Audit pada `Chiapas_Data.csv`

Seluruh angka pada bagian ini merupakan **hasil komputasi langsung** dari $4.585$ baris [Chiapas_Data.csv](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas_Data.csv).

### 3.1 Jumlah Data, Kelengkapan, Missing Value, dan Nilai Nol

| Metrik Pemeriksaan | `Nitrogen` ($\text{kg N/ha}$) | `Phosphorus` ($\text{kg P}_2\text{O}_5\text{/ha}$) | `Potassium` ($\text{kg K}_2\text{O/ha}$) |
|---|---:|---:|---:|
| **Jumlah Observasi Total ($N$)** | 4.585 | 4.585 | 4.585 |
| **Tipe Data Terbaca (`pandas`)** | `float64` | `float64` | `float64` |
| **Missing Value (`NaN` / Kosong / Spasi)** | 0 (0,00%) | 0 (0,00%) | 0 (0,00%) |
| **Nilai Non-Numerik / `Inf` / `-Inf`** | 0 | 0 | 0 |
| **Nilai Negatif ($< 0$)** | 0 (0,00%) | 0 (0,00%) | 0 (0,00%) |
| **Jumlah Nilai Nol ($= 0$)** | **218 (4,75%)** | **1.882 (41,05%)** | **3.025 (65,98%)** |
| **Jumlah Nilai Positif ($> 0$)** | **4.367 (95,25%)** | **2.703 (58,95%)** | **1.560 (34,02%)** |
| **Jumlah Nilai Unik** | 858 | 264 | 151 |
| **Jumlah Nilai Pecahan Non-Bulat (`x % 1 != 0`)** | 1.618 (35,29%) | 784 (17,10%) | 592 (12,91%) |

#### Pola Ko-okurensi Nilai Nol Lintas Ketiga Variabel ($N = 4.585$)
| Kombinasi (`N`, `P`, `K`) | Jumlah Baris | Persentase (%) | Deskripsi Pola Tercatat |
|---|---:|---:|---|
| `N > 0, P = 0, K = 0` | 1.598 | 34,85% | Hanya tercatat dosis N (pola paling dominan). |
| `N > 0, P > 0, K > 0` | 1.480 | 32,28% | Tercatat dosis lengkap N, P, dan K. |
| `N > 0, P > 0, K = 0` | 1.216 | 26,52% | Tercatat dosis N dan P, tanpa K tercatat. |
| `N = 0, P = 0, K = 0` | 208 | 4,54% | Ketiganya bernilai 0 (`Landrace`: 159; `Hybrid`: 49). |
| `N > 0, P = 0, K > 0` | 73 | 1,59% | Tercatat N dan K, tanpa P tercatat. |
| `N = 0, P > 0, K > 0` | 4 | 0,09% | P dan K tercatat $> 0$ sementara N = 0. |
| `N = 0, P = 0, K > 0` | 3 | 0,07% | Hanya K tercatat $> 0$ sementara N = 0, P = 0. |
| `N = 0, P > 0, K = 0` | 3 | 0,07% | Hanya P tercatat $> 0$ sementara N = 0, K = 0. |

### 3.2 Statistik Deskriptif Lengkap & Rekonsiliasi terhadap Tabel 2 Paper

#### A. Statistik Keseluruhan Populasi ($N = 4.585$) vs Tabel 2 Trevisan et al. (2022)

| Statistik | `Nitrogen` (CSV) | `Nitrogen` (Paper T2) | `Phosphorus` (CSV) | `Phosphorus` (Paper T2) | `Potassium` (CSV) | `Potassium` (Paper T2) |
|---|---:|---:|---:|---:|---:|---:|
| **Minimum ($P_0$)** | 0,0000 | 0 | 0,0000 | 0 | 0,0000 | 0 |
| **$P_1$** | 0,0000 | — | 0,0000 | — | 0,0000 | — |
| **$P_5$** | 0,2435 | — | 0,0000 | — | 0,0000 | — |
| **$P_{10}$** | 21,2080 | — | 0,0000 | — | 0,0000 | — |
| **Kuartil 1 ($P_{25}$)** | 64,0000 | 64 | 0,0000 | 0 | 0,0000 | 0 |
| **Median ($P_{50}$)** | **110,0000** | 110 | **23,0000** | 23 | **0,0000** | 0 |
| **Kuartil 3 ($P_{75}$)** | 156,0000 | 156 | 46,0000 | 46 | **12,5000** | 12 |
| **$P_{90}$** | 188,0000 | — | 58,9720 | — | 30,0000 | — |
| **$P_{95}$** | 215,8229 | — | 69,0000 | — | 60,0000 | — |
| **$P_{99}$** | 276,0000 | — | 92,1600 | — | 60,1216 | — |
| **Maksimum ($P_{100}$)** | 349,0000 | 349 | 143,0000 | 143 | **99,9960** | 100 |
| **Mean** | **109,7434** | 109 | **23,8812** | 23 | **9,2967** | 9 |
| **Standar Deviasi ($s$, `ddof=1`)** | **64,1255** | 64 | **26,7150** | 26 | **17,7408** | 17 |
| **Standar Deviasi ($\sigma$, `ddof=0`)** | 64,1185 | — | 26,7121 | — | 17,7388 | — |
| **IQR ($Q_3 - Q_1$)** | 92,0000 | 92 | 46,0000 | 46 | 12,5000 | 12 |
| **Koefisien Variasi (CV)** | 58,43% | — | 111,87% | — | 190,83% | — |
| **Kemencengan (*Skewness*)** | +0,2538 | — | +0,9337 | — | +1,9825 | — |
| **Kurtosis Berlebih (*Excess Kurtosis*)** | -0,1779 | — | +0,5140 | — | +3,5195 | — |

> **Temuan Rekonsiliasi Paper vs CSV:** Seluruh nilai dasar konsisten dengan Tabel 2 Trevisan et al. (2022), dengan perbedaan murni akibat **pembulatan/pemotongan desimal (*truncation*)** di Tabel 2 paper (Mean tercetak sebagai bilangan bulat terpotong ke bawah: `109` vs `109,7434`; `23` vs `23,8812`; `9` vs `9,2967`; SD tercetak `64`, `26`, `17`; $P_{75}$ Potassium `12` vs `12,5000`; $P_{100}$ Potassium `100` vs `99,9960`). Di teks narasi hal. 3, penulis sendiri membulatkan rata-rata Nitrogen menjadi `110 kg N ha−1`.

#### B. Statistik Sub-Populasi Positif ($> 0$ saja, mengisolasi dosis non-nol)

Karena `Phosphorus` ($41{,}05\%$ nol) dan `Potassium` ($65{,}98\%$ nol) sangat tertekan oleh nilai nol, statistik pada subset $> 0$ menunjukkan besaran dosis ketika pupuk tersebut benar-benar tercatat diaplikasikan:

| Variabel (Subset $> 0$) | $n$ ($>0$) | Min ($>0$) | $P_5$ | $Q_1$ | Median | $Q_3$ | $P_{95}$ | Max | Mean | SD (`ddof=1`) |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| `Nitrogen` | 4.367 | 0,1147 | 20,5000 | 69,0000 | 115,0000 | 156,0000 | 217,4040 | 349,0000 | 115,2218 | 60,7127 |
| `Phosphorus` | 2.703 | 0,0800 | 0,4600 | 23,0000 | 46,0000 | 46,0000 | 73,6000 | 143,0000 | 40,5088 | 23,1728 |
| `Potassium` | 1.560 | 0,0150 | 0,1000 | 8,5000 | 30,0000 | 30,0000 | 60,0000 | 99,9960 | 27,3239 | 20,7976 |

### 3.3 Profil Distribusi, Granularitas Dosis, Subgrup Sistem, dan Tahun

#### A. Distribusi Interval (*Histogram Bins*)
- **`Nitrogen` ($\text{kg N/ha}$):** `= 0`: 218 (`4,75%`) | `(0, 5]`: 114 (`2,49%`) | `(5, 50]`: 597 (`13,02%`) | `(50, 100]`: 1.126 (`24,56%`) | `(100, 150]`: 1.184 (`25,82%`) | `(150, 200]`: 988 (`21,55%`) | `(200, 250]`: 265 (`5,78%`) | `(250, 300]`: 68 (`1,48%`) | `(300, 350]`: 25 (`0,55%`). Distribusi relatif mendekati simetris-ringan ($\gamma_1 = +0{,}2538$), terkonsentrasi pada rentang $50\text{–}200\text{ kg N/ha}$ ($71{,}93\%$ dari total data).
- **`Phosphorus` ($\text{kg P}_2\text{O}_5\text{/ha}$):** `= 0`: 1.882 (`41,05%`) | `(0, 5]`: 220 (`4,80%`) | `(5, 25]`: 696 (`15,18%`) | `(25, 50]`: 1.272 (`27,74%`) | `(50, 75]`: 383 (`8,35%`) | `(75, 100]`: 92 (`2,01%`) | `(100, 150]`: 40 (`0,87%`). Distribusi **bimodal/berpuncak ganda**: massa besar di `0` ($41{,}05\%$) dan lonjakan tajam di sekitar `23` dan `46 kg P2O5/ha`.
- **`Potassium` ($\text{kg K}_2\text{O/ha}$):** `= 0`: 3.025 (`65,98%`) | `(0, 5]`: 373 (`8,14%`) | `(5, 20]`: 130 (`2,84%`) | `(20, 40]`: 769 (`16,77%`) | `(40, 60]`: 231 (`5,04%`) | `(60, 80]`: 37 (`0,81%`) | `(80, 100]`: 20 (`0,44%`). Distribusi **sangat miring kanan dan *zero-inflated*** ($\gamma_1 = +1{,}9825, \gamma_2 = +3{,}5195$).

#### B. Nilai Modus & Penumpukan pada Kelipatan Dosis Pupuk Standar
Pemeriksaan frekuensi nilai eksak menunjukkan akumulasi kuat pada kelipatan kandungan hara pupuk komersial umum (seperti Urea 46% N, DAP 18-46-0, dan KCl 60% $\text{K}_2\text{O}$):
- **`Nitrogen` (5 teratas selain 0):** `156,0` (314 baris / `6,85%`), `92,0` (248 / `5,41%`), `115,0` (157 / `3,42%`), `69,0` (145 / `3,16%`), `46,0` (141 / `3,08%`), `138,0` (109 / `2,38%`).
- **`Phosphorus` (5 teratas):** `0,0` (1.882 / `41,05%`), `46,0` (934 / `20,37%`), `23,0` (473 / `10,32%`), `69,0` (283 / `6,17%`), `92,0` (72 / `1,57%`).
- **`Potassium` (5 teratas):** `0,0` (3.025 / `65,98%`), `30,0` (630 / `13,74%`), `60,0` (195 / `4,25%`), `0,1` (78 / `1,70%`), `0,06` (58 / `1,26%`).
- **Kombinasi tuple `(N, P, K)` paling sering:** `(156, 46, 30)` = 259 baris; `(92, 0, 0)` = 233 baris; `(0, 0, 0)` = 208 baris; `(115, 0, 0)` = 155 baris; `(46, 0, 0)` = 136 baris; `(69, 0, 0)` = 116 baris; `(138, 0, 0)` = 103 baris.

#### C. Perbandingan Menurut Sistem Budidaya (`System`)
| Sistem ($N$) | Variabel | Nol ($n$, %) | Min | $Q_1$ | Median | $Q_3$ | Max | Mean | SD |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|
| **`Hybrid`** ($3.034$; 66,17%) | `Nitrogen` | 58 (1,91%) | 0,00 | 87,43 | 133,19 | 163,73 | 349,00 | 128,39 | 62,05 |
| | `Phosphorus` | 958 (31,58%) | 0,00 | 0,00 | 25,50 | 46,00 | 138,00 | 29,67 | 26,92 |
| | `Potassium` | 1.728 (56,95%) | 0,00 | 0,00 | 0,00 | 30,00 | 100,00 | 13,06 | 19,82 |
| **`Landrace`** ($1.551$; 33,83%) | `Nitrogen` | 160 (10,32%) | 0,00 | 33,25 | 69,00 | 105,55 | 322,00 | 73,27 | 51,15 |
| | `Phosphorus` | 924 (59,57%) | 0,00 | 0,00 | 0,00 | 23,00 | 143,00 | 12,55 | 22,33 |
| | `Potassium` | 1.297 (83,62%) | 0,00 | 0,00 | 0,00 | 0,00 | 96,90 | 1,93 | 8,97 |

#### D. Perbandingan Menurut Tahun Tanam (`Year`, 2012–2018)
| Tahun ($N$) | % Hybrid | `N` Nol (%) | `N` Mean (Med) | `P` Nol (%) | `P` Mean (Med) | `K` Nol (%) | `K` Mean (Med) |
|---|---:|---:|---:|---:|---:|---:|---:|
| **2012** (723) | 86,7% | 2,90% | 134,08 (133,2) | 37,34% | 26,02 (23,0) | 75,10% | 6,16 (0,0) |
| **2013** (479) | 99,4% | 3,76% | 100,54 (103,0) | 41,96% | 26,86 (23,0) | 64,93% | 10,30 (0,0) |
| **2014** (376) | 48,1% | 2,93% | 102,58 (100,2) | 40,16% | 23,62 (23,0) | 64,10% | 5,36 (0,0) |
| **2015** (424) | **93,2%** | 5,90% | **145,19 (156,0)** | **11,56%** | **44,08 (46,0)** | **20,28%** | **30,57 (30,0)** |
| **2016** (816) | 45,3% | 4,29% | 98,71 (92,0) | 56,13% | 15,91 (0,0) | 79,04% | 5,45 (0,0) |
| **2017** (960) | 58,5% | 6,04% | 101,11 (96,0) | 45,31% | 20,64 (0,3) | 66,56% | 8,14 (0,0) |
| **2018** (807) | 52,4% | 6,20% | 99,54 (92,0) | 39,41% | 21,62 (23,0) | 69,39% | 7,44 (0,0) |

> **Pergeseran Temporal Tajam pada 2015:** Tahun 2015 (yang juga merupakan *test fold* pada Fold 1 validasi temporal) menunjukkan lonjakan besar adopsi P dan K (proporsi nol K turun ke `20,28%` vs `64–79%` pada tahun lain; median K menjadi `30,0` vs `0,0` pada seluruh tahun lain), sejalan dengan komposisi sampel yang didominasi `Hybrid` (`93,2%`).

### 3.4 Nilai Ekstrem (Sisi Atas dan Sisi Bawah)

#### A. Nilai Ekstrem Sisi Atas (Outlier Statistik)
| Variabel | Batas Tukey $Q_3 + 1{,}5\times\text{IQR}$ | Jumlah $> 1{,}5\times\text{IQR}$ | Batas Tukey $Q_3 + 3{,}0\times\text{IQR}$ | Jumlah $> 3{,}0\times\text{IQR}$ | Batas $Z > 3$ ($\bar{x}+3s$) | Jumlah $Z > 3$ | Batas Tukey Subset $> 0$ ($Q_3+1{,}5\cdot\text{IQR}$) |
|---|---:|---:|---:|---:|---:|---:|---|
| `Nitrogen` | 294,00 | 28 (0,61%) | 432,00 | 0 (0,00%) | 302,12 | 25 (0,55%) | 286,50 (`29` baris) |
| `Phosphorus` | 115,00 | 19 (0,41%) | 184,00 | 0 (0,00%) | 104,03 | 40 (0,87%) | 80,50 (`123` baris) |
| `Potassium` | 31,25* | 320 (6,98%)* | 50,00* | 268 (5,85%)* | 62,52 | 36 (0,79%) | 62,25 (`36` baris) |

*\*Catatan metode:* Pada `Potassium`, pagar Tukey global (`31,25` dan `50,00`) tertekan oleh *zero-inflation* (`Q1 = 0`, `Q3 = 12,50`) sehingga menandai dosis standar `60 kg K2O/ha` (195 baris) sebagai outlier. Pada subset positif (`> 0`), batas Tukey (`62,25`) selaras dengan batas $Z > 3$ (`62,52`), menghasilkan `36` baris di atas `62,5 kg K2O/ha` (dan `57` baris di atas `60 kg K2O/ha`).

Contoh observasi tertinggi per variabel:
- **`Nitrogen` tertinggi:** `Field_ID 2268` (`349,00 kg N/ha`, 2016, `Hybrid` `P4082W`, `P=69, K=0, YIELD=5,80`); `Field_ID 2160` (`335,00`, 2016, `Hybrid`, `YIELD=5,00`); `Field_ID 654` (`324,6875`, 2012, `Hybrid`, `YIELD=4,00`); serta 5 baris bernilai `322,00` termasuk 1 baris `Landrace` (`Field_ID 3422`, 2017, `CRIOLLO TUXPENO`, `P=0, K=0, YIELD=3,50`). Total `N > 250`: `93` baris (`89 Hybrid`, `4 Landrace`).
- **`Phosphorus` tertinggi:** `Field_ID 4514` (`143,00 kg P2O5/ha`, 2018, `Landrace` `CRIOLLO`, `N=87, K=51, YIELD=0,85`); `Field_ID 2684` (`138,60`, 2016, `Landrace`, `N=259,65, K=94,05, YIELD=3,50`); `Field_ID 1268` (`138,30`, 2014, `Landrace`); serta 7 baris bernilai `138,00` (kelipatan 3 $\times$ 46). Dari 19 baris `P > 115`, **8 baris berasal dari sistem `Landrace`**.
- **`Potassium` tertinggi:** `Field_ID 1524` (`99,996 kg K2O/ha`, 2014, `Hybrid`, `N=180,9624, P=48,0056, YIELD=1,30`); 3 baris bernilai `99,60` (`Field_ID 1506, 1508, 1512`, 2014, `Hybrid` `SULTAN`, `N=99,68, P=47,84`); `Field_ID 2956` (`96,90`, 2017, `Landrace`). Dari 57 baris `K > 60`, `50` adalah `Hybrid` dan `7` adalah `Landrace`.

#### B. Nilai Positif Sangat Kecil (Sisi Bawah Non-Nol)
| Variabel | $0 < x < 5$ ($n$, %) | $0 < x < 1$ ($n$, %) | Nilai Positif Terkecil | Contoh Nilai Berulang di $(0, 1)$ |
|---|---:|---:|---:|---|
| `Nitrogen` | 114 (2,49%) | 61 (1,33%) | `0,1147` (`Field_ID 1071`) | `0,36`, `0,40`, `0,92`, `0,3441` |
| `Phosphorus` | 220 (4,80%) | 191 (4,17%) | `0,0800` | `0,30` (42x), `0,08` (26x), `0,60` (23x), `0,16` (21x), `0,46` (14x), `0,24` (13x) |
| `Potassium` | 373 (8,14%) | 337 (7,35%) | `0,0150` | `0,10` (78x), `0,06` (58x), `0,20` (41x), `0,12` (40x), `0,30` (21x) |

### 3.5 Pemeriksaan Kemungkinan Inkonsistensi Data

Pemeriksaan komputasional mengidentifikasi lima kategori potensi inkonsistensi atau kejanggalan pencatatan:
1. **Dosis Mikro ($0 < x < 1\text{ kg/ha}$) & Residu Desimal Halus pada Dosis Standar:**
   - Ratusan baris memiliki nilai di bawah $1\text{ kg/ha}$ (terutama pada K sebanyak `337` baris dan P sebanyak `191` baris), serta nilai gabungan seperti `P = 46,08` (30 baris), `K = 30,06` (20 baris), `N = 156,075` (31 baris), `N = 156,1147` (13 baris).
   - Sebagai contoh pada baris `0 < K < 1` ($n=337$), rata-rata `Nitrogen` tercatat `99,68 kg/ha` dan rata-rata `Phosphorus` `19,56 kg/ha` (mis. `Field_ID 49`: `N=147,24; P=23,17; K=0,13`). Pola ini konsisten secara aritmetis dengan penambahan suplemen pupuk cair/daun (*foliar*) berdosis kecil di atas pupuk granul dasar, **atau** kesalahan satuan/pembagi luas lahan (*plot area*) saat pencatatan BEM. *Sumber CSV tidak mencatat jenis produk atau metode aplikasi untuk memastikan mana yang terjadi.*
2. **Kombinasi `N = 0` dengan `P > 0` atau `K > 0` ($10$ baris / $0{,}22\%$):**
   - Terdapat 3 baris (`Field_ID 1014, 1015, 1050`, 2013, `Hybrid`) dengan `N=0, P=46, K=0`; 2 baris (`Field_ID 4134, 4135`, 2018, `Hybrid`) dengan `N=0, P=0, K=60`; 1 baris (`Field_ID 4488`, 2018, `Hybrid`) dengan `N=0, P=46, K=60`; dan 4 baris lain dengan nilai kecil (`< 1` atau `K=12`).
   - Pola `N=0, P=46` sah apabila petani menggunakan pupuk fosfat murni (seperti Triple Superphosphate / `0-46-0`) tanpa pupuk N, **atau** terjadi kelalaian pelaporan pupuk N (atau pemakaian DAP `18-46-0` di mana N tidak tercatat).
3. **Dosis Kimia Ekstrem Tinggi pada Sistem `Landrace`:**
   - Meskipun `Landrace` umumnya berinput rendah, terdapat 4 baris `Landrace` dengan `N > 250` (hingga `322,00 kg N/ha` pada `Field_ID 3422`, tanpa P dan K), serta 8 baris `Landrace` dengan `P > 115` (hingga `143,00 kg P2O5/ha` pada `Field_ID 4514` dengan `YIELD = 0,85 Mg/ha`). Hal ini bisa mencerminkan plot uji modul demonstrasi berinput tinggi pada varietas lokal, kesalahan satuan luas petak saat entri, atau ketidaksinkronan dosis dengan potensi genetik lokal.
4. **Ketiadaan Informasi Organik / *Non-Reporting* pada Nilai `0`:**
   - Pemeriksaan deskriptif `YIELD` pada `N = 0` vs `0 < N <= 50` memperlihatkan gejala inkonsistensi makna numerik nol:
     - Pada **`Hybrid`:** kelompok `N = 0` ($n=58$) mencatat rata-rata `YIELD = 3,113 Mg/ha` (**median `2,88`**, maks `7,00`), sedangkan kelompok `0 < N <= 50` ($n=311$) mencatat rata-rata `3,057 Mg/ha` (**median `2,70`**, maks `9,70`).
     - Pada **`Landrace`:** kelompok `N = 0` ($n=160$) mencatat rata-rata `YIELD = 1,701 Mg/ha` (**median `1,65`**, maks `5,80`), sedangkan kelompok `0 < N <= 50` ($n=400$) mencatat rata-rata `1,575 Mg/ha` (**median `1,20`**, maks `4,70`).
   - Fakta ini sejalan langsung dengan penjelasan Trevisan et al. (2022, hal. 3) bahwa nilai `N = 0` sering kali bukan berarti tanaman tidak menerima hara, melainkan **pemupukan tidak dilaporkan atau menggunakan pupuk kandang**.
5. **Keterkaitan Multikolinearitas & Konfounding Deskriptif (Bukan Kausal):**
   - Korelasi antar-variabel (Pearson $r$ / Spearman $\rho$):
     - `Nitrogen` $\leftrightarrow$ `Phosphorus`: $r = +0{,}3905$, $\rho = +0{,}4041$.
     - `Phosphorus` $\leftrightarrow$ `Potassium`: $r = +0{,}3966$, $\rho = +0{,}4784$.
     - `Nitrogen` $\leftrightarrow$ `Potassium`: $r = +0{,}2513$, $\rho = +0{,}2495$.
   - Korelasi bivariat mentah dengan `YIELD` dan variabel lingkungan (hanya ukuran asosiasi kovariansi, **bukan efek kausal**):
     - `Nitrogen` $\leftrightarrow$ `YIELD`: $r = +0{,}5081$, $\rho = +0{,}5218$ (juga berkorelasi dengan `Elev` $\rho = -0{,}2919$, `Slope` $\rho = -0{,}3147$, `Planting` $\rho = +0{,}3266$).
     - `Phosphorus` $\leftrightarrow$ `YIELD`: $r = +0{,}3420$, $\rho = +0{,}3652$ (`Elev` $\rho = -0{,}2020$, `Slope` $\rho = -0{,}2893$).
     - `Potassium` $\leftrightarrow$ `YIELD`: $r = +0{,}2978$, $\rho = +0{,}3040$ (`Elev` $\rho = -0{,}1639$, `Slope` $\rho = -0{,}2173$).
   - Dalam subkelompok `System` (sebagaimana terdokumentasi di [EDA_02_AGRONOMY_SOIL_TOPOGRAPHY.md](file:///C:/SKRIPSI/03_Exploration/Dataset_03_Chiapas/Output/EDA_02_AGRONOMY_SOIL_TOPOGRAPHY.md#L184-L188)), korelasi Spearman terhadap `YIELD` melemah signifikan (`Nitrogen`: $+0{,}338$ di Hybrid, $+0{,}316$ di Landrace; `Phosphorus`: $+0{,}216$ di Hybrid, $+0{,}094$ di Landrace; `Potassium`: $+0{,}156$ di Hybrid, $+0{,}130$ di Landrace), yang membuktikan bahwa sebagian besar asosiasi global NPK dengan `YIELD` tercampur (*confounded*) oleh rezim `Hybrid` vs `Landrace` dan kondisi biofisik lokasi.

---

## 4. Interpretasi & Implikasi terhadap Penggunaan NPK sebagai Input Skenario Prediksi Produktivitas Jagung

Bagian ini merupakan **inferensi metodologis** atas temuan Bagian 2 dan Bagian 3, khususnya dalam konteks desain pemodelan skripsi saat ini ([exp_cultivar_comparison](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/configs/experiment_config.json) dan [FEATURE_ELIGIBILITY_MATRIX.md](file:///C:/SKRIPSI/audit_lanjutan/FEATURE_ELIGIBILITY_MATRIX.md)).

### 4.1 Posisi NPK Saat Ini vs Skenario Prediksi Berbasis Input
Pada eksperimen yang sudah berjalan ([experiment_config.json](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/configs/experiment_config.json#L35-L46)), `Nitrogen`, `Phosphorus`, dan `Potassium` dikecualikan secara ketat (`strictly_excluded`) untuk menjaga agar model bebas dari *ex-post management leakage*. Namun, jika penelitian ingin menguji atau membangun **skenario prediksi produktivitas jagung di mana pengguna (petani/pengelola DSS) memasukkan rencana dosis NPK** (*prescriptive / scenario-based prediction*), audit ini mengidentifikasi enam implikasi kritis:

1. **Kelayakan Temporal Bersyarat (*Conditionality on Horizon & Decision Framing*):**
   - Dalam dataset Chiapas, nilai NPK adalah **total kumulatif semusim** tanpa pemisahan pupuk dasar vs susulan (susulan N lazimnya diberikan pada fase vegetatif V4–V8 bergantung kondisi hujan dan vigor tanaman).
   - Oleh karena itu, memasukkan NPK dari dataset historis ke model prediksi **hanya sah** jika:
     - **(a) Skenario Preskriptif (*What-If / Decision Input*):** Model diposisikan untuk mengevaluasi skenario rencana dosis pupuk pada saat tanam (Horizon H2), dengan catatan eksplisit bahwa data latih historis mencerminkan realisasi total musim dan bukan rencana awal murni; **atau**
     - **(b) Prediksi In-Season (Horizon H3+):** Prediksi dilakukan setelah fase pemupukan susulan selesai.
   - Sebaliknya, pada peramalan pasif pra-tanam murni (Horizon H1 tanpa keputusan manajemen), NPK tetap tidak tersedia secara faktual.

2. **Bahaya Ambiguitas Nilai Nol (`0`) dalam Simulasi Skenario:**
   - Karena nilai `0` pada `Nitrogen` ($4{,}75\%$)—dan berpotensi pada `Phosphorus` ($41{,}05\%$) maupun `Potassium` ($65{,}98\%$)—mencakup **kasus tidak melapor dan pemakaian pupuk kandang**, maka `Nitrogen = 0` di dalam data latih **tidak murni merepresentasikan nol asupan hara**.
   - **Implikasi pada skenario:** Jika pengguna di sistem memasukkan skenario "tanpa pemupukan (`0 kg N/ha`)", prediksi model dapat bias ke atas karena model belajar dari plot `N = 0` di Chiapas yang sebenarnya dipupuk kandang atau tidak tercatat dosis kimianya (terbukti `YIELD` `N = 0` bisa mencapai `7,00 Mg/ha` pada Hybrid dan mediannya lebih tinggi dari `0 < N <= 50`).

3. **Larangan Menafsirkan Perubahan Input NPK pada Model ML sebagai Efek Kausal (Risiko *Spurious Counterfactual*):**
   - Model *machine learning* standar (seperti `RandomForestRegressor` atau `XGBRegressor`) yang dilatih pada data observasional mempelajari **korelasi kondisional** $E[Y \mid X]$, bukan respon kausal $E[Y \mid \text{do}(N, P, K)]$.
   - Karena di Chiapas dosis NPK berkorelasi dengan kualitas lahan (`Elev`, `Slope`), pemilihan benih (`System`, `Cultivar`), waktu tanam (`Planting`), serta intensitas pendampingan penyuluh (*modules* vs *extension areas*), menaikkan nilai `Nitrogen` atau `Phosphorus` pada simulasi skenario berisiko mengambil "kredit" dari faktor tak terukur (*unobserved confounding*).
   - Selain itu, dosis mikro `(0, 1)` pada `Phosphorus` dan `Potassium` banyak berpasangan dengan plot `Hybrid` ber-Nitrogen tinggi, sehingga model pohon keputusan dapat mengira penambahan sangat kecil seperti `0,1 kg K2O/ha` seolah-olah berhubungan dengan lonjakan produktivitas padahal itu hanyalah penanda *foliar/hybrid management*.

4. **Ketidakcocokan Satuan Kimia vs Dosis Pupuk Lapangan Pengguna:**
   - Dataset memakai satuan unsur/oksida murni: `kg N/ha`, `kg P2O5/ha`, `kg K2O/ha`.
   - Pengguna awam atau peternak/petani di lapangan umumnya mengetahui takaran dalam **kg pupuk komersial per hektare** (mis. Urea 46% N, SP-36 36% $\text{P}_2\text{O}_5$, KCl 60% $\text{K}_2\text{O}$, atau NPK majemuk 15-15-15 / 16-16-16), bukan kg $\text{P}_2\text{O}_5$ atau $\text{K}_2\text{O}$. Kesalahan memasukkan bobot pupuk komersial langsung sebagai nilai fitur (mis. memasukkan 200 kg Urea sebagai `Nitrogen = 200` alih-alih `92 kg N/ha`) akan menggeser prediksi jauh melampaui realitas.

5. **Implikasi terhadap Algoritma & Prapemrosesan:**
   - Pada model berbasis pohon (`RandomForest`, `XGBoost`), ketidaknormalan dan *zero-inflation* ekstrem pada `Phosphorus` (`41,05%` nol) dan `Potassium` (`65,98%` nol) tidak melanggar asumsi parametrik dan tidak memerlukan penskalaan fitur (*scaling*).
   - Namun, jika suatu saat digunakan model parametrik linier/berbasis jarak (*Ridge*, *SVR*, *MLP*, *TabPFN* dalam konteks tertentu), *zero-inflation* + kemencengan tinggi (`K` skew `+1,98`) dan dosis mikro `(0, 1)` akan sangat sensitif terhadap transformasi skala.
   - Karena $0\%$ missing value pada Chiapas, imputasi numerik (`SimpleImputer(strategy="median")`) tidak mengubah nilai data latih, tetapi tetap harus didefinisikan di dalam `Pipeline` bila inferensi skenario diizinkan menerima input parsial (dengan catatan: membiarkan `K` kosong tidak sama dengan mengimputasi ke median `0` jika konteksnya berbeda).

6. **Batas Generalisasi Lintas Wilayah (Chiapas $\rightarrow$ Konteks Target Skripsi di Indonesia/Sumenep):**
   - Respons tanaman jagung terhadap tambahan N, P, dan K sangat bergantung pada **status hara tanah awal aktual**, kapasitas tukar kation, pH, ketersediaan air tanah, dan tipe iklim (Chiapas tropis basah-pegunungan vs iklim kering/tanah berkapur di Madura). Dataset Chiapas **tidak memuat variabel kandungan P-tersedia dan K-tersedia tanah awal**. Oleh sebab itu, skenario NPK dari model Chiapas hanya dapat diposisikan sebagai **indikator ilustratif atau pendekatan awal (*proxy*)**, bukan kalkulator rekomendasi pemupukan presisi lokal tanpa kalibrasi agronomi setempat.

---

## 5. Rekomendasi

Rekomendasi berikut disusun secara bertahap tanpa mengubah artefak eksperimen yang sudah ada:

1. **Pertahankan Eksperimen Baseline Tanpa NPK (`exp_cultivar_comparison`) sebagai Acuan Bebas Leakage:**
   - Jangan mengubah atau menimpa konfigurasi/hasil [exp_cultivar_comparison](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/). Eksperimen tersebut tetap valid sebagai baseline skenario tanpa input manajemen pascatanam.
2. **Jika Menguji Skenario Input NPK, Pisahkan dalam Eksperimen Komparatif Tersendiri:**
   - Rancang eksperimen terpisah (mis. *Baseline Env+System* vs *Prescriptive Scenario Env+System+NPK*) dengan protokol validasi *expanding window* yang sama (`Year` 2015–2018), serta laporkan evaluasi **baik secara *Overall* maupun *Within-System* (`Hybrid` dan `Landrace`)** agar peningkatan akurasi akibat pemisahan rezim tidak disalahartikan.
3. **Tangani Ambiguitas Nol & Dosis Mikro secara Eksplisit dalam Dokumentasi & Uji Sensitivitas:**
   - Jangan menafsirkan `N = 0` sebagai "tanpa hara/pemupukan". Dalam penulisan skripsi, kutip secara eksplisit penjelasan Trevisan et al. (2022) bahwa nol nitrogen umumnya berasal dari *non-reporting* atau aplikasi sumber lain seperti pupuk kandang.
   - Lakukan uji sensitivitas (mis. membandingkan performa atau stabilitas kurva respons saat dosis mikro $0 < x < 1$ dipertahankan apa adanya vs dianalisis dampaknya pada *partial dependence*), **tanpa mengubah file CSV mentah**.
4. **Terapkan Pagar Konversi Satuan & Batas Rentang Input pada Antarmuka Skenario (Jika Dibangun Sistem):**
   - Jika DSS menyediakan input skenario pemupukan bagi pengguna, wajibkan konversi eksplisit dari jenis/bobot pupuk komersial (Urea, NPK majemuk, SP-36, KCl) ke satuan baku dataset (`kg N/ha`, `kg P2O5/ha`, `kg K2O/ha`).
   - Batasi input skenario pada rentang dukungan data (*support region*, mis. `N`: $0\text{–}300$, `P2O5`: $0\text{–}100$, `K2O`: $0\text{–}60\text{ kg/ha}$, atau beri peringatan ekstrapolasi di atas $P_{99}$) agar model tidak mengekstrapolasi secara liar.
5. **Hindari Klaim Kausalitas Pupuk $\rightarrow$ Panen dalam Naskah Skripsi:**
   - Sajikan hubungan NPK dengan `YIELD` dalam Bab III/IV sebagai **asosiasi prediktif dalam data observasional** (*observational association*), bukan pembuktian dosis optimal biologis atau hukum kausal pemupukan, dan tegaskan keterbatasan transferabilitas lintas agroekologi (Chiapas vs Sumenep) tanpa uji lapangan lokal.
