# Application Dependency Audit (Runtime Code References)

## 1. Domain Models
- **Legacy Models**:
  - `App\Models\Survey`: Berisi relasi ke sections, fields, surveyAnswers.
  - `App\Models\SurveySection`: Relasi ke survey dan surveyFields.
  - `App\Models\SurveyField`: Relasi ke section, parent field, select options.
  - `App\Models\SurveyAnswer`: Relasi ke creator, kelurahan, blocks, kkAnggotas, anomalies. Mengelola scope `forActor`, `hasKoordinat`.
  - `App\Models\SurveyHasBlock`: Pivot table antara survey_answers dan map_blocks.
  - `App\Models\SurveyAnswerAnomaly`: Mencatat anomali koordinat kelurahan.
- **Modern / Target Form Models**:
  - `App\Models\DinamisForm\Form`: Master definisi form.
  - `App\Models\DinamisForm\FormSection`: Section dinamis.
  - `App\Models\DinamisForm\FormField`: Field dinamis dengan support validation, layout_config, custom_conditions.
  - `App\Models\DinamisForm\FormAnswer`: Entitas utama hasil pengisian form.
  - `App\Models\DinamisForm\FormStatus`: Master status dinamis per form.
  - *New Models*: `FormAnswerLocation`, `FormAnswerWorkflowState`, `FormAnswerWorkflowHistory`, `FormAnswerBlock`, `FormAnomalyRule`, `FormAnswerAnomaly`, `DataImportBatch`.

## 2. API Controllers & Endpoints
- `App\Http\Controllers\Api\SurveyController`:
  - Digunakan oleh mobile client untuk endpoint `/api/v1/surveys/{slug}`, `/create`, `/update/{id}`, `/detail/{id}`, `/data/list`, `/data/all`.
  - Mengelola query GIS `/api/maps/{slug}/koordinat/list`, `/detail/data`, `/search-ids`.
  - Digunakan oleh `MapDataController` dan `InternalMapDataProviderController`.
  - *Keputusan Arsitektur*: Pertahankan controller ini sebagai adapter layer yang mengonsumsi `Form`, `FormAnswer`, `FormAnswerLocation`, dan `FormAnswerWorkflowState` sehingga response JSON, field casing, format koordinat, dan status codes 100% kompatibel dengan mobile client!
- `App\Http\Controllers\Api\Maps\MapDataController`:
  - Mengelola endpoint peta eksternal (`/api/external-maps/...`).
  - Menggunakan query koordinat dan verifikasi.
- `App\Http\Controllers\Internal\InternalMapDataProviderController`:
  - Menyediakan MVT tile `public.map_blocks_mvt(z, x, y)` dan data peta untuk `/kependudukan` dan `/map-view`.

## 3. Livewire Components
- `App\Livewire\Data\TableMapWargaList`: Tabel Data Survey Warga (`/data/persil/all/list`).
- `App\Livewire\Data\TableSurveyAnomalyList`: Tabel Anomali (`/data/anomali/all/list`).
- `App\Livewire\Data\TableWargaList`: Tabel Anggota Keluarga (`/data/warga/all/list`).
- `App\Livewire\Page\Login\PageDetailBlokSurvey`: Detail Survey & Aksi Approval/Rejection (`/data/persil/detail/{id}`).
- `App\Livewire\Page\Login\PageFormSurveyAnswer`: Form pengisian/edit survey.
- `App\Livewire\Public\SpatialMapPage`: Halaman Peta CCTV Spasial.
- `App\Livewire\Partials\SidebarCounterBadge`: Penghitung badge sidebar berdasarkan model dan scope.
- `App\Livewire\System\DinamisForm\Service\ServiceStatusManager`: Pengaturan Status & Alur SOP Layanan.
- `App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder`: Visual builder skema form.

## 4. Background Jobs & Console Commands
- `App\Jobs\DetectSurveyAnomalyJob`: Mendeteksi titik survey di luar poligon kelurahan.
- `App\Jobs\SyncSurveyAnswerBlocksJob`: Menghubungkan titik survey ke map_block poligon.
- `App\Console\Commands\DetectSurveyAnomalies`: Artisan command deteksi anomali massal.
- `App\Console\Commands\SyncSurveyBlocks`: Sinkronisasi relasi blok massal.
- `App\Console\Commands\SyncSurveyCoordinates`: Normalisasi koordinat lat/lng.
- `App\Console\Commands\RefreshMaterializedViewsSurveyor`: Refresh materialized views dashboard.

## 5. View Templates & Sidebar
- `config/sidebar.php`: Konfigurasi navigasi sidebar mengaitkan model counter dan parameter rute.
- `resources/views/livewire/page/login/page-detail-blok-survey.blade.php`: Tampilan detail data persil dan tombol persetujuan/penolakan.
- `resources/views/livewire/data/table-map-warga-list.blade.php`: Blade tabel data survey.
- `resources/views/livewire/data/table-survey-anomaly-list.blade.php`: Blade tabel anomali survey.
