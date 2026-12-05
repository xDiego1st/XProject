# Manajemen Template Notifikasi & Placeholder

## 1. Empat Template Transaksional Utama

Tabel `wa_notification_templates` menyimpan konfigurasi template pesan. Setiap template memiliki kendali aktivasi independen untuk kanal WhatsApp (`is_enabled`) dan kanal In-App (`in_app_enabled`).

### A. `survey_ditolak_petugas`
- **Target Penerima**: Petugas Surveyor pembuat data.
- **Trigger**: Data ditolak oleh verifikator (Super Admin, Admin Kota, Admin Kecamatan, atau Admin Kelurahan).
- **Variabel Tersedia**: `{nama_petugas}`, `{survey_id}`, `{alasan_penolakan}`, `{nama_penolak}`, `{tanggal_penolakan}`, `{link_detail}`.

### B. `survey_terverifikasi_lengkap`
- **Target Penerima**: Petugas Surveyor pembuat data.
- **Trigger**: Data menyelesaikan verifikasi tahap akhir (Kecamatan / Super Admin).
- **Variabel Tersedia**: `{nama_petugas}`, `{survey_id}`, `{wilayah_verifikasi}`, `{nama_verifikator}`, `{tanggal_verifikasi}`, `{link_detail}`.

### C. `survey_masuk_kelurahan`
- **Target Penerima**: Lurah dan Admin Kelurahan pada kelurahan data survei.
- **Trigger**: Survei baru berhasil diajukan oleh surveyor.
- **Variabel Tersedia**: `{nama_kelurahan}`, `{survey_id}`, `{nama_petugas}`, `{tanggal_survei}`, `{link_detail}`.

### D. `survey_masuk_kecamatan`
- **Target Penerima**: Camat dan Admin Kecamatan pada kecamatan data survei.
- **Trigger**: Survei disetujui pada verifikasi tahap kelurahan dan diteruskan ke kecamatan.
- **Variabel Tersedia**: `{nama_kecamatan}`, `{nama_kelurahan}`, `{survey_id}`, `{nama_petugas}`, `{tanggal_verifikasi_kelurahan}`, `{link_detail}`.

---

## 2. Variabel Template untuk Kampanye Audiens

Pada modul Campaign Manager, tersedia variabel dinamis berikut yang dievaluasi per penerima:
- `{nama_petugas}` / `{nama}`: Nama lengkap petugas/pengguna.
- `{kelurahan}` / `{nama_kelurahan}`: Nama kelurahan penugasan.
- `{kecamatan}` / `{nama_kecamatan}`: Nama kecamatan penugasan.
- `{rw}`: Nomor RW penugasan.
- `{jumlah_data_ditolak}`: Jumlah survei milik petugas yang sedang berstatus ditolak.
- `{jumlah_survei}`: Total akumulasi survei yang dikerjakan petugas.
- `{periode}`: Rentang tanggal evaluasi target.
- `{target}`: Target pendataan yang ditetapkan untuk petugas.
- `{realisasi}`: Jumlah survei aktual yang berhasil diselesaikan pada periode tersebut.
- `{kekurangan}`: Selisih target yang belum tercapai.
- `{persentase_capaian}`: Persentase capaian target (%).

> [!CAUTION]
> Dilarang menggunakan placeholder data sensitif kependudukan seperti `{nik}`, `{kk}`, atau `{no_kk}`. Sistem akan menolak penyimpanan template atau peluncuran kampanye jika placeholder terlarang terdeteksi.
