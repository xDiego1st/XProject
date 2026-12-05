# 06. Deteksi Duplikasi & Resolusi Konflik

## Lapisan Deteksi Duplikasi

```mermaid
graph TD
    Feature["Feature GeoJSON Baru"] --> HashCheck["Lapisan 1: Pengecekan unique_hash"]
    HashCheck -- Hash Ditemukan --> DupIdentical["Kategori: Duplikat Identik<br/>(Lewati Otomatis)"]
    HashCheck -- Hash Baru --> InternalCheck["Lapisan 2: Duplikasi Internal File"]
    InternalCheck -- Sudah Ada di File --> DupInternal["Kategori: Duplikat Internal File<br/>(Lewati)"]
    InternalCheck -- Unik di File --> SpatialCheck["Lapisan 3: PostGIS ST_Equals Geometri"]
    
    SpatialCheck -- Geometri Sama --> MetaCheck{"Apakah RW, RT, atau Nama Blok Berbeda?"}
    MetaCheck -- Ya --> MetaConflict["Kategori: Konflik Metadata<br/>(Opsi Update Metadata jika Diizinkan)"]
    MetaCheck -- Tidak --> DupSpatial["Kategori: Duplikat Spasial Identik"]
    
    SpatialCheck -- Geometri Berbeda --> Ready["Kategori: Siap Diimpor (Baru)"]
```

## Kategori Validasi & Penanganan
1. **Ready**: Polygon baru yang valid secara spasial dan toponimi.
2. **Duplicate Identical**: Hash atau geometri identik yang sudah tersimpan di database. Default: *Dilewati (Skip)*.
3. **Duplicate Internal**: Feature yang berulang di dalam berkas impor yang sama. Default: *Dilewati (Skip)*.
4. **Metadata Conflict**: Geometri sama dengan polygon yang ada di database, tetapi terdapat perbedaan metadata (nama blok, RW, RT, atau properti).
5. **Invalid Geometry**: Geometri tidak valid menurut standar PostGIS `ST_IsValid` (self-intersection, loop terbuka).
6. **Unrecognized Region**: Wilayah yang belum dipetakan ke master kecamatan/kelurahan SIDAK.
7. **Out of Bounds**: Titik koordinat berada di luar batas wilayah geografis Kota Pekanbaru (Lat 0.30 - 0.75, Lng 101.20 - 101.65).
