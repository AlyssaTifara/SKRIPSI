# MATRIKS KELAYAKAN FITUR (FEATURE ELIGIBILITY MATRIX)
## Dataset: Chiapas Field Data 2012–2018 (169 Kolom $\times$ 4.585 Observasi)
### Evaluasi Multi-Horizon Prediksi untuk Pemodelan Skripsi

---

## 1. Pendahuluan & Prinsip Matriks
Dokumen ini menyusun **Feature Eligibility Matrix** komprehensif untuk seluruh 169 kolom dalam dataset *Chiapas Field Data 2012–2018*. Sesuai instruksi audit lanjutan:
1. **Horizon Prediksi Belum Ditetapkan:** Matriks ini secara sengaja **tidak memaksakan skenario pra-tanam murni (*pre-planting*)**. Kelayakan setiap kelompok fitur dipetakan melintasi spektrum horizon operasional yang realistis dalam praktik pertanian dan ilmu data agronomi.
2. **Tripartit Derajat Kepastian Bukti:**
   * **[FAKTA TERVERIFIKASI]:** Berakar langsung pada isi sheet `Legend`, berkas data `Data`, dan dokumentasi resmi Trevisan et al. (2022).
   * **[INFERENSI]:** Deduksi logis agronomi dan metodologi pembelajaran mesin dengan landasan ilmiah eksplisit.
   * **[BELUM TERVERIFIKASI]:** Hal-hal yang belum memiliki bukti tertulis pasti dalam dokumen sumber yang tersedia.
3. **Kategori Kelayakan (*Eligibility Status*):**
   * **`ELIGIBLE` (Memenuhi Syarat):** Data tersedia secara alami sebelum atau tepat pada titik eksekusi prediksi; bebas dari kebocoran temporal (*lookahead leakage*).
   * **`CONDITIONALLY_ELIGIBLE` (Memenuhi Syarat Bersyarat):** Memerlukan skenario perlakuan khusus (misalnya skenario preskriptif/keputusan rencana petani, imputasi terkontrol, atau pengkodean *out-of-fold*).
   * **`LEAKAGE_RISK` (Risiko Kebocoran Data):** Nilai baru terjadi atau terakumulasi setelah horizon prediksi berjalan; menggunakan nilai observasi riil akan menyebabkan model mempelajari masa depan secara retrospektif (*lookahead bias*).
   * **`INELIGIBLE` (Tidak Memenuhi Syarat):** Variabel target, indeks administratif, atau fitur yang secara konseptual merusak validitas generalisasi model (misalnya menghafal indeks baris atau koordinat mikro).

---

## 2. Definisi Enam Horizon Prediksi Operasional

| Kode Horizon | Fase Siklus Budidaya | Waktu Eksekusi Prediksi ($T$) | Kasus Penggunaan Riil di Lapangan (*Use Case*) |
|:---:|---|:---:|---|
| **H1** | **Pra-Tanam (*Pre-Planting*)** | $T < 0$ (Hari -60 s/d -30) | Perencanaan pembukaan lahan, pemilihan komoditas, evaluasi kesesuaian lahan regional. |
| **H2** | **Saat Tanam (*At-Planting*)** | $T = 0$ (Hari Tanam / Sowing) | Keputusan varietas, penetapan dosis pupuk dasar, analisis kelayakan kredit/asuransi pertanian. |
| **H3** | **Vegetatif Awal/Tengah (*Early Vegetative*)** | $T \approx 30\text{--}60$ DAP (Fase V4–V8) | Penyesuaian dosis pupuk susulan nitrogen, deteksi dini dampak kekeringan awal musim. |
| **H4** | **Reproduktif (*Mid-Season / Grain Fill*)** | $T \approx 60\text{--}120$ DAP (Silking–Dough) | Estimasi hasil panen tengah musim untuk kontrak pemasaran biji jagung dan logistik pengeringan. |
| **H5** | **Menjelang Panen (*Pre-Harvest*)** | $T \approx 120\text{--}175$ DAP (Maturitas Fisiologis) | Perencanaan kebutuhan tenaga kerja panen, armada transportasi, dan alokasi gudang pakan. |
| **H6** | **Pascapanen (*Retrospective / Ex-Post*)** | $T > 175$ DAP (Selesai Panen) | Evaluasi kebijakan pertanian (*policy evaluation*), analisis kesenjangan hasil (*yield gap analysis*), pemodelan kausal. |

---

## 3. Matriks Kelayakan Fitur Komprehensif (169 Kolom dalam 11 Kluster)

### Tabel Matriks Evaluasi Lintas Horizon

| No | Kelompok Fitur | Daftar Kolom Spesifik | Jml Kolom | H1 (Pre-Plant) | H2 (At-Plant) | H3 (V4–V8) | H4 (Mid-Season) | H5 (Pre-Harvest) | H6 (Ex-Post) | Derajat Bukti & Rationale Metodologis |
|:---:|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| **1** | **Target Utama** | `YIELD` | 1 | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `TARGET` | **[FAKTA]** Merupakan variabel dependen target ($y$). Dilarang masuk ke dalam matriks fitur prediktor ($X$) pada horizon mana pun. |
| **2** | **Identitas Administratif** | `Field_ID` | 1 | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | `INELIGIBLE` | **[FAKTA]** Kunci unik acak ($1\text{ s/d }4.585$). Dikecualikan agar model pohon keputusan tidak menghafal nomor urut baris (*row index overfitting*). |
| **3** | **Dimensi Temporal** | `Year` | 1 | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | **[INFERENSI]** `Year` (2012–2018) berfungsi sebagai **variabel partisi validasi temporal** (*expanding window/out-of-year*). Tidak dianjurkan menjadi prediktor kontinu langsung agar model tidak mengekstrapolasi tren waktu yang spurious. |
| **4** | **Spasial Koordinat** | `Lat`, `Long` | 2 | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | **[FAKTA]** Mengalami *spatial blurring* ke 2 desimal (~1,1 km). **[INFERENSI]** Memasukkan koordinat langsung berisiko memorisasi spasial lokal Chiapas, menghalangi transfer model ke wilayah lain (seperti Madura). Layak hanya jika tujuan model adalah interpolasi regional murni di Chiapas. |
| **5** | **Biofisik Tanah & Topografi** | `Clay`, `CEC`, `SOM`, `PH`, `Elev`, `Slope` | 6 | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Berasal dari peta poligon INEGI dan elevasi SRTM. Bersifat statis, permanen, dan bebas missing value. **[INFERENSI]** Sepenuhnya aman dari kebocoran waktu pada seluruh horizon prediksi. |
| **6** | **Sistem & Olah Tanah** | `System`, `Tillage` | 2 | `CONDITIONAL` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** `System` (`Hybrid` vs `Landrace`), `Tillage` (3 kategori), 0 missing. **[INFERENSI]** Pada H1 bersyarat (berupa rencana petani); pada H2 s/d H6 sudah menjadi keputusan manajemen final di lahan. |
| **7** | **Genotipe Tanaman** | `Cultivar` | 1 | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | `CONDITIONAL` | **[FAKTA]** 249 varietas bernama valid, 310 missing (100% pada sistem Hybrid). **[INFERENSI]** Memerlukan penanganan imputasi terisolasi (`UNKNOWN_HYBRID`) dan pengelompokan kategori langka (*frequency thresholding*) murni di dalam training fold untuk mencegah *label leakage*. |
| **8** | **Titik Acuan Waktu Tanam** | `Planting` (DOY) | 1 | `LEAKAGE_RISK` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Tanggal tanam riil (DOY 91–242). **[INFERENSI]** Pada H1 (pra-tanam), tanggal pasti belum terjadi karena menunggu hujan pertama; memasukkan tanggal tanam riil pada H1 adalah *anchor leakage*. Pada H2 s/d H6 tanggal tanam sudah pasti terjadi. |
| **9** | **Pemupukan Kimia** | `Nitrogen`, `Phosphorus`, `Potassium` | 3 | `CONDITIONAL` | `CONDITIONAL` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Dataset hanya mencatat dosis total semusim, tanpa waktu aplikasi. **[INFERENSI]** Pada H1 & H2 bersyarat sebagai variabel simulasi preskriptif/anggaran rencana pupuk. Pada H3 (setelah V8) s/d H6 seluruh pupuk riil telah selesai diaplikasikan sehingga menjadi *ELIGIBLE* penuh. |
| **10** | **Statistik Konteks Wilayah** | `Mun_yield` | 1 | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `ELIGIBLE` | **[FAKTA]** Sensus survei resmi SIAP ($r=0{,}639$). 98% konstan antar-tahun. **[INFERENSI]** Jika diasumsikan angka rilis tahun berjalan $T$, maka berisiko kebocoran data pada H1–H5. Hanya `ELIGIBLE` pada H1–H5 jika diposisikan murni sebagai *priors* historis multi-tahun yang telah dirilis sebelum tahun berjalan. |
| **11A** | **Cuaca Pra-Tanam** | $V_1$ – $V_6$ (prcp, srad, tmax, tmin, vp) + `rain_pre60d` | 30 (+ agregat) | `CONDITIONAL` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Mencakup 60 hari sebelum tanggal `Planting`. **[INFERENSI]** Pada H1 (Hari -60), interval V4–V6 belum selesai terjadi. Pada H2 (Hari Tanam) s/d H6, seluruh 60 hari cuaca pra-tanam telah lengkap 100% dan sepenuhnya aman. |
| **11B** | **Cuaca Vegetatif Awal** | $V_7$ – $V_{12}$ (prcp, srad, tmax, tmin, vp) | 30 | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Hari ke 0 s/d 59 setelah tanam. **[INFERENSI]** Merupakan kondisi in-season. Menjadi kebocoran masa depan pada H1 & H2. Mulai `ELIGIBLE` saat model dieksekusi pada akhir fase vegetatif (H3). |
| **11C** | **Cuaca Reproduktif / Tengah Musim** | $V_{13}$ – $V_{18}$ (prcp, srad, tmax, tmin, vp) | 30 | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `ELIGIBLE` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Hari ke 60 s/d 119 setelah tanam (fase pembungaan/pengisian biji). **[INFERENSI]** Leakage masif jika digunakan pada H1–H3. Memenuhi syarat pada H4 s/d H6. |
| **11D** | **Cuaca Pematangan Akhir** | $V_{19}$ – $V_{24}$ (prcp, srad, tmax, tmin, vp) | 30 | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `ELIGIBLE` | `ELIGIBLE` | **[FAKTA]** Hari ke 120 s/d 179 setelah tanam (fase pembentukan lapisan hitam/maturitas). **[INFERENSI]** Leakage pada H1–H4. Memenuhi syarat pada H5 menjelang panen dan H6. |
| **11E** | **Cuaca Pengeringan Pasca-Kemasakan** | $V_{25}$ – $V_{30}$ (prcp, srad, tmax, tmin, vp) | 30 | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `LEAKAGE_RISK` | `ELIGIBLE` | **[FAKTA]** Hari ke 180 s/d 239 setelah tanam. Tanaman sudah mati secara fisiologis dan menunggu panen manual. **[INFERENSI]** Dilarang untuk peramalan panen (H1–H5); hanya relevan untuk analisis kualitas simpan atau studi retrospektif (H6). |

---

## 4. Analisis Mendalam Kelayakan Per Kelompok Variabel

### 4.1 Mengapa Skenario Pra-Tanam (*Pre-Planting*) Tidak Boleh Dipaksakan?
1. **Trade-off Realitas Agronomi vs Kekakuan Teori:**
   * Jika model **dipaksa secara kaku pada skenario H1 (Pra-Tanam Hari -60)**, maka:
     * Dosis pupuk `Nitrogen`, `Phosphorus`, `Potassium` **harus dibuang**.
     * Tanggal tanam aktual `Planting` **harus dibuang**.
     * Seluruh cuaca in-season $V_7$–$V_{30}$ **harus dibuang**.
     * Akibatnya, kapasitas model untuk merespons intervensi agronomis menjadi sangat terbatas (model hanya bertumpu pada tanah statis dan cuaca historis pra-tanam).
2. **Kekuatan Pemodelan Preskriptif pada Horizon H2 (Saat Tanam):**
   * Pada saat tanam ($T=0$), petani sudah memegang benih varietas (`Cultivar`), menentukan sistem tanam (`System`), metode olah tanah (`Tillage`), dan telah menetapkan anggaran pemupukan (`NPK`).
   * Menggunakan variabel-variabel tersebut pada Horizon H2 **bukanlah kebocoran data (*not data leakage*)**, melainkan pemodelan berbasis **skenario keputusan manajerial (*prescriptive decision support*)**.
3. **Kekuatan Pemodelan Peringatan Dini pada Horizon H3 (Fase V8):**
   * Banyak sistem pemantauan ketahanan pangan global (seperti FAO atau USDA) mengeksekusi prediksi hasil jagung pada fase vegetatif akhir (V8), ketika akumulasi hujan awal musim dan pemupukan nitrogen susulan telah diketahui.
   * Pada horizon ini, fitur cuaca $V_7$–$V_{12}$ dan NPK riil adalah prediktor yang sangat sah dan berdaya ramal tinggi.

---

### 4.2 Pedoman Khusus Penanganan Fitur `Cultivar` (13 Fitur vs 12 Fitur)
* **Konteks:** Eksperimen Skenario A (12 fitur: tanpa Cultivar) vs Skenario B (13 fitur: dengan Cultivar).
* **Fakta:** Terdapat 249 varietas bernama dan 310 data kosong (100% hibrida).
* **Aturan Kelayakan Bebas Kebocoran (*Leakage-Free Protocol*):**
  1. **Isolasi Imputasi:** Sel kosong diimputasi dengan string khusus `'UNKNOWN_HYBRID'`.
  2. **Isolasi Kamus Frekuensi:** Ambang batas frekuensi varietas langka ($< 5$ kejadian) **wajib dihitung hanya pada fold training**.
  3. **Kategori Baru pada Test Fold:** Setiap varietas yang muncul di fold uji (test set) tetapi tidak pernah muncul $\ge 5$ kali di fold training wajib dipetakan ke `'RARE_OR_UNSEEN'`.
  4. Pengodean kategori (`OneHotEncoder` atau target encoder) wajib dipasang di dalam objek pipeline yang di-*fit* murni pada data training.

---

### 4.3 Rekomendasi Pemilihan Skenario untuk Naskah Skripsi

Berdasarkan matriks di atas, peneliti skripsi bersama dosen pembimbing disarankan memilih salah satu dari 3 desain eksperimen berbobot ilmiah:

1. **Desain Eksperimen 1 — Peramalan Pra-Tanam Konservatif (Horizon H1 / H2 Baseline):**
   * *Fitur Digunakan:* Tanah INEGI (6), Cuaca Pra-tanam V1–V6 (5 agregat), `System` (1), dan opsional `Cultivar` (1).
   * *Fitur Dikecualikan:* NPK, Mun_yield, Cuaca V7–V30, Lat/Long, Field_ID.
   * *Kelebihan:* Menghilangkan risiko kritik kebocoran data dari penguji skripsi; merepresentasikan peramalan awal musim yang murni.
2. **Desain Eksperimen 2 — Sistem Pendukung Keputusan Agronomi Preskriptif (Horizon H2 / H3 Prescriptive):**
   * *Fitur Digunakan:* Seluruh fitur Desain 1 ditambah dosis rencana `NPK`, `Planting` DOY, dan `Tillage`.
   * *Justifikasi Metodologis:* Model difungsikan sebagai simulator rekomendasi dosis pemupukan dan pemilihan varietas bagi petani.
3. **Desain Eksperimen 3 — Analisis Komparatif Multi-Horizon (Sangat Dianjurkan untuk Skripsi):**
   * Membandingkan kinerja model (MAE, RMSE, $R^2$) secara bertahap:
     $$\text{Model Pra-Tanam (H1)} \longrightarrow \text{Model Saat Tanam (H2)} \longrightarrow \text{Model In-Season V8 (H3)}$$
   * Menunjukkan kepada dosen penguji bagaimana nilai prediksi dan nilai guna agronomi meningkat seiring bertambahnya informasi yang tersedia di lapangan.
