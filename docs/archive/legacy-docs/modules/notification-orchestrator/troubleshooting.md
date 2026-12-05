# Troubleshooting & FAQ

## 1. Pesan WhatsApp Uji Coba Berhasil, tetapi Penolakan Survei Tidak Mengirim WhatsApp

### Penyebab Umum & Solusinya:
1. **Status Template Nonaktif**:
   Buka menu **WhatsApp Templates** (`/system/whatsapp-templates`). Pastikan toggle *WhatsApp Status* untuk template `survey_ditolak_petugas` dalam keadaan aktif (berwarna hijau).
2. **Nomor WhatsApp Petugas Belum Terdaftar**:
   Buka menu **Delivery Logs** di Notification Center. Jika status menunjukkan *Failed* dengan alasan `recipient_phone_not_found`, berarti profil petugas surveyor pembuat data belum memiliki nomor WhatsApp atau formatnya tidak valid. Perbaiki nomor telepon di profil petugas, lalu klik tombol **Resend** pada baris log tersebut.
3. **Antrean Queue Pekerja (Supervisor) Berhenti**:
   Pastikan worker queue `notifications` sedang berjalan di server. Cek dengan perintah:
   ```bash
   php artisan queue:work --queue=notifications
   ```

---

## 2. Nomor Telepon Menggunakan Format 08... atau +62...

Sistem dilengkapi dengan `PhoneNormalizer` otomatis:
- `081234567890` → dinormalisasi menjadi `6281234567890`.
- `+6281234567890` → dinormalisasi menjadi `6281234567890`.
- Karakter spasi, strip, atau tanda kurung otomatis dibersihkan.
- Jika nomor tidak valid (kurang dari 9 digit atau hanya berisi karakter non-angka), status pengiriman dicatat sebagai `recipient_phone_not_found`.

---

## 3. Pesan Terduplikasi (*Duplicate Messages*)

Sistem menerapkan proteksi idempotency menggunakan algoritma *sha256* pada kolom `idempotency_key` di tabel `notification_deliveries`:
- Kunci transaksional memuat kombinasi: `tx:{eventType}:{surveyId}:{transitionId}:{userId}:{channel}:{templateIdentifier}`.
- Jika sebuah pengiriman dengan kunci yang sama telah tercatat dalam status `sent` atau `queued`, sistem akan secara otomatis melompati pengiriman kedua (`skipped_duplicate`).

---

## 4. API Key Waku Tidak Sengaja Terekspos

- Sistem menerapkan penyaringan (*sanitization*) pada seluruh pesan galat dari Waku API.
- Nilai API key dan credential dihapus dari string error sebelum disimpan ke database agar aman dilihat di layar log admin.
