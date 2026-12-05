# Modul Manajemen Data Spasial & Polygon Blok Bangunan (Map Blocks) SIDAK

## Ringkasan Modul
Modul **Geospatial Data Management** pada aplikasi SIDAK (Pendataan Terpadu Masyarakat Kota Pekanbaru) menyediakan antarmuka terpadu dan arsitektur backend untuk mengelola data spasial polygon blok bangunan (`map_blocks`). Data polygon blok ini menjadi referensi spasial primer untuk menghubungkan titik koordinat survei pendataan warga (`form_answer_locations.point_koordinat`) dengan blok bangunan fisik di lapangan (`form_answer_blocks`).

Modul ini menggantikan proses impor manual berbasis command CLI (`ImportGeojsonBlocks.php` dan `ImportSHPBlocks.php`) dengan wizard interaktif berbasis web yang dilengkapi validasi multi-level, pemetaan atribut dinamis, rekonsiliasi toponimi wilayah, deteksi duplikasi spasial, eksekusi batch asinkron, dan audit trail lengkap.

---

## Indeks Dokumentasi

1. [01. Kebutuhan Sistem & PRD](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/01-requirements.md)
2. [02. Audit Arsitektur Existing](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/02-existing-architecture-audit.md)
3. [03. Desain Basis Data & Skema](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/03-database-design.md)
4. [04. Alur Kerja Impor GeoJSON](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/04-import-workflow.md)
5. [05. Rekonsiliasi & Pemetaan Wilayah](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/05-region-mapping.md)
6. [06. Deteksi Duplikasi & Resolusi Konflik](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/06-duplicate-detection.md)
7. [07. Alur Kerja Ekspor GeoJSON](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/07-export-workflow.md)
8. [08. Sinkronisasi Relasi Spasial Form Answers](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/08-spatial-relationship.md)
9. [09. Matriks Hak Akses & Perizinan (IAM)](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/09-permissions.md)
10. [10. Pengujian Otomatis & Verifikasi](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/10-testing.md)
11. [11. Panduan Deployment & Operasional](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/geospatial-data-management/11-deployment.md)

---

## Diagram Arsitektur Modul

```mermaid
graph TD
    User["Administrator / Super Admin"] -->|Upload GeoJSON / Kelola Data| UI["Livewire Admin UI (MapBlockManager)"]
    
    subgraph UI_Tabs ["Antarmuka Tab Admin"]
        Tab1["1. Overview & Statistik"]
        Tab2["2. Data Polygon (Tabel & Detail)"]
        Tab3["3. Wizard Impor GeoJSON (7 Tahap)"]
        Tab4["4. Riwayat & Audit Impor"]
        ModalSync["Modal Sinkronisasi Relasi Spasial"]
    end
    UI --> UI_Tabs

    subgraph Service_Layer ["Spatial Service Layer"]
        GeoParser["GeoJsonParserService<br/>(Validasi JSON, CRS, BBox, Stream)"]
        SpatialVal["SpatialValidationService<br/>(PostGIS ST_IsValid, Hash, Deduplication)"]
        RegionRecon["RegionReconciliationService<br/>(Exact, Fuzzy, Prefix Normalization)"]
        ImportSvc["MapBlockImportService<br/>(Wizard Orchestration & Batch Processing)"]
        ExportSvc["MapBlockExportService<br/>(RFC 7946 GeoJSON Stream & Filter)"]
        SyncSvc["MapBlockSpatialSyncService<br/>(ST_Intersects fal.point_koordinat)"]
    end

    Tab3 --> ImportSvc
    Tab2 --> ExportSvc
    ModalSync --> SyncSvc

    ImportSvc --> GeoParser
    ImportSvc --> SpatialVal
    ImportSvc --> RegionRecon

    subgraph Database_PostGIS ["PostgreSQL + PostGIS"]
        T_Batches[("map_block_import_batches")]
        T_Items[("map_block_import_items")]
        T_Mappings[("map_block_import_mappings")]
        T_Blocks[("map_blocks<br/>(geom: Polygon, EPSG:4326)")]
        T_Pivot[("form_answer_blocks<br/>(form_answer_id, map_block_id)")]
        T_Locs[("form_answer_locations<br/>(point_koordinat)")]
    end

    ImportSvc -->|Catat Sesi| T_Batches
    ImportSvc -->|Catat Item Feature| T_Items
    ImportSvc -->|Simpan Preset| T_Mappings
    ImportSvc -->|Insert Safe / DO NOTHING| T_Blocks
    
    SyncSvc -->|ST_Intersects| T_Blocks
    SyncSvc -->|ST_Intersects| T_Locs
    SyncSvc -->|Insert Mapping| T_Pivot
    ExportSvc -->|Read geom as GeoJSON| T_Blocks
```
