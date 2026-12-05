# 04. Alur Kerja Impor GeoJSON (7-Stage Wizard)

## Diagram Alur Impor

```mermaid
sequenceDiagram
    actor Admin as Administrator
    participant UI as Livewire Wizard
    participant Job as Background Queue Job
    participant Svc as MapBlockImportService
    participant DB as PostgreSQL / PostGIS

    Admin->>UI: 1. Unggah berkas GeoJSON (.geojson / .json)
    UI->>Svc: Validasi MIME & Struktur Dasar
    Svc-->>UI: 2. Laporan Analisis (Jumlah Feature, Polygon/MultiPolygon, BBox)
    
    Admin->>UI: 3. Konfigurasi Pemetaan Field (Atribut -> Kolom DB)
    UI->>Svc: Muat / Simpan Preset Mapping

    Admin->>UI: 4. Rekonsiliasi Wilayah (Kecamatan & Kelurahan SIDAK)
    Svc-->>UI: Rekomendasi Hasil Exact & Fuzzy Matching

    Admin->>UI: 5. Uji Validasi & Deteksi Duplikasi
    Svc->>DB: Periksa unique_hash & PostGIS ST_Equals
    Svc-->>UI: 6. Pratinjau Feature & Visual MapLibre

    Admin->>UI: 7. Konfirmasi Strategi (Insert Only / Update Metadata)
    UI->>Job: Dispatch ProcessMapBlockImportJob
    Job->>DB: Eksekusi Batch Transaksional (Chunked INSERT)
    Job-->>UI: Realtime Progress Update & Rangkuman Hasil
```

## Detail Tahapan Wizard
1. **Tahap 1 — Upload**: Berkas disimpan ke private storage `storage/app/private/map_blocks/imports/`.
2. **Tahap 2 — Analisis**: Membaca feature collection tanpa menyimpan ke database. Menghitung polygon valid, geometri kosong, dan boundary box.
3. **Tahap 3 — Field Mapping**: Memilih sumber nama blok, RW, RT, serta memilih properti yang disimpan ke kolom JSONB `properties`.
4. **Tahap 4 — Rekonsiliasi Wilayah**: Memetakan teks wilayah GeoJSON ke master wilayah resmi Kota Pekanbaru.
5. **Tahap 5 — Validasi & Duplikasi**: Mengelompokkan setiap feature ke kategori: *Siap Diimpor*, *Duplikat Identik*, *Konflik Metadata*, *Geometri Invalid*, atau *Di Luar Wilayah*.
6. **Tahap 6 — Preview**: Administrator meninjau tabel pratinjau dengan filter status dan peta interaktif.
7. **Tahap 7 — Konfirmasi & Eksekusi**: Menjalankan impor batch (sinkron untuk file kecil atau via queue Laravel untuk file besar).
