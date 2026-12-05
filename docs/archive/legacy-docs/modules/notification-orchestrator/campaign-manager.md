# Dynamic Audience Builder & Campaign Manager

## 1. Dynamic Audience Builder

Modul ini memungkinkan pembuatan segmen penerima pesan secara fleksibel dan berbasis performa pendataan di lapangan tanpa menulis query SQL manual.

### Segmen Baku yang Tersedia:
1. **Petugas dengan Data Ditolak (`rejected_surveyors`)**:
   Menyaring surveyor aktif yang memiliki minimal 1 data survei berstatus ditolak.
2. **Petugas Belum Mencapai Target (`below_target_surveyors`)**:
   Menyaring surveyor aktif yang realisasi pendataannya berada di bawah target periode.
3. **Petugas Tidak Aktif 7 Hari (`inactive_surveyors`)**:
   Menyaring surveyor aktif yang tidak mengirimkan data survei baru dalam 7 hari terakhir.
4. **Petugas Berdasarkan Wilayah (`regional_surveyors`)**:
   Menyaring surveyor berdasarkan filter spesifik Kecamatan atau Kelurahan.
5. **Seluruh Petugas Aktif (`all_active_surveyors`)**:
   Menyaring seluruh surveyor yang akunnya aktif.

### Kriteria Kustom (Dynamic Builder):
- Pengguna dapat menyusun aturan kondisi dengan operator: `=`, `!=`, `>`, `>=`, `<`, `<=`, `contains`, `exists`, `has_data`, dan `no_data`.
- Logika penggabungan mendukung `AND` (harus memenuhi seluruh syarat) dan `OR` (cukup memenuhi salah satu syarat).
- Tombol **Uji Hitung & Pratinjau** menampilkan total penerima, rasio ketersediaan nomor WhatsApp valid, dan tabel sampel sebelum pesan dikirim.

---

## 2. Siklus Hidup Kampanye (Campaign Lifecycle)

```
[Draft] ────► [Scheduled] ────► [Queued] ────► [Processing] ────► [Completed]
   │               │               │
   ▼               ▼               ▼
[Cancelled]   [Cancelled]   [Partially Failed / Failed]
                                   │
                                   ▼
                         [Retry Failed Only]
```

### Penanganan Status:
- **Draf**: Kampanye tersimpan dan dapat dimodifikasi sewaktu-waktu.
- **Terjadwal**: Disimpan dengan waktu `scheduled_at` di masa depan, dieksekusi otomatis oleh scheduler per menit.
- **Dalam Antrean / Diproses**: Penerima di-*snapshot* ke tabel `notification_campaign_recipients` dan dikirimkan secara bertahap dalam *chunks* 100 penerima.
- **Retry Failed**: Mengirim ulang HANYA kepada penerima yang berstatus gagal pada percobaan sebelumnya. Penerima yang sudah sukses tidak akan pernah dikirimi ulang.
