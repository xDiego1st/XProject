# Panduan Pengujian & Verifikasi Smart Navigation Confirmation

Dokumen ini menjelaskan strategi pengujian, skenario uji otomatis, pengujian manual, dan panduan regresi untuk sistem **Smart Navigation Confirmation**.

---

## 1. Skenario Pengujian Otomatis (Feature Tests)

Pengujian otomatis terletak di:
`tests/Feature/SmartNavigationConfirmationTest.php`

Mencakup skenario:

1. **Default Rule Loading**:
   Memastikan `SmartNavigationService::getDefaultRules()` memuat aturan bawaan untuk rute `kependudukan.map`, `kependudukan.log`, `kependudukan.block_log`, dan `landing-page-aplikasi-survayer`.
2. **Database Overrides & Caching**:
   Menguji penyimpanan aturan kustom ke `WebSettings`, pembersihan cache, dan penggabungan (merge) aturan default dengan database.
3. **Sidebar Menu Enrichment**:
   Memastikan `SidebarService::build()` berhasil menyematkan metadata `navigation_confirm` pada rute yang dikonfigurasi, dan tidak menyematkan pada rute normal (`dashboard`, `survey.form`, dll.).
4. **Submenu Parent Safety**:
   Memastikan item parent yang memiliki `children` (misalnya menu accordion induk) tidak memiliki atribut pemicu konfirmasi navigasi langsung.
5. **Security & URL Safety Validation**:
   Memvalidasi bahwa `isSafeDestination()` menerima URL internal/relatif dan menolak URL berbahaya seperti `javascript:alert(1)`, `data:`, atau domain eksternal tak dikenal.
6. **Livewire Component Settings Test**:
   Memastikan komponen admin `SmartNavigationSettings` dapat memuat daftar rute, melakukan toggle status, menyimpan pengeditan form, dan mereset aturan ke default.
7. **Blade Sidebar Attribute Rendering**:
   Memastikan sidebar Blade merender atribut `data-smart-nav="true"` dan event dispatcher Alpine pada menu yang memerlukan konfirmasi, serta merender `wire:navigate` pada menu normal.

---

## 2. Menjalankan Tes Otomatis

Jalankan test suite menggunakan PHPUnit:

```bash
php artisan test --filter=SmartNavigationConfirmationTest
```

Atau langsung dengan binary PHPUnit:

```bash
vendor/bin/phpunit tests/Feature/SmartNavigationConfirmationTest.php
```

---

## 3. Checklist Verifikasi Manual (Browser)

1. **Uji Menu Cross-Layout (Peta GIS)**:
   - Login sebagai Super Admin atau Administrator.
   - Buka menu **Dasbor & Pemetaan** -> klik **Command Center Peta**.
   - **Hasil**: Modal konfirmasi muncul seketika (0ms). Halaman admin tidak berpindah.
   - Klik **Buka di Tab Baru**: Tab browser baru terbuka menampilkan Peta GIS, tab admin saat ini tetap utuh, modal tertutup.
2. **Uji Menu Normal**:
   - Klik **Dashboard Utama** atau **Form Survey Lapangan**.
   - **Hasil**: Navigasi SPA langsung berjalan mulus dengan `wire:navigate` tanpa memunculkan modal konfirmasi.
3. **Uji Menu Accordion Parent**:
   - Klik menu **Peta Kependudukan (GIS)** (menu induk yang memiliki panah dropdown).
   - **Hasil**: Submenu terbuka/tertutup secara mulus tanpa memicu modal konfirmasi.
4. **Uji Opsi Batalkan & Tombol ESC**:
   - Buka modal konfirmasi dari menu GIS.
   - Tekan tombol **Escape** pada keyboard atau klik tombol **X** (tutup) / klik di luar modal (backdrop).
   - **Hasil**: Modal tertutup, scroll body normal, tidak ada backdrop gelap yang tertinggal.
5. **Uji Pengaturan Admin di Web Settings**:
   - Buka menu **Pengaturan Web** -> tab **Navigasi Sidebar**.
   - Lakukan toggle switch untuk mematikan konfirmasi pada salah satu rute.
   - Muat ulang sidebar dan klik rute tersebut.
   - **Hasil**: Perubahan langsung berefek seketika.
6. **Uji Dark Mode & Responsive Mobile**:
   - Ganti tema ke Dark Mode.
   - Buka modal konfirmasi: pastikan warna kartu, badge, dan tombol tidak bocor putih.
   - Periksa pada tampilan layar ponsel: pastikan tombol bertumpuk vertikal dengan touch target minimal 44x44px.
