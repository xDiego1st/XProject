# Map & GIS Refactoring Architecture

## 1. Universal Spatial Separation Design
Dalam arsitektur lama, kolom koordinat dan PostGIS disimpan langsung di tabel jawaban survey (`survey_answers.koordinat`, `survey_answers.point_koordinat`). Pendekatan ini membebani form non-spasial (seperti permohonan administrasi atau survei kepuasan).

Pada arsitektur baru, data spasial dipisahkan ke dalam tabel ekstensi:
`form_answer_locations`

### Struktur Tabel `form_answer_locations`
- `id` (bigserial primary key)
- `form_answer_id` (foreign key ke `form_answers(id)` on delete cascade)
- `form_id` (foreign key ke `forms(id)`)
- `kelurahan_id` (foreign key ke `kelurahans(id)`)
- `kecamatan_id` (foreign key ke `kecamatans(id)`)
- `koordinat` (string latitude, longitude untuk tampilan cepat)
- `point_koordinat` (`geometry(Point, 4326)` dengan PostGIS GiST index)
- `survey_answer_id` (stored generated column for backward-compat)

---

## 2. Universal Block Relation: `form_answer_blocks`
Menggantikan tabel `survey_has_blocks`.
- Tabel ini menghubungkan entitas jawaban form apa pun dengan poligon `map_blocks`.
- Relasi many-to-many atau one-to-many antar jawaban dan blok wilayah.
- Dilengkapi spatial query helper: `MapBlockService::syncAnswerBlocks($answer, $point)` yang mengevaluasi relasi geometris via PostGIS `ST_Intersects` atau `ST_Contains`.

---

## 3. High Performance Vector Tile (MVT) Rendering
- Endpoint: `/api/tiles/blocks/{z}/{x}/{y}.pbf`
- Menggunakan fungsi native PostgreSQL `ST_AsMVT` dan `ST_TileEnvelope`.
- Menghasilkan representasi binary protobuf dari 1,933 blok poligon secara instan (< 100ms) tanpa membebani memori PHP runtime.
