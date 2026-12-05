# 08. Sinkronisasi Relasi Spasial Form Answers

## 1. Hubungan Pendataan Warga & Blok Bangunan
Sistem SIDAK menghubungkan titik koordinat survei warga (`form_answer_locations.point_koordinat`) dengan blok bangunan fisik (`map_blocks.geom`) melalui tabel perantara `form_answer_blocks`:
- `form_answer_id` (FK `form_answers.id`)
- `form_id` (FK `forms.id`)
- `map_block_id` (FK `map_blocks.id`)
- Constraint unik: `(form_answer_id, map_block_id)` mencegah duplikasi mapping.

## 2. Query Spasial PostGIS
Pencocokan lokasi menggunakan fungsi PostGIS `ST_Intersects`:
```sql
INSERT INTO form_answer_blocks (form_answer_id, form_id, map_block_id, created_at, updated_at)
SELECT
    fal.form_answer_id,
    fal.form_id,
    mb.id,
    NOW(),
    NOW()
FROM form_answer_locations fal
JOIN map_blocks mb
  ON ST_Intersects(mb.geom, fal.point_koordinat::geometry)
WHERE fal.deleted_at IS NULL
ON CONFLICT (form_answer_id, map_block_id) DO NOTHING;
```

## 3. Fitur Re-Sync Mandiri (On-Demand)
Untuk memastikan data pendataan lama terhubung ketika polygon baru diimpor:
- Disediakan tombol **"Sinkronisasi Ulang Relasi Spasial"** pada antarmuka admin.
- Dilengkapi mode **Dry Run (Simulasi)**: Menampilkan jumlah titik survei yang saat ini belum terhubung dengan blok, dan berapa yang akan terhubung jika proses dijalankan.
- Tidak menghapus relasi yang sudah ada; hanya menambahkan relasi baru secara aman (`ON CONFLICT DO NOTHING`).
