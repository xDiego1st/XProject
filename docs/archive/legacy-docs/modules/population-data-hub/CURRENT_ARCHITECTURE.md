# 04. Current Architecture — Arsitektur Database & Alur Data Saat Ini

---

## 1. Gambaran Umum Arsitektur Saat Ini

Arsitektur SIDAK saat ini bersifat **Form-Centric** (berpusat pada hasil pengisian formulir survei `form_answers`). Seluruh entitas bisnis — bangunan, alamat, kepemilikan, PBB, PDAM, Kartu Keluarga, dan profil penduduk — lahir sebagai dokumen JSONB tunggal di dalam `form_answers.answers`, lalu diproyeksikan secara parsial ke beberapa tabel turunan.

```mermaid
flowchart TB
    subgraph CAPTURE["Layer Input & Form Dinamis"]
        FORMS["forms (id=1: data-warga-pku)"]
        FA["form_answers (72.331 rows, JSONB answers)"]
        MEDIA["media (151.044 files)"]
        FORMS --> FA
        FA -.-> MEDIA
    end

    subgraph EXT["Ekstensi Survei (Hasil Rebuild Sebelumnya)"]
        LOC["form_answer_locations (72.331, PostGIS)"]
        WF["form_answer_workflow_states (72.331)"]
        WFH["form_answer_workflow_histories (219.121)"]
        BLK["form_answer_blocks (2.070)"]
        ANM["form_answer_anomalies (3.588)"]
        MB["map_blocks (1.933, Polygon)"]
        FA --> LOC
        FA --> WF
        FA --> WFH
        FA --> BLK
        FA --> ANM
        BLK --> MB
    end

    subgraph POP_FLAT["Proyeksi Kependudukan Saat Ini (Flat)"]
        KKS["kks (53.058)"]
        KKA["kk_anggotas (174.309)\n[Identitas + Kontak + KK + Alamat + Profil + Riwayat JSONB]"]
        TNIK["temporary_niks (357)"]
        BO["building_owners (0 - Broken)"]
        BOR["building_owner_records (0 - Broken)"]
        FA --> KKA
        KKS --> KKA
        FA -.-> BOR
        BO -.-> BOR
    end

    subgraph OPD["Integrasi OPD Saat Ini (Loose NIK String)"]
        ODS["opd_data_sources (2)"]
        IDO["integrasi_data_opd (9.264, UNIQUE nik+opd_id)"]
        IDX["integrasi_opd_search_index (27.669)"]
        ODS --> IDO
        ODS --> IDX
        FA --> IDX
        KKA -. "string match nik" .-> IDO
    end

    subgraph ANALYTICS["Read Layer"]
        MV["5 Materialized Views"]
        CV["6 Compatibility Views (survey_*)"]
        FA --> MV
        LOC --> MV
        FA --> CV
    end
```

---

## 2. Alur Data Saat Ini

1. **Pengisian Survei (Mobile API / Web Livewire):**
   - Data disimpan ke `form_answers.answers` (JSONB) dan foto ke `media`.
   - `FormAnswer::booted()` membuat/memperbarui `form_answer_locations` & `form_answer_workflow_states`.
   - `FormAnswerObserver` menjalankan sanitasi koordinat, `SyncBlockAction` (matching ke `map_blocks` via PostGIS), `DetectAnomalyAction`, dan `NotifyWhatsAppAction`.
   - Controller/Livewire secara sinkron memanggil `SurveyHelper::moveNikToNewSurvey()` (jika NIK sudah ada di survei lain), `syncKkFromAnswer()`, dan `syncBuildingOwnership()`.
2. **Perpindahan Penduduk (Saat Ini — Bermasalah):**
   - Jika NIK ditemukan di `form_answer_id` lama, `moveNikToNewSurvey()` memindahkan `kk_anggotas.survey_answer_id` ke ID baru, menambahkan teks log ke `kk_anggotas.riwayat_menetap`, lalu **menghapus NIK tersebut dari JSON `form_answers.answers` lama** dan mengubah `status_hunian` bangunan lama menjadi `Tidak Dihuni` jika KK habis.
3. **Integrasi OPD:**
   - `DailyOpdSyncCommand` / `OpdIntegrationService` mengambil daftar NIK dari `kk_anggotas` (`eligibleForOpdSync`), memanggil API OPD, lalu menyimpan hasil terakhir ke `integrasi_data_opd` (`ON CONFLICT (nik, opd_id) DO UPDATE`) dan mengindeks facet ke `integrasi_opd_search_index`.

---

## 3. Kekuatan Arsitektur Saat Ini (Yang Wajib Dipertahankan)

1. **Pemisahan Spasial & Workflow** (`form_answer_locations`, `form_answer_workflow_states`, `form_answer_workflow_histories`, `form_answer_blocks`, `form_answer_anomalies`) sudah sangat baik dan bersih.
2. **Infrastruktur GIS/PostGIS** (`point_koordinat` GIST index, `map_blocks`, `kelurahan_boundaries`, MVT) sudah production-grade.
3. **Infrastruktur Konektor OPD** (`opd_data_sources` dengan enkripsi kredensial, `opd_sync_runs`, `opd_callback_events`, Circuit Breaker, `integrasi_opd_search_index`) sudah sangat solid sebagai pondasi konektor.
4. **Materialized Views & Row-Level Security** (`HasRowLevelSecurity`, `ScopedQuery`, 5 MV dashboard) memberikan performa tinggi dan kontrol akses per wilayah.

---

## 4. Keterbatasan Struktural Terhadap Visi Population Data Hub

| Aspek | Kondisi Saat Ini | Dampak terhadap Population Data Hub |
|---|---|---|
| **Entitas Penduduk** | Tidak ada tabel `persons`; penduduk = baris di `kk_anggotas` | Satu orang tidak bisa eksis tanpa survei/KK (41 NIK OPD tidak punya entitas master); rawan duplikasi (17 NIK duplikat). |
| **Entitas Bangunan** | Melekat 1:1 di `form_answers` JSONB; `building_owners*` rusak (0 baris) | Bangunan yang disurvei ulang di tahun berikutnya menciptakan "bangunan baru" terpisah; 6.882 bangunan multi-KK sulit dianalisis lintas waktu. |
| **Integritas Bukti Survei** | `moveNikToNewSurvey()` mengubah JSON `form_answers` lama | Histori survei lapangan rusak/terhapus; tidak audit-compliant. |
| **Histori Temporal** | Hanya berupa string bebas di `riwayat_menetap` JSONB; tidak ada histori KK, pekerjaan, pendidikan, atau OPD | Tidak bisa menjawab pertanyaan analitik seperti *"di mana warga X tinggal tahun lalu?"* atau *"bagaimana perubahan status PBB warga X?"*. |
| **Kualitas & Tipe Data** | `tgl_lahir` VARCHAR campur format; `kelurahan`/`kecamatan` teks mentah di `kk_anggotas`; `survey_answer_id` redundan | Query umur/filter wilayah lambat & rentan mismatch; beban maintenance dual-kolom. |
| **Tata Kelola Lintas OPD** | Tidak ada provenance standar & tidak ada tabel konflik data | Tidak bisa membedakan data terverifikasi Dukcapil vs input surveyor vs data OPD bila terjadi perbedaan nama/NIK/alamat. |
