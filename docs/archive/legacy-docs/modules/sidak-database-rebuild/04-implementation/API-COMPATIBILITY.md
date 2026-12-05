# Mobile & External API Backward Compatibility Guide

## 1. Overview
Aplikasi mobile Surveyor dan integrasi sistem eksternal (Peta Tematik, OPD, MVT Vector Tiles) tetap berkomunikasi menggunakan endpoint dan payload yang sama persis seperti sebelum restrukturisasi database. Tidak ada perubahan URL, struktur JSON request, maupun struktur JSON response.

---

## 2. API Contract Inventory & Verification

| Endpoint | Method | Middleware | Sumber Data Baru | Status Kompatibilitas |
|---|---|---|---|---|
| `/api/v1/surveys/{slug}` | `GET` | `auth:sanctum` | `forms`, `form_sections`, `form_fields` | 100% Identik |
| `/api/v1/surveys/{slug}/create` | `POST` | `auth:sanctum` | `form_answers`, `form_answer_locations` | 100% Identik |
| `/api/v1/surveys/{slug}/detail/{id}` | `GET` | `auth:sanctum` | `form_answers`, `form_answer_locations`, `workflowState` | 100% Identik |
| `/api/v1/surveys/{slug}/update/{id}` | `POST` | `auth:sanctum` | `form_answers`, `form_answer_locations` | 100% Identik |
| `/api/v1/surveys/{slug}/delete/{id}` | `DELETE`| `auth:sanctum` | `form_answers` (soft delete) | 100% Identik |
| `/api/v1/surveys/{slug}/data/list` | `GET` | `auth:sanctum` | `form_answers` (scoped to user) | 100% Identik |
| `/api/maps/{slug}/koordinat/list` | `GET` | `check.token` | `form_answer_locations` | 100% Identik |
| `/api/maps/{slug}/detail/data` | `GET` | `check.token` | `form_answers` | 100% Identik |
| `/api/maps/{slug}/koordinat/search-ids`| `GET` | `check.token` | `form_answers.id` | 100% Identik |
| `/api/external-maps/polygon/list-all` | `GET` | `check.token` | `map_blocks` | 100% Identik |
| `/api/external-maps/koordinat/list` | `GET` | `check.token` | `form_answer_locations` | 100% Identik |
| `/api/map-v2/viewport/markers` | `GET` | Public/App | `form_answer_locations`, `workflowState` | 100% Identik |
| `/api/tiles/blocks/{z}/{x}/{y}.pbf` | `GET` | Public | PostGIS `ST_AsMVT` dari `map_blocks` | 100% Identik |

---

## 3. PostGIS Generated Columns Strategy
Untuk mendukung query SQL mentah bawaan mobile atau third-party reporting yang mengharapkan nama kolom lama, kolom-kolom berikut dibuat sebagai generated stored column di PostgreSQL:
- `form_answers.survey_id` (GENERATED ALWAYS AS `form_id` STORED)
- `form_answer_locations.survey_answer_id` (GENERATED ALWAYS AS `form_answer_id` STORED)
- `form_answer_blocks.survey_answer_id` (GENERATED ALWAYS AS `form_answer_id` STORED)
- `form_answer_anomalies.survey_answer_id` (GENERATED ALWAYS AS `form_answer_id` STORED)

Ini menjamin performa query indeks maksimal tanpa overhead aplikasi.
