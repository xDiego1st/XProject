# Modul Dynamic Form Builder

**Dynamic Form Builder** memungkinkan perancangan, publikasi, dan pengelolaan formulir survei atau permohonan layanan tanpa perlu menulis kode baru atau mengubah migrasi basis data.

---

## Arsitektur Data Form Dinamis

1. **Layanan & Metadata Form (`forms`)**:
   Menyimpan judul formulir, slug, deskripsi instruksi, estimasi waktu penyelesaian, dan asosiasi layanan.
2. **Bagian Formulir (`form_sections`)**:
   Mengelompokkan kolom input ke dalam tahapan (*multi-step*) atau *accordion* bertema.
3. **Definisi Kolom (`form_fields`)**:
   Mendefinisikan setiap elemen input dengan aturan validasi (*required*, *min*, *max*, *regex*), opsi pilihan, dan bantuan teks.
4. **Alur Status & SOP (`form_status_steps`)**:
   Menentukan tahapan status permohonan dari pendaftaran awal, verifikasi teknis, survei lapangan, hingga penerbitan dokumen resmi.
5. **Jawaban Pengguna (`form_answers`)**:
   Menyimpan data masukan pengguna dalam format JSON terstruktur yang dapat diekspor ke Excel atau PDF.

---

## Tipe Kolom Input yang Didukung

- **Teks Standar**: Text, Textarea, Number, Email, Telephone.
- **Pilihan Dinamis**: Select Dropdown, Radio Buttons, Multi-Checkbox.
- **Tanggal & Waktu**: Date Picker, Time Picker, Datetime Picker.
- **Geolokasi & Pemetaan**: Titik Koordinat GPS / Leaflet Map Picker dengan Reverse Geocoding.
- **Media & Kamera**: Pengambilan foto langsung dari kamera perangkat atau unggah berkas gambar.
- **Tanda Tangan Digital**: Kanvas tanda tangan digital berbasis HTML5 touch/mouse canvas.
- **Lampiran Dokumen**: Berkas PDF atau citra dengan batasan ukuran dan validasi tipe berkas.

