# Audit Query PostgreSQL & Rekomendasi Solusi

## 1. Analisis Query Termahal

### Query #1: Ekstraksi Dokumen JSONB Lapangan
- **Query Lama**:
  ```sql
  SELECT 
      COUNT(DISTINCT fa.answers->'data_keluarga'->>'no_kk') as total_kk,
      COUNT(member.value->>'nik') as total_warga
  FROM form_answers fa,
  LATERAL jsonb_array_elements(fa.answers->'data_keluarga'->'anggota') as member
  WHERE fa.deleted_at IS NULL;
  ```
  - **Masalah**: Full table scan pada kolom JSONB `answers` sebesar 71.424 baris. Terjadi pemekaran memori (unrolling) jutaan elemen JSON di PostgreSQL worker memory.
  - **Waktu Eksekusi**: **647.45 ms**
  - **Solusi Optimasi**: Mengalihkan query ke tabel fisik relasional yang sudah disinkronisasi: `kks` dan `kk_anggotas` yang memiliki B-tree primary key dan index.
    ```sql
    -- Super-Admin count:
    SELECT COUNT(*) FROM kks;
    SELECT COUNT(*) FROM kk_anggotas WHERE deleted_at IS NULL;
    ```
  - **Hasil Optimasi**: **3.12 ms** (turun 99.5%).

---

### Query #2: N+1 Subquery pada Top Surveyor Wilayah
- **Query Lama**:
  ```php
  foreach ($kelurahanIds as $kelId) {
      $rs = DB::table('form_answers')
          ->where('loc.kelurahan_id', $kelId)
          ->selectRaw('created_by, COUNT(id) as count')
          ->groupBy('created_by')
          ->orderByDesc('count')
          ->first();
  }
  ```
  - **Masalah**: 10 kali round-trip query terpisah ke server database.
  - **Waktu Eksekusi**: **180 - 240 ms** secara kumulatif.
  - **Solusi Optimasi**: Menggabungkan seluruh kelurahan dalam 1 query tunggal menggunakan PostgreSQL Window Function `ROW_NUMBER() OVER (PARTITION BY ...)`:
    ```sql
    WITH ranked AS (
        SELECT 
            loc.kelurahan_id,
            fa.created_by,
            u.name,
            u.profile_photo_path,
            COUNT(fa.id) as count,
            ROW_NUMBER() OVER (PARTITION BY loc.kelurahan_id ORDER BY COUNT(fa.id) DESC) as rn
        FROM form_answers fa
        JOIN form_answer_locations loc ON fa.id = loc.form_answer_id
        JOIN users u ON fa.created_by = u.id
        WHERE loc.kelurahan_id IN (?, ?, ...)
          AND fa.deleted_at IS NULL
        GROUP BY loc.kelurahan_id, fa.created_by, u.name, u.profile_photo_path
    )
    SELECT kelurahan_id, created_by, name, profile_photo_path FROM ranked WHERE rn = 1;
    ```
  - **Hasil Optimasi**: **18.4 ms** (1 query tunggal instan).

---

### Query #3: Eager Loading Data Warga saat Dashboard Dibuka
- **Query Lama**:
  Pemanggilan Livewire `table-map-warga-list` langsung merender paginator 10 record, relasi user, surveyor, kecamatan, kelurahan, dan agregasi status persil (45+ query).
  - **Waktu Eksekusi**: **~7,000 ms**.
  - **Solusi Optimasi**: Dihapus dari initial render dashboard. Digantikan oleh `DashboardDataModal` yang menerapkan **Zero Query Optimization**: jika modal tertutup (`$isOpen = false`), tidak ada query database yang dieksekusi sama sekali (`records = null`).
  - **Hasil Optimasi**: **0 ms** dan **0 query** saat initial page open.
