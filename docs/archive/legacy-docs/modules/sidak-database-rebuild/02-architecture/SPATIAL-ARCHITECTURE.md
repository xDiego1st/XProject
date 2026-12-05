# Spatial Architecture & GIS Integration (PostGIS)

## 1. Arsitektur Spasial PostgreSQL / PostGIS
SIDAK memanfaatkan ekstensi PostGIS native pada database PostgreSQL untuk mengelola titik persil bangunan dan poligon blok wilayah.

### A. Tipe Data Geometri & Proyeksi Spasial
- **Titik Koordinat**:
  - Kolom: `form_answer_locations.point_koordinat`
  - Tipe: `geography(Point, 4326)`
  - SRID: `4326` (WGS 84 lat/long)
  - Index: GiST Spatial Index (`idx_form_answer_locations_point_gist`)
- **Poligon Blok Persil**:
  - Tabel: `map_blocks`
  - Kolom: `geom`
  - Tipe: `geometry(MultiPolygon, 4326)`
  - Index: GiST Spatial Index (`map_blocks_geom_idx`)
- **Poligon Batas Kelurahan**:
  - Tabel: `kelurahan_boundaries`
  - Kolom: `geom`
  - Tipe: `geometry(MultiPolygon, 4326)`
  - Index: GiST Spatial Index

---

## 2. Relasi Jawaban Form dengan Blok Spasial (`form_answer_blocks`)
Alih-alih mengandalkan tabel lama `survey_has_blocks`, relasi disimpan dalam tabel generik `form_answer_blocks`:
- Relasi N-ke-N antara `form_answers` dan `map_blocks`.
- Sinkronisasi spasial dilakukan dengan mengevaluasi kondisi `ST_Contains(b.geom, loc.point_koordinat::geometry)`.

---

## 3. Optimasi Map Vector Tiles (MVT) `map_blocks_mvt`
Fungsi native PostgreSQL `map_blocks_mvt(z, x, y, only_with_form)` diperbarui untuk mengagregasi data langsung dari `form_answer_locations`:

```sql
CREATE OR REPLACE FUNCTION public.map_blocks_mvt(
    z integer,
    x integer,
    y integer,
    only_with_survey boolean DEFAULT true
)
RETURNS bytea
LANGUAGE sql
STABLE
PARALLEL SAFE
AS
$$
WITH
bounds AS (
    SELECT ST_TileEnvelope(z, x, y) AS geom_webmerc
),
bounds_4326 AS (
    SELECT ST_Transform(geom_webmerc, 4326) AS geom_4326, geom_webmerc
    FROM bounds
),
blk AS (
    SELECT
        b.id,
        b.kecamatan_slug,
        b.kelurahan_slug,
        b.block_name,
        b.unique_hash,
        b.geom,
        COUNT(loc.id) AS survey_count,
        CASE
            WHEN COUNT(loc.id) = 0 THEN 'white'
            WHEN COUNT(loc.id) = 1 THEN 'green'
            ELSE 'blue'
        END AS status_overlay
    FROM map_blocks b
    LEFT JOIN form_answer_locations loc
          ON loc.point_koordinat IS NOT NULL
         AND ST_Contains(b.geom, loc.point_koordinat::geometry)
    JOIN bounds_4326 bnd
          ON ST_Intersects(b.geom, bnd.geom_4326)
    GROUP BY
        b.id, b.kecamatan_slug, b.kelurahan_slug, b.block_name, b.unique_hash, b.geom
),
...
SELECT ST_AsMVT(mvtgeom, 'blocks', 4096, 'geom') AS tile
FROM mvtgeom;
$$;
```
Fungsi ini menghasilkan binary protobuf MVT berkecepatan tinggi langsung dari PostgreSQL tanpa beban overhead pada runtime PHP.
