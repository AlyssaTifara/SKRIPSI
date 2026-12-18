# LAPORAN AUDIT REPRODUKTIBILITAS EKSPERIMEN (`EXPERIMENT_REPRODUCIBILITY_REPORT.md`)
## Eksperimen: `05_Modeling/exp_cultivar_comparison`
### Evaluasi Lingkungan Eksekusi, Integritas Berkas Sumber, Ketertelusuran Artefak, dan Risiko Re-Eksekusi

---

## 1. Justifikasi Kebutuhan & Ringkasan Status

Laporan ini disusun karena inspeksi langsung terhadap lingkungan eksekusi, riwayat timestamp, berkas mentah, dan skrip eksperimen menemukan **empat risiko reproduktibilitas nyata** yang belum tercakup dalam [PIPELINE_AUDIT.md](file:///C:/SKRIPSI/audit_lanjutan/PIPELINE_AUDIT.md) maupun [VALIDATION_AUDIT.md](file:///C:/SKRIPSI/audit_lanjutan/VALIDATION_AUDIT.md). Sesuai mandat audit, tidak ada pelatihan ulang yang dijalankan dan tidak ada berkas konfigurasi, data mentah, maupun hasil eksperimen yang diubah.

### Status Reproduktibilitas Keseluruhan: **TERBATAS / CONDITIONAL**
- **Reproduktibilitas Audit Hasil Eksisting:** **TINGGI** — seluruh prediksi OOF (`oof_predictions_fold_1..4.csv`, `oof_predictions_all.csv`) dan metrik (`metrics_fold_1..4.json`, `metrics_summary.json`) terrekonsiliasi 100% eksak.
- **Reproduktibilitas Eksekusi Ulang Penuh dari Awal (*End-to-End Clean Re-Run*):** **BERISIKO / PERLU PERBAIKAN** — karena tidak ada *lockfile* dependensi, skrip verifikasi sumber (`.xlsx`) saat ini akan gagal akibat korup pada berkas Excel di disk, model terlatih tidak disimpan, dan terdapat jeda modifikasi skrip di tengah eksekusi antar-fold.

---

## 2. Audit Lingkungan Komputasi & Manajemen Dependensi

**[FAKTA TERVERIFIKASI]**
1. **Lingkungan Aktif (`C:\SKRIPSI\.venv`):**
   - Python: `3.14.0`
   - `pandas==3.1.1`, `numpy==2.5.5`, `scikit-learn==1.9.1`, `xgboost==3.4.1`, `openpyxl==3.1.5`, `scipy==1.18.1`, `joblib==1.6.0`, `threadpoolctl==3.8.0`, `cloudpickle==3.1.3`.
   - Versi ini cocok 100% dengan catatan pada [AUDIT_TRAIL.md](file:///C:/SKRIPSI/05_Modeling/exp_cultivar_comparison/audit_trail/AUDIT_TRAIL.md#L10-L16).
2. **Ketiadaan Berkas Pengunci Dependensi:**
   - Pada root repositori `C:\SKRIPSI` maupun di `05_Modeling/exp_cultivar_comparison/`, **tidak ditemukan `requirements.txt`, `pyproject.toml`, `environment.yml`, ataupun `uv.lock`**. Jika repositori dikloning di mesin lain, versi pustaka (terutama `scikit-learn 1.9.1` dan `xgboost 3.4.1` pada `Python 3.14.0`) tidak terkunci secara otomatis.
3. **Direktori Eksperimen Kosong (`05_Modeling/exp_tabpfn_scenario_a/`):**
   - Ditemukan direktori `C:\SKRIPSI\05_Modeling\exp_tabpfn_scenario_a\.venv` (timestamp `2026-11-27`) tanpa satu pun skrip, konfigurasi, maupun hasil. Direktori ini merupakan artefak eksperimen terpisah/tertinggal dan tidak terhubung dengan `exp_cultivar_comparison`.

---

## 3. Audit Integritas Berkas Data Sumber (Temuan Kritis)

**[FAKTA TERVERIFIKASI]**
Pemeriksaan integritas biner dan checksum SHA-256 pada `02_Raw_Data/Dataset_03_Chiapas/` menghasilkan:

| Berkas Sumber | Ukuran (Byte) | SHA-256 | Status Pembacaan Saat Ini | Dampak terhadap Reproduktibilitas |
|---|---:|---|---|---|
| [Chiapas_Data.csv](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas_Data.csv) | 4.985.377 | `cca444fe64f7d6456c8e79f6470d0754cbb0ac59ff4e41e6fcaa944d35b79126` | **UTUH** (4.585 $\times$ 169, UTF-8 BOM valid) | `run_single_fold.py` membaca berkas ini secara langsung; eksperimen training tetap dapat dijalankan. |
| [Chiapas Field Data 2012-2018.xlsx](file:///C:/SKRIPSI/02_Raw_Data/Dataset_03_Chiapas/Chiapas%20Field%20Data%202012-2018.xlsx) | 9.321.405 | `43f25a065dc55760243fd52467715586321bc78ca4b2c9c63ebae4c437f43357` | **KORUP** (`zipfile.BadZipFile: Bad magic number for central directory`) | Berkas biner di disk mengandung urutan byte UTF-8 replacement `\xef\xbf\xbd` (termasuk di header dan *End-of-Central-Directory*). **`audit_data_verification.py` L13 (`pd.ExcelFile`) akan gagal/crash jika dijalankan ulang pada kondisi berkas saat ini.** |

**[INFERENSI]**
- Karena `audit_data_verification.py` sempat sukses menghasilkan `data_audit.json` pada `2026-11-22 18:52:59`, kerusakan biner pada `.xlsx` kemungkinan terjadi *setelah* eksekusi tersebut (sebelum/saat proses komitmen atau penyalinan berkas ke git). *[BELUM TERVERIFIKASI: kapan tepatnya kerusakan biner `.xlsx` terjadi karena hanya ada 1 commit yang menyertakan `.xlsx` tersebut (`0e7ba29`).]*

---

## 4. Ketertelusuran Eksekusi, Determinisme, & Portabilitas

### 4.1 Jejak Timestamp Eksekusi vs Modifikasi Kode

**[FAKTA TERVERIFIKASI]** Urutan `LastWriteTime` pada sistem berkas menunjukkan kronologi berikut pada `2026-11-22`:
1. `18:52:51` – `18:54:51`: Penulisan `audit_data_verification.py`, `data_audit.json`, `feature_specification.json`, `AUDIT_TRAIL.md`, `cultivar_preprocessor.py`, `pipeline_builder.py`, `experiment_config.json`.
2. `18:56:52`: `checkpoint_fold_1.json`, `metrics_fold_1.json`, `oof_predictions_fold_1.csv` selesai ditulis.
3. **`18:57:01` (9 detik setelah Fold 1 selesai):** `src/run_single_fold.py` dimodifikasi.
4. `18:57:24` – `18:58:12`: Fold 2, Fold 3, dan Fold 4 selesai berurutan, diikuti pembaruan `manifest.json` (`completed_at: 2026-11-22T18:58:12.161578`).
5. **`19:00:02`:** `src/orchestrator.py` dimodifikasi, lalu dijalankan untuk menghasilkan `oof_predictions_all.csv`, `metrics_summary.json`, `metrics_by_fold.csv`, `metrics_pooled_oof.csv`, dan `EXPERIMENT_REPORT.md` pada `19:00:12`.
6. `19:28:58`: Seluruh artefak di-commit sekaligus dalam commit Git `0e7ba29`.

**[INFERENSI & BATASAN]**
- Karena modifikasi `run_single_fold.py` pada `18:57:01` terjadi sebelum commit `0e7ba29`, **riwayat perubahan kode antara Fold 1 dan Fold 2–4 tidak tercatat di Git** (*uncommitted intermediate edit*).
- Namun demikian, verifikasi langsung membuktikan `oof_predictions_fold_1.csv` tetap cocok 100% dengan skema kolom, baseline `train_mean`, dan perhitungan metrik pada versi final `run_single_fold.py`.

### 4.2 Determinisme, Model Persistence, & Portabilitas

**[FAKTA TERVERIFIKASI]**
1. **Pengaturan Seed & Paralelisme:**
   - Kedua estimator memakai `random_state=42` (`pipeline_builder.py` L22, L33).
   - `RandomForestRegressor` memakai `n_jobs=-1` (jumlah thread bergantung pada jumlah core CPU mesin eksekusi), sedangkan `XGBRegressor` memakai `n_jobs=4`.
2. **Artefak Bobot Model Tidak Disimpan:**
   - `run_single_fold.py` tidak menyimpan file model terlatih (`.joblib` / `.pkl` / `.json` XGBoost). Hanya prediksi OOF, metrik, checkpoint, dan manifest yang tersimpan. Untuk melakukan inferensi pada data baru atau analisis *feature importance* / SHAP, model harus dilatih ulang.
3. **Mekanisme Idempotensi `orchestrator.py`:**
   - `orchestrator.py` L337–341 melewati setiap fold yang berstatus `"COMPLETED"` di `manifest.json`. Artinya, menjalankan ulang `orchestrator.py` saat ini **tidak melatih ulang model**, melainkan langsung memanggil `aggregate_and_evaluate_all()` dan menimpa `EXPERIMENT_REPORT.md` dengan teks template yang mengandung narasi bermasalah (lihat [VALIDATION_AUDIT.md](file:///C:/SKRIPSI/audit_lanjutan/VALIDATION_AUDIT.md#L96-L108)).
4. **Portabilitas Path & Impor Modul:**
   - Seluruh skrip (`audit_data_verification.py`, `run_single_fold.py`, `orchestrator.py`) meng-*hardcode* path absolut Windows `C:\SKRIPSI\...` dan mengandalkan impor lokal sejajar direktori `src/` (`from pipeline_builder import build_pipeline`), sehingga tidak portabel antar-OS atau antar-lokasi direktori tanpa penyuntingan path.
5. **Status Git Workspace:**
   - Folder `05_Modeling/exp_cultivar_comparison` sudah terlacak pada commit `0e7ba29`, sedangkan folder `audit_lanjutan/` saat ini masih berstatus *untracked* di Git.

---

## 5. Rekomendasi Peningkatan Reproduktibilitas (Opsional Sebelum Sidang)

1. **Bekukan Dependensi:** Simpan daftar paket aktual lingkungan aktif ke berkas `requirements.txt` (atau `pyproject.toml`) di root proyek agar versi `scikit-learn 1.9.1`, `xgboost 3.4.1`, dan `pandas 3.1.1` terdokumentasi resmi.
2. **Pulihkan Salinan Asli `.xlsx` (Jika Diperlukan Audit Berkas Excel):** Salinan `Chiapas Field Data 2012-2018.xlsx` yang ada di disk saat ini rusak pada struktur ZIP-nya; jika `audit_data_verification.py` hendak dijalankan ulang, pulihkan berkas `.xlsx` asli dari sumber CIMMYT atau sesuaikan skrip agar tidak bergantung pada `.xlsx` yang rusak.
3. **Perbaiki Template di `orchestrator.py` Sebelum Mengregenerasi Laporan:** Karena `orchestrator.py` menimpa `EXPERIMENT_REPORT.md`, perbaiki teks template di `orchestrator.py` L190–268 (atau nonaktifkan penimpaan otomatis laporan) sebelum menjalankan skrip tersebut kembali.
4. **Commit Artefak `audit_lanjutan/`:** Setelah meninjau seluruh dokumen audit di `C:\SKRIPSI\audit_lanjutan\`, lakukan `git add` dan `git commit` agar jejak audit terekam permanen di repositori.
