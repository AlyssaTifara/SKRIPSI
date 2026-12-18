# LAPORAN AUDIT LANJUTAN: INVESTIGASI GAP & RESOLUSI INTEGRITAS DATASET
## Dataset: Chiapas Field Data 2012–2018 ($N = 4.585$ Baris, 169 Kolom)
### Penyusunan Dokumen Skripsi — Analisis Kritis Non-Destruktif

---

## 1. Ringkasan Eksekutif & Batasan Audit
Audit ini merupakan tindak lanjut langsung atas artefak audit sebelumnya (`data_audit.json`, `AUDIT_TRAIL.md`, `LAPORAN_VERIFIKASI_KRITIS_CHIAPAS.md`, dan `DATA_DICTIONARY_CHIAPAS.md`). Sesuai mandat, audit ini **hanya menginvestigasi celah audit yang belum terjawab secara tuntas** tanpa menduplikasi temuan lama.

### Prinsip Metodologis yang Dipertahankan:
1. **Integritas Data Mentah:** Berkas data asli (`Chiapas Field Data 2012-2018.xlsx` dan `Chiapas_Data.csv`) dipertahankan 100% utuh tanpa modifikasi, tanpa penghapusan observasi, dan tanpa perubahan tipe data di sumber.
2. **Horizon Prediksi Terbuka:** Tidak mengunci asumsi pada skenario *pre-planting* murni. Keputusan horizon operasional diserahkan kepada peneliti/pembimbing skripsi.
3. **Tripartit Pemisahan Bukti:** Seluruh klaim dikategorikan secara eksplisit menjadi **[FAKTA TERVERIFIKASI]**, **[INFERENSI]**, atau **[INFORMASI BELUM TERVERIFIKASI]**.

---

## 2. Resolusi Celah Kritis Audit

### 2.1 Satuan dan Rumus Rekayasa Fitur `rain_pre60d`
* **Status Masalah:** Terdapat potensi ambiguitas antara laju presipitasi harian rata-rata (`mm day⁻¹`) dengan volume curah hujan kumulatif (`mm`) pada 60 hari sebelum tanam.
* **[FAKTA TERVERIFIKASI]:**
  1. Pada sheet `Legend` berkas sumber dan Tabel 1 paper Trevisan et al. (2022), variabel `prcp_V1` s/d `prcp_V30` didefinisikan sebagai:
     $$\text{Deskripsi: } \text{"Precipitation per day over 10 days from V1 to V30"}, \quad \text{Satuan: } \mathbf{\text{mm day}^{-1}}$$
  2. Variabel `rain_pre60d` **bukanlah kolom bawaan** dari berkas mentah 169 kolom, melainkan fitur rekayasa agregat (*engineered feature*) yang dibentuk dari interval pra-tanam $V_1$ s/d $V_6$ (rentang hari ke -60 s/d -1 sebelum tanggal `Planting`).
  3. Setiap interval $V_i$ merepresentasikan durasi tepat **10 hari**.
* **[INFERENSI MATEMATIS & FISIS]:**
  1. Karena nilai `prcp_Vi` adalah laju harian rata-rata selama 10 hari, total volume curah hujan pada satu interval 10-harian adalah:
     $$\text{Volume Curah Hujan } V_i (\text{mm}) = \text{prcp\_V}_i (\text{mm day}^{-1}) \times 10 \text{ days}$$
  2. Akumulasi curah hujan selama 6 interval pra-tanam (60 hari sebelum tanam) secara fisik dirumuskan sebagai:
     $$\text{rain\_pre60d} = \sum_{i=1}^6 (10 \times \text{prcp\_V}_i) = 10 \times \sum_{i=1}^6 \text{prcp\_V}_i$$
     * **Satuan Hasil:** $\mathbf{\text{mm}}$ (milimeter total curah hujan kumulatif).
     * **Karakteristik Distribusi:** Min = $0{,}00\text{ mm}$, Kuartil 1 = $92{,}00\text{ mm}$, Median = $242{,}00\text{ mm}$, Rata-rata = $225{,}15\text{ mm}$, Kuartil 3 = $315{,}00\text{ mm}$, Maksimum = $909{,}00\text{ mm}$. Nilai ini sangat masuk akal secara agroklimatologi untuk wilayah tropis Chiapas menjelang musim tanam.
  3. **Koreksi Kesalahan:** Jika faktor pengali 10 dihilangkan ($\sum_{i=1}^6 \text{prcp\_V}_i$), hasilnya adalah rata-rata $22{,}52$, yang secara fisis merupakan jumlahan dari 6 laju harian tanpa dimensi waktu yang terdefinisi (bukan total curah hujan). Jika yang diinginkan adalah rata-rata intensitas harian, rumusnya adalah $\frac{1}{6}\sum_{i=1}^6 \text{prcp\_V}_i$ dengan rata-rata $3{,}75\text{ mm day}^{-1}$.

---

### 2.2 Definisi Agregasi Cuaca Temporal (Daymet Gridded Weather V1–V30)
* **Status Masalah:** Perlu kejelasan batas jendela waktu, titik acuan penanggalan, dan proses agregasi data sekunder cuaca.
* **[FAKTA TERVERIFIKASI]:**
  1. Sumber data cuaca adalah **Daymet Versi 3/4** resolusi spasial $1\text{ km} \times 1\text{ km}$ untuk Amerika Utara (Thornton et al., 2016).
  2. Titik acuan penanggalan (*anchor date*) adalah tanggal tanam spesifik per petak (`Planting`, dalam format *Day of Year* / DOY, rentang hari ke-91 s/d 242).
  3. Terdapat **5 parameter cuaca harian** yang diekstraksi dari piksel Daymet:
     * `prcp`: Presipitasi rata-rata harian ($\text{mm day}^{-1}$).
     * `srad`: Radiasi surya datang rata-rata harian ($\text{MJ m}^{-2}\text{ day}^{-1}$).
     * `tmax`: Suhu udara maksimum rata-rata harian (°C).
     * `tmin`: Suhu udara minimum rata-rata harian (°C).
     * `vp`: Tekanan uap air rata-rata harian ($\text{Pa}$).
  4. Agregasi dilakukan ke dalam **30 interval 10-harian** ($5 \times 30 = 150$ kolom fitur cuaca):
     * **$V_1$ – $V_6$ (Hari -60 s/d -1 DAP):** Periode **Sebelum Tanam (*Pre-planting*)**, mencakup 60 hari persiapan lahan dan akumulasi kelembapan tanah awal.
     * **$V_7$ – $V_{24}$ (Hari 0 s/d 179 DAP):** Periode **Pertumbuhan Aktif (*In-season*)**, mencakup 180 hari dari perkecambahan hingga kemasakan fisiologis (rata-rata durasi siklus biologis jagung Chiapas adalah 175 hari).
     * **$V_{25}$ – $V_{30}$ (Hari 180 s/d 239 DAP):** Periode **Pengeringan di Lahan / Pasca-Kemasakan (*In-field drying / Post-season*)**, mencakup 60 hari di mana jagung dibiarkan mengering di batang sebelum dipanen manual akibat keterbatasan tenaga kerja panen petani kecil.
* **[INFERENSI]:**
  * Nomor interval $V_n$ bersifat **relatif terhadap tanggal tanam petak masing-masing**, bukan penanggalan kalender masehi absolut dan bukan penomoran bulan. Dua petak dengan tanggal tanam berbeda (misal DOY 120 vs DOY 180) memiliki rentang tanggal kalender yang berbeda untuk $V_1$.

---

### 2.3 Resolusi Diskrepansi Kategori `Cultivar` (Angka 249 vs 250)
* **Status Masalah:** Terjadi pertentangan angka dalam literatur dan artefak lama, di mana beberapa dokumen mencatat 249 kategori sedangkan paper Trevisan et al. (Tabel 3) dan artefak lain mencatat 250 kategori.
* **[FAKTA TERVERIFIKASI SECARA KOMPUTASIONAL]:**
  1. Pada 4.585 baris data, terdapat **4.275 baris terisi** dan **310 baris kosong (`NaN`)**.
  2. Pemindaian fungsi Python/pandas:
     * `df['Cultivar'].nunique(dropna=True)` = **249** (menghitung hanya string nama varietas valid).
     * `df['Cultivar'].nunique(dropna=False)` = **250** (memasukkan kelompok missing/`NaN` sebagai 1 level tersendiri).
     * `len(df['Cultivar'].unique())` = **250**.
  3. Pemeriksaan normalisasi teks:
     * Jumlah varietas unik setelah fungsi `.str.strip()` = **249**.
     * Jumlah varietas unik setelah fungsi `.str.upper()` = **249**.
     * Tidak ditemukan anomali spasi ganda, spasi di awal/akhir (*leading/trailing whitespace*), atau perbedaan huruf kapital.
* **[INFERENSI BUKTI PERANGKAT LUNAK]:**
  1. Trevisan et al. (2022) menyusun dataset dan analisis deskriptif menggunakan bahasa pemrograman **R versi 4.1**.
  2. Dalam semantik bahasa R, fungsi `unique()` atau `factor()` terhadap vektor yang memiliki nilai `NA` secara baku memperlakukan `NA` sebagai salah satu elemen unik:
     $$\text{Dalam R: } \texttt{length(unique(c("Criollo", "P4082W", NA)))} \Longrightarrow \mathbf{3}$$
  3. Tabel 3 pada paper Trevisan et al. menuliskan *Number of levels = 250* karena R menghitung **249 string nama varietas + 1 level missing (`NA`)**.
  4. **Kesimpulan Akademis:** Diskrepansi 249 vs 250 bukanlah kesalahan data, melainkan perbedaan konvensi pelaporan pustaka perangkat lunak (Python mengabaikan `NaN` secara default, sedangkan R menyertakan `NA`). Keduanya valid jika diberi keterangan eksplisit: **249 varietas bernama spesifik + 1 kelompok tak-teridentifikasi/missing**.

---

### 2.4 Analisis Kritis 310 Nilai Kosong pada `Cultivar`
* **Status Masalah:** Klarifikasi penyebab, sebaran temporal/agronomi, dan implikasi metodologis dari 310 data kosong pada kolom `Cultivar`.
* **[FAKTA TERVERIFIKASI]:**
  1. **100% Seluruh 310 Data Kosong Berada pada Sistem Budidaya Hibrida (`System == 'Hybrid'`):**
     * Pada sistem `Landrace` ($N = 1.551$), tingkat kelengkapan adalah **100% (0 baris kosong)**. Seluruhnya tercatat sebagai varietas lokal (`CRIOLLO`, `CRIOLLO BLANCO`, dll).
     * Pada sistem `Hybrid` ($N = 3.034$), sebanyak 310 baris (10,22%) tidak mencantumkan nama varietas.
  2. **Sebaran Temporal Sangat Terkonsentrasi pada Tahun Pertama (2012):**
     * Tahun 2012: **230 baris kosong** (74,19% dari total missing, atau 36,68% dari populasi hibrida 2012).
     * Tahun 2013: 11 baris (2,31% dari hibrida 2013).
     * Tahun 2014: 23 baris (12,71% dari hibrida 2014).
     * Tahun 2015: 14 baris (3,54% dari hibrida 2015).
     * Tahun 2016: 15 baris (4,05% dari hibrida 2016).
     * Tahun 2017: 9 baris (1,60% dari hibrida 2017).
     * Tahun 2018: 8 baris (1,89% dari hibrida 2018).
* **[INFERENSI]:**
  1. Konsentrasi 74% data kosong pada tahun 2012 merefleksikan kendala operasional masa awal peluncuran sistem pencatatan logbook digital *Bitácora Electrónica MasAgro (BEM)* oleh CIMMYT di Chiapas. Penyuluh lapangan pada fase perintisan belum mewajibkan pengisian nama komersial hibrida secara ketat.
  2. Petani semi-komersial hibrida kerap membeli benih komersial eceran/curah atau menggunakan benih turunan hibrida F2 tanpa mencatat kode seri kemasan (misal seri Pioneer, Dekalb, atau Syngenta).
* **[INFORMASI BELUM TERVERIFIKASI]:**
  * Tidak ada catatan logbook internal yang mengonfirmasi apakah petani benar-benar tidak mengetahui merk benih hibrida yang dibeli ataukah penyuluh lapangan yang luput melakukan input ke antarmuka BEM.
* **Rekomendasi Penanganan:** Tidak boleh mengasumsikan nilai kosong ini sebagai varietas lokal (Landrace/Criollo). Data kosong ini wajib diimputasi secara terpisah sebagai kategori `'UNKNOWN_HYBRID'` agar karakteristik agronominya tidak bias.

---

### 2.5 Dasar Klaim Waktu Ketersediaan `Mun_yield` dan `NPK`

#### A. Variabel `Mun_yield` (Rata-rata Hasil Jagung Tingkat Munisipalitas)
* **[FAKTA TERVERIFIKASI]:**
  1. Sheet `Legend` mendefinisikan `Mun_yield` sebagai *"Average maize yield in a municipality"* dengan satuan `Mg ha-1`.
  2. Paper Trevisan et al. (2022) menyatakan: *"Average grain yield per municipality was obtained from the surveys published by SIAP [3]... (Accessed September 22, 2020)"*.
  3. Rentang nilai: $1{,}131$ s/d $4{,}386\text{ Mg ha}^{-1}$ (rata-rata $2{,}61$, standar deviasi $0{,}95$), terdiri dari tepat **73 nilai unik**.
  4. Korelasi terhadap target `YIELD` lapangan: Pearson $r = 0{,}6394$, Spearman $\rho = 0{,}6544$ (korelasi terkuat di antara seluruh fitur non-target).
  5. Pemeriksaan lokasi multi-tahun membuktikan bahwa pada **581 dari 592 titik koordinat (98,14%)**, nilai `Mun_yield` **konstan antar-tahun**.
* **[INFERENSI METODOLOGIS]:**
  1. SIAP (*Servicio de Información Agroalimentaria y Pesquera*) adalah badan statistik resmi Kementerian Pertanian Meksiko. Publikasi sensus penutupan produksi tahunan (*Cierre de la producción agrícola*) diterbitkan pascapanen tahun berjalan atau pada kuartal pertama tahun berikutnya.
  2. Klaim pada audit pemodelan sebelumnya bahwa `Mun_yield` mengalami *ex-post aggregation leakage* didasarkan pada asumsi bahwa angka tersebut merupakan hasil agregasi statistik tahun berjalan ($T$).
  3. Namun, fakta bahwa 98,14% lokasi memiliki nilai identik antar-tahun mengindikasikan bahwa Trevisan et al. kemungkinan memadankan nilai rata-rata historis munisipalitas statis (atau baseline regional multi-tahun), bukan angka rilis dinamis per tahun.
* **[INFORMASI BELUM TERVERIFIKASI]:**
  * Formula pasti pemadanan tabel SIAP oleh Trevisan et al. (apakah angka sensus tahun berjalan $T$ ataukah rata-rata baseline historis 2010–2015) tidak didokumentasikan dalam artikel *Data in Brief*.
* **Evaluasi Kelayakan Prediksi:**
  * Jika horizon adalah peramalan murni pra-tanam (*pre-season forecasting*), penggunaan `Mun_yield` tahun berjalan berisiko *lookahead leakage*.
  * Jika difungsikan sebagai *priors* regional berbasis data historis tahun sebelumnya ($T-1$) atau rata-rata munisipalitas multi-tahun, fitur ini memiliki validitas metodologis yang sangat tinggi.

#### B. Variabel Pemupukan `Nitrogen`, `Phosphorus`, `Potassium` (`NPK`)
* **[FAKTA TERVERIFIKASI]:**
  1. Sheet `Legend` mencatat satuan pemupukan: `kg N ha-1`, `kg P2O5 ha-1`, dan `kg K2O ha-1`.
  2. Paper Trevisan et al. Section 2 menyebutkan: *"Farm advisors recorded field management data obtained from farmers that included cultivar planted, tillage practice used, planting date and fertilization dose and timing (dataset contains N, P2O5, K2O dose)."*
  3. Berkas data publik **hanya menyertakan 3 kolom dosis total kumulatif**, dan **tidak menyertakan rincian waktu pemupukan (*timing*)** maupun pemisahan antara pupuk dasar (*basal*) dan pupuk susulan (*top-dressing*).
  4. Karakteristik nilai:
     * `Nitrogen`: Rata-rata 109,74 kg N/ha (median 110 kg N/ha, min 0, max 349). Hanya 218 petak (4,75%) bernilai 0.
     * `Phosphorus`: Rata-rata 23,88 kg P2O5/ha (median 23 kg P2O5/ha, 41,05% petak bernilai 0).
     * `Potassium`: Rata-rata 9,30 kg K2O/ha (median 0 kg K2O/ha, 65,98% petak bernilai 0).
* **[INFERENSI AGRONOMIS]:**
  1. Dalam agronomi budidaya jagung tropis, pupuk nitrogen tidak diaplikasikan sekaligus saat tanam karena tingginya risiko pencucian (*leaching*) oleh curah hujan tinggi. Aplikasi nitrogen terbagi (*split*): pemupukan dasar saat tanam, dan pemupukan susulan pada fase vegetatif V4–V8 (~30–45 hari setelah tanam).
  2. Dosis susulan sering kali disesuaikan oleh petani berdasarkan kondisi vigor tanaman dan kecukupan hujan di tengah musim (*adaptive in-season management*).
  3. Klaim pada audit pemodelan lama bahwa NPK adalah *ex-post leakage* **hanya berlaku jika model dipaksa pada skenario peramalan pra-tanam tanpa intervensi manusia**.
  4. **Sebaliknya**, pada skenario:
     * **Perencanaan Intervensi Petani (*Prescriptive Decision Support*):** Dosis NPK diperlakukan sebagai variabel keputusan (*decision/control variable*) yang diuji coba sebelum tanam ("Berapa proyeksi hasil jika saya memupuk 120 kg N vs 80 kg N?").
     * **Prediksi Pertengahan Musim (*Mid-Season Forecasting*):** Dijalankan pada fase V8 saat pemupukan susulan telah rampung.
     * **Evaluasi Retrospektif:** Analisis efisiensi penggunaan hara pascapanen.
     Pada skenario-skenario tersebut, NPK **sepenuhnya sah dan memenuhi syarat (ELIGIBLE)**.
* **[INFORMASI BELUM TERVERIFIKASI]:**
  * Tidak ada pencatatan tanggal entri data pemupukan pada BEM untuk mengetahui apakah penyuluh mencatat dosis rencana sebelum tanam ataukah total aktual saat panen.

---

## 3. Pemeriksaan Kualitas Data Menyeluruh (169 Kolom) yang Belum Tercakup
Pemindaian komputasional menyeluruh terhadap seluruh 169 kolom sheet `Data` menghasilkan temuan integritas baru:

1. **Kolom dengan Nilai Negatif:**
   * `Long` (Longitude): Seluruh 4.585 baris bernilai negatif (-93,98 s/d -91,56 derajat), konsisten dengan lokasi geografis Chiapas, Meksiko (Bujur Barat).
   * `tmin_V27`, `tmin_V29`, `tmin_V30`: Terdapat **4 observasi suhu minimum harian bernilai negatif** (rentang $-0{,}1$ s/d $-2{,}15\text{ }^\circ\text{C}$).
     * **Verifikasi:** Observasi ini terkonfirmasi sah secara agroklimatologi, terjadi pada petak dataran tinggi berketinggian di atas $2.000\text{ m dpl}$ (hingga $2.849\text{ m dpl}$) pada musim dingin/kering pasca-tanam (Desember–Januari).
2. **Observasi Nilai Nol pada Fitur Non-Cuaca:**
   * `Slope`: 91 petak bernilai $0{,}00\%$ (lahan datar sempurna di dataran aluvial/pesisir).
   * `Nitrogen`: 218 petak bernilai 0 (petani subsisten tidak mampu membeli pupuk kimia atau menggunakan pupuk kandang tanpa pelaporan dosis NPK sintetis).
   * `Phosphorus`: 1.882 petak bernilai 0 (41,05%).
   * `Potassium`: 3.025 petak bernilai 0 (65,98%).
3. **Pemeriksaan Kolom Konstan (Zero Variance):**
   * Tidak ditemukan kolom dengan varians nol di antara seluruh 166 kolom numerik.
4. **Pemeriksaan Non-Finite (NaN / Inf):**
   * 168 kolom memiliki persentase kelengkapan tepat $100{,}00\%$ (0 NaN, 0 Inf).
   * Hanya 1 kolom (`Cultivar`) yang memiliki missing values (310 baris).

---

## 4. Masalah yang Masih Membutuhkan Keputusan Peneliti / Pembimbing (Human Decision Points)

1. **Penetapan Horizon Operasional Prediksi Skripsi:**
   * Apakah model skripsi ditujukan untuk:
     * **Opsi A (Pra-Tanam Murni):** Hanya menggunakan tanah INEGI, elevasi SRTM, cuaca V1–V6, dan pilihan sistem budidaya. (Aman dari leakage, namun mengabaikan respon pemupukan NPK dan variabilitas cuaca riil).
     * **Opsi B (Preskriptif / Dukungan Keputusan Petani saat Tanam):** Mengizinkan input dosis rencana NPK, tanggal tanam rencana, dan varietas rencana sebagai skenario simulasi agronomi.
     * **Opsi C (Monitoring Pertengahan Musim / V8):** Mengizinkan pemupukan NPK riil dan cuaca in-season V7–V16 untuk memproyeksikan hasil panen sebelum pemetikan.
2. **Strategi Penggunaan Variabel Konteks Wilayah (`Mun_yield`):**
   * Memutuskan apakah `Mun_yield` akan dikeluarkan sepenuhnya dari seluruh eksperimen untuk menghindari ketergantungan model pada data agregat makro, ATAU difungsikan sebagai prediktor baseline *zero-order*.
3. **Kebijakan Pengelompokan Kategori `Cultivar`:**
   * Memutuskan apakah 310 data kosong dikelompokkan ke dalam label `'UNKNOWN_HYBRID'` (merefleksikan fakta 100% missing pada hibrida), ATAU disatukan ke dalam kelas `'RARE_OR_UNSEEN'`.
