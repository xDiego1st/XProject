# Strategi Caching Dashboard (`DashboardCacheService`)

## 1. Arsitektur Cache Terisolasi
Untuk menghindari beban komputasi berulang terhadap 71.424 formulir dan 173.205 data penduduk, dibuat service terdedikasi `App\Services\DashboardCacheService`.

Cache disimpan menggunakan tag atau key terstruktur yang memperhitungkan:
1. **Peran Akun (Role)**
2. **ID Wilayah (Kecamatan ID / Kelurahan ID)**
3. **ID Pengguna (User ID untuk Surveyor)**
4. **Kategori Data (Metrics, Chart, Top Surveyors)**

### Struktur Cache Key:
- Metrik Ringkasan:
  - Super Admin: `dashboard:metrics:super_admin`
  - Admin Kecamatan: `dashboard:metrics:kecamatan_{kecamatan_id}`
  - Admin Kelurahan: `dashboard:metrics:kelurahan_{kelurahan_id}`
  - Surveyor: `dashboard:metrics:user_{user_id}`
- Grafik Deret Waktu: `dashboard:chart:daily:{scope_key}`
- Grafik Status: `dashboard:chart:status:{scope_key}`
- Grafik Wilayah: `dashboard:chart:wilayah:{scope_key}`
- Top Surveyors: `dashboard:chart:top_surveyors:{scope_key}`

---

## 2. Durasi Kedaluwarsa (TTL)
- **Metrik Utama (Card Summaries)**: TTL 10 Menit (600 detik).
- **Grafik Tren & Wilayah**: TTL 15 Menit (900 detik).
- **Top Surveyors**: TTL 30 Menit (1800 detik).

---

## 3. Cache Invalidation & Force Refresh
Pengguna dapat memaksa pembaruan data secara instan kapan saja melalui tombol **"Segarkan Data"** di pojok kanan atas dashboard.

Ketika tombol diklik:
1. Frontend memanggil `wire:click="refreshDashboard(true)"`.
2. Backend menjalankan `DashboardCacheService::clearUserDashboardCache($user)`.
3. Seluruh cache yang terkait dengan ruang lingkup pengguna tersebut dihapus dari storage cache:
   ```php
   public function clearUserDashboardCache(User $user): void
   {
       $scopeKey = $this->resolveScopeKey($user);
       Cache::forget("dashboard:metrics:{$scopeKey}");
       Cache::forget("dashboard:chart:daily:{$scopeKey}");
       Cache::forget("dashboard:chart:status:{$scopeKey}");
       Cache::forget("dashboard:chart:wilayah:{$scopeKey}");
       Cache::forget("dashboard:chart:top_surveyors:{$scopeKey}");
   }
   ```
4. Query agregasi dijalankan ulang secara segar dan disimpan kembali ke dalam cache.
