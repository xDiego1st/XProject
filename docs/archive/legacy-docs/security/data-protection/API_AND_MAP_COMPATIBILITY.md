# Rancangan Kompatibilitas API & GIS Map View

Dokumen ini menjamin bahwa seluruh endpoint REST API (Mobile Surveyor, Web Internal, OPD Callback) dan modul **GIS Map View** tetap berjalan tanpa regresi fungsi, sekaligus menutup kebocoran NIK dan Nomor KK plaintext.

---

## 1. Audit Endpoint API & Map View Saat Ini

| Endpoint / Controller | Perilaku Saat Ini | Celah Kebocoran / Ketergantungan Plaintext | Rancangan Perubahan |
|---|---|---|---|
| `GET /internal/map-data/coordinates` (`InternalMapDataProviderController`) | Mengembalikan daftar titik koordinat rumah (5.000–10.000 item/request) | **Kebocoran Masif**: baris 416–417 mengembalikan `'nik'` dan `'nik_list'` berisi seluruh NIK warga plaintext per rumah! | **Hapus `nik_list` plaintext** dari bulk marker payload; ganti `'nik'` dengan `'nik_masked'` (`1471********0001`). Detail warga terotorisasi dimuat per rumah saat modal diklik. |
| `GET /api/maps/search` & `GET /api/maps/data` (`Api\Maps\MapDataController`) | Pencarian peta & daftar marker (`type=nik_warga\|nama_warga\|nop\|pdam`) | Query `kk_anggotas.nik ILIKE '%'.$q.'%'` dan `answers->...->>'nik_kepemilikan_bangunan' ILIKE`; mengembalikan `'nik'` plaintext di hasil pencarian. | Jika `$q` 16 digit -> lookup `kk_anggotas.nik_hash` & `building_ownerships.owner_nik_hash`; jika 4–8 digit -> `nik_masked LIKE`. Response mengembalikan `nik_masked` (unmasked hanya jika berizin & audited). |
| `GET /internal/map-data/house/{id}/opd-catalog` (`MapOpdCatalogService`) | Mengumpulkan konteks NIK/Person rumah & blok untuk tab OPD | **Bug**: memakai `hash('sha256', $cleanNik)` bukan HMAC blind index dan membaca `kk_anggotas.nik` plaintext. | Gunakan `kk_anggotas.nik_hash` & `SensitiveDataService::blindIndex($ownerNik)`. |
| `GET /internal/map-data/house/{id}/opd-records` (`MapOpdDatasetViewerService`) | Mengambil record dinamis dataset OPD untuk Modal Rumah | Membaca `mapped_payload->>'nik'` untuk `SUPER-ADMIN`/`ADMIN` dan `LIKE` ke `mapped_payload::text` saat search. | Gunakan `extracted_nik_masked` default; bila `canViewFullPii` valid & audited, dekripsi `extracted_nik`; search 16-digit arahkan ke `extracted_nik_hash`. |
| `GET /api/survey`, `GET /api/survey/{id}`, `POST /api/survey`, `PUT /api/survey/{id}` (`Api\SurveyController`) | CRUD & list survei mobile + peta + join OPD | Query `ILIKE` ke `kk_anggotas.nik`, `kks.no_kk`, `answers::text`; join `ido.nik = ka.nik`; return raw `nik` & `nik_list`. | Search via `nik_hash`/`no_kk_hash`/`nik_masked`; join OPD via `person_id` / `opd_person_matches` / `nik_hash`; proteksi `answers` via `SensitiveFieldResolver`. |
| `GET /api/kk`, `POST /api/kk/check-nik`, `POST /api/kk/check-building-ownership` (`Api\KKController`) | Pencarian KK, cek duplikat NIK saat input survei, cek pemilik bangunan | `where('no_kk')`, `where('nik')`, `LIKE`, mengembalikan `no_kk` & `nik` plaintext; query ke `BuildingOwner` (tabel lama yang sudah dihapus). | Lookup via `no_kk_hash`, `nik_hash`, dan `BuildingOwnership::where('owner_nik_hash', ...)`. |
| `POST /api/opd/callback/{code}` (`Api\OpdCallbackController`) | Menerima push webhook perubahan data warga dari OPD | Menyimpan `nik` plaintext ke `opd_callback_events` dan mem-push plaintext `nik` ke `RefreshOpdNikJob`. | Simpan `nik_hash` & `nik_masked` ke `opd_callback_events`, mask field sensitif di `payload`, dispatch job dengan `nik_hash` / encrypted ephemeral reference. |
| `POST /api/auth/register`, `PUT /api/auth/profile`, `GET /api/users` (`Api\AuthController`, `Api\UserController`, `OAuthSSOPKUController`) | Autentikasi, registrasi, update profil, login SSO Pekanbaru | Validasi `unique:users,nik`, query `orWhere('nik', $nik)`, `where('nik', 'like', ...)` pada plaintext `users.nik`. | Lookup & validasi unik menggunakan `users.nik_hash`; enkripsi `users.nik_encrypted`; response profil menampilkan `nik_masked` kecuali pemilik/admin berizin. |

---

## 2. Alur Kompatibilitas Map View (Zero Plaintext Bulk Payload)

```mermaid
sequenceDiagram
    participant MapUI as Frontend GIS Map (Leaflet / DeckGL)
    participant CoordAPI as InternalMapDataProviderController
    participant FilterSvc as DynamicMapAnalyticsService
    participant DB as PostgreSQL (PostGIS + Blind Index)
    participant ModalAPI as MapOpdDatasetViewerService

    MapUI->>CoordAPI: GET /internal/map-data/coordinates?bapenda_pbb_status=lunas&...
    CoordAPI->>FilterSvc: Apply filter via person_id & integrasi_opd_search_index
    FilterSvc->>DB: JOIN kk_anggotas.person_id = opd_person_matches.person_id (0 Decrypt!)
    DB-->>CoordAPI: Return id, koordinat, status, nama_responden, nik_masked
    CoordAPI-->>MapUI: JSON markers (Tanpa nik_list plaintext!)

    Note over MapUI,ModalAPI: User klik 1 rumah pada peta untuk melihat detail
    MapUI->>ModalAPI: GET /internal/map-data/house/{id}/opd-records
    ModalAPI->>DB: Query via house_person_ids & house_nik_hashes
    ModalAPI-->>MapUI: Default: nik_masked (atau explicit decrypt jika berizin + tercatat audit log)
```

### Jaminan Kinerja & Fungsionalitas Peta
1. **Filter Peta Tetap 100% Utuh**: Filter Bapenda PBB (`Lunas` / `Belum Bayar` / `Terdata NOP`), filter dinamis multi-OPD (`integrasi_opd_search_index`), layer analitik (`DynamicMapAnalyticsService`), filter blok (`form_answer_blocks`), dan drill-down wilayah tetap menggunakan `form_answer_id`, `person_id`, `opd_person_matches`, dan `nik_hash` — **nol dekripsi saat merender peta**.
2. **Popup & Pencarian Peta**:
   - Popup marker peta menampilkan `ID Survey`, `Nama Responden`, `Alamat`, `Status PBB/OPD`, dan `nik_masked` (`1471********0001`).
   - Kotak pencarian NIK pada `KependudukanFilterSidebar` & `MapDataController` otomatis mendeteksi input 16 digit -> menghitung `blindIndex()` di backend -> mencari di `kk_anggotas.nik_hash` dan `building_ownerships.owner_nik_hash`.
   - Kotak pencarian umum yang menerima 4–8 digit tetap dapat mencari lewat `nik_masked` tanpa mengorbankan kerahasiaan digit tengah.

---

## 3. Keamanan Request URL, Transport & Logging API

1. **Larangan NIK di URL Query String**:
   - Endpoint pencarian atau pengecekan NIK sensitif (`check-nik`, `check-building-ownership`, `opd-nik-inspector`) diprioritaskan menggunakan `POST` JSON body.
   - Untuk endpoint `GET` legacy yang menerima `?nik=` atau `?q=`, tambahkan middleware / request sanitizer agar web server access log / Laravel log / Telescope tidak merekam parameter `nik` dan `no_kk` dalam plaintext.
2. **Transport Security (TLS)**:
   - Seluruh komunikasi Mobile App ↔ API SIDAK dan API SIDAK ↔ API Instansi OPD (Bapenda, Dinkes, dll.) wajib menggunakan **HTTPS (TLS 1.2+ / 1.3)** dengan verifikasi sertifikat aktif (`verify => true`).
   - Adapter outbound OPD (`AbstractOpdAdapter`, `GenericJsonOpdAdapter`) wajib menyamarkan NIK pada log error/retry menggunakan `SensitiveDataService::mask()`.
3. **API Response & Mobile Survey Editing (`Api\SurveyController::checkNik`)**:
   - Endpoint `/api/kk/check-nik` digunakan aplikasi mobile saat surveyor mengetik 16 digit NIK untuk mendeteksi apakah warga tersebut sudah terdaftar di alamat lain (fitur pindah alamat otomatis).
   - **Kompatibilitas**: Surveyor mengirim 16 digit NIK via `POST` -> backend mencari di `kk_anggotas.nik_hash` -> mengembalikan status (`need_confirm`), `nama`, lokasi RT/RW/Kelurahan, dan `nik_masked` (atau NIK yang telah di-echo terbatas pada konteks validasi input pemilik sesi yang memang sudah menginput NIK tersebut, tanpa membeberkan `no_kk` plaintext keluarga lain!).
