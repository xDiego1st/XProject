# Modul Security Center & Threat Defense

Modul **Security Center** menyajikan pusat kendali pemantauan ancaman siber, manajemen integritas autentikasi, serta audit keamanan menyeluruh.

---

## Lapisan Pengamanan Utama

### 1. Pemantauan Percobaan Login (*Login Activity & Brute-Force Defense*)
- Mencatat seluruh upaya autentikasi pengguna (berhasil maupun gagal) ke dalam tabel `user_login_histories`.
- Menyimpan metadata komprehensif: IP Address, User-Agent, platform sistem operasi, peramban, serta estimasi lokasi perangkat via library *Shetabit Visitor*.
- Deteksi anomali kegagalan berulang dengan pemblokiran otomatis via IP Firewall (*FirewallService*).

### 2. Autentikasi Dua Faktor (2FA / TOTP)
- Terintegrasi langsung dengan mesin **Laravel Fortify** dan **Laravel Jetstream**.
- Mendukung aplikasi authenticator standar industri (Google Authenticator, Microsoft Authenticator, 1Password, Authy).
- Menyediakan *Recovery Codes* terenkripsi untuk pemulihan darurat jika perangkat autentikasi hilang.

### 3. Proteksi Pengunggahan Berkas Profil (*SecureProfilePhoto*)
- Aturan validasi mendalam pada kelas `App\Rules\SecureProfilePhoto`:
  - **MIME & Magic Bytes Enforcement**: Mencegah unggahan berkas non-gambar (seperti dokumen PDF, arsip ZIP, atau file skrip) meskipun ekstensinya diubah secara manipulatif.
  - **Pemindaian Muatan Berbahaya**: Memindai isi berkas terhadap pola skrip injeksi PHP (`<?php`, `<?=`), JavaScript (`<script>`), vektor SVG yang rentan XSS, dan *compiler directives*.
  - **Sanitasi Biner via GD Re-Encoding**: Citra yang lolos validasi akan di-*decode* dan digambar ulang oleh mesin GD PHP sebelum disimpan ke media penyimpanan, sehingga seluruh metadata EXIF dan muatan skrip tersembunyi tereliminasi secara sempurna.

