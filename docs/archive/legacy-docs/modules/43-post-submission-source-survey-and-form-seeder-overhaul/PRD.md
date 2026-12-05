# PRD — Modul 43: Perombakan Seeder Formulir Pengajuan & Survei Sumber Informasi Pasca-Submit (Post-Submission Attribution Survey)

## Modul 43: Form Seeder Overhaul & Mobile-Friendly Post-Submission Customer Attribution Survey Experience

> **Document ID:** `PRD-43-POST-SUBMISSION-SOURCE-SURVEY-01`  
> **Priority:** P1 (High User Experience Conversion, Marketing Attribution & Data Integrity)  
> **Sprint Target:** Sprint 11  
> **Role Access:** USER (Warga/Pelanggan Pemohon), Operator Armada, Admin UPT PAL, Kepala UPT PAL, SUPER-ADMIN  
> **Status:** 📋 Draft & Proposed Architecture  
> **Tanggal:** 30 Oktober 2026 | **Versi:** 1.0.0  

---

## 1. Executive Summary

Dalam ekosistem layanan sanitasi publik **SELARAS Pekanbaru (Sistem Elektronik Layanan Lumpur Tinja dan Air Limbah Domestik)**, efisiensi dan kenyamanan pemohon (*customer journey*) adalah prioritas utama. Ketika warga mengakses portal booking untuk permohonan penyedotan kakus, perbaikan pipa tersumbat, atau sambungan baru, mereka umumnya berada dalam kondisi **urgensi tinggi** (misal: septic tank meluap, WC mampet, atau bau limbah mengganggu).

Pada implementasi sebelumnya, seeder formulir dinamis (`PenyedotanKakusSeeder`, `SambunganBaruSeeder`, `PerbaikanPipaSeeder`) menempatkan kolom pertanyaan pemasaran:
> *"Saya Mengetahui Informasi Layanan Ini Dari"* (`field_key: informasi_dari`)

sebagai **input checkbox wajib (required)** di dalam formulir teknis pendaftaran sebelum pemohon dapat menekan tombol kirim pengajuan.

Hal ini menimbulkan kendala ganda:
1. **Menambah Beban Kognitif (*Friction & Cognitive Load*):** Pemohon merasa terbebani menjawab pertanyaan riset pasar sebelum masalah sanitasi mereka diproses. Banyak pemohon mencentang sembarang opsi hanya agar formulir bisa segera lolos validasi submit.
2. **Distorsi Akurasi Data Atribusi:** Data survei yang dikumpulkan menjadi bias (*low quality data*) dan tidak mencerminkan efektivitas riil kanal promosi Dinas PUPR Kota Pekanbaru.

**Modul 43** merevolusi alur tersebut dengan:
1. **Perombakan Seeder Formulir Pengajuan (*Form Seeder Clean-up*):** Menghapus kolom `informasi_dari` dari seluruh skema formulir dinamis utama sebelum submit. Formulir booking kini fokus 100% pada data identitas, lokasi GPS, dan spesifikasi teknis sanitasi.
2. **Survei Pasca-Submit yang Cantik & Ramah Ponsel (*Post-Submission Micro-Survey*):** Menampilkan pertanyaan sumber informasi **setelah** pengajuan sukses dibuat (*post-submission*). Ketika nomor tiket resmi telah terbit dan pemohon merasa tenang, sistem menyajikan pop-up / kartu survei visual yang cantik, responsif (*mobile-friendly*), berbasis kartu sentuh (*single-tap pills*), dilengkapi animasi halus dan opsi lewati (*non-blocking*).

---

## 2. Problem Statement & Dampak Bisnis

### 2.1 Analisis Masalah Saat Ini
| Aspek | Kondisi Saat Ini | Masalah / Hambatan | Kebutuhan Solusi Modul 43 |
|---|---|---|---|
| **Formulir Pendaftaran** | Pertanyaan `informasi_dari` berada di langkah akhir formulir dinamis. | Memperpanjang formulir teknis, memperlambat proses pendaftaran, rawan membuat pemohon batal submit (*drop-off rate*). | Hapus dari skema seeder formulir dinamis pendaftaran. |
| **Kualitas Data Riset** | Opsi checkbox kaku (RT/RW, SOSIAL MEDIA, BANNER/SPANDUK, DOOR TO DOOR) berstatus `required`. | Pemohon memilih asal cepat tanpa membaca seksama demi mendapatkan tiket. | Tampilkan setelah pengajuan sukses saat pemohon dalam kondisi psikologis santai dan bersyukur. |
| **Tampilan Mobile** | Komponen checkbox standar form HTML tanpa ikon visual menarik. | Tampilan kaku, ukuran tap target kecil di layar HP, tidak responsif terhadap interaksi jari jempol (*thumb-zone*). | Redesain dengan kartu visual berikon modern, micro-interactions, dan layout *bottom sheet*. |
| **Fleksibilitas Input** | Tidak ada opsi memilih kanal lain secara spesifik (misal: Instagram, Rekomendasi Tetangga, Portal Berita). | Informasi marketing tidak detail untuk evaluasi anggaran kampanye UPT PAL. | Sediakan 8 kanal sumber informasi komprehensif + input teks dinamis untuk opsi "Lainnya". |

### 2.2 Nilai Manfaat (*Business Value*)
- **Peningkatan Rasio Konversi Booking (+25%):** Formulir pendaftaran menjadi lebih ringkas, cepat diisi, dan fokus menyelesaikan permohonan warga.
- **Data Atribusi Kampanye Akurat (High-Fidelity Marketing Analytics):** UPT PAL mendapatkan wawasan faktual mengenai kanal publikasi yang paling efektif mendorong adopsi sanitasi aman di Pekanbaru.
- **Kepuasan Pengguna (*User Delight*):** Desain mobile-first yang elegan memberikan kesan profesional dan modern bagi pelayanan publik Pemerintah Kota Pekanbaru.

---

## 3. Alur Pengguna (User Journey & Flowchart)

```mermaid
flowchart TD
    A["Pemohon Mengisi Formulir Booking SELARAS\n(Hanya Data Pelanggan, Alamat/GPS, & Detail Teknis)"] --> B["Klik 'Ajukan Permohonan Sekarang'"]
    B --> C["Sistem Memvalidasi & Membuat Tiket Layanan\n(Status: booking_submitted)"]
    C --> D{"Apakah Data Tiket Berhasil Dibuat?"}
    D -->|Gagal| E["Tampilkan Notifikasi Error Validasi"]
    D -->|Berhasil| F["Redirect ke Halaman Riwayat / Buka Sukses Flow"]
    
    F --> G["Tampilkan Modal Survei Sumber Informasi Cantik\n'Dari mana Anda mengetahui layanan SELARAS?'\n(Mobile Bottom-Sheet / Desktop Card)"]
    
    G --> H{"Pilihan Aksi Pemohon"}
    H -->|Pilih Salah Satu Kartu Sumber| I["Pilih Sumber (cth: Media Sosial / Instagram)"]
    H -->|Pilih Opsi 'Lainnya'| J["Muncul Input Teks Singkat Animasi"]
    H -->|Klik 'Lewati'| K["Tutup Modal Survei & Masuk ke Ringkasan Tiket"]
    
    I --> L["Klik 'Kirim & Selesai' (One-Tap Submit)"]
    J --> L
    L --> M["Update Data Tiket:\nform_data['informasi_dari'] = Pilihan"]
    M --> N["Micro-Celebration: Toast / Konfeti Lembut\n'Terima kasih atas partisipasi Anda! 🎉'"]
    N --> O["Tampilkan Ringkasan Lengkap Tiket Resmi\n(booking-success-modal)"]
    K --> O
```

---

## 4. Perombakan Seeder Formulir Dinamis (Form Seeder Overhaul)

### 4.1 Inventarisasi & Pembersihan Field Seeder
Tiga seeder formulir utama yang sebelumnya menyematkan field `informasi_dari` akan dibersihkan:

1. **[`PenyedotanKakusSeeder.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/seeders/Selaras/NonPerpipaan/PenyedotanKakusSeeder.php)** (Formulir Pengajuan Layanan Non-Perpipaan / Penyedotan Kakus Reguler):
   - **Tindakan:** Hapus blok field `informasi_dari` (baris 432–450).
   - **Hasil:** Formulir hanya menyisakan bagian Identitas Pemohon, Alamat & Titik Koordinat Tangki Septik, serta Detail Teknis Keluhan.

2. **[`SambunganBaruSeeder.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/seeders/Selaras/Perpipaan/SambunganBaruSeeder.php)** (Formulir Sambungan Baru Jaringan Perpipaan):
   - **Tindakan:** Hapus blok field `informasi_dari` (baris 447–465).
   - **Hasil:** Formulir menjadi lebih ringkas dan langsung fokus pada verifikasi kepemilikan bangunan dan instalasi perpipaan.

3. **[`PerbaikanPipaSeeder.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/seeders/Selaras/Perpipaan/PerbaikanPipaSeeder.php)** (Formulir Perbaikan Pipa Tersumbat):
   - **Tindakan:** Hapus blok field `informasi_dari` (baris 284–302).
   - **Hasil:** Pengaduan teknis darurat dapat dikirim dalam waktu kurang dari 1 menit tanpa terhalang pertanyaan survei.

### 4.2 Prosedur Eksekusi Database & Backward Compatibility
- Seeder dijalankan ulang secara terisolasi via:
  ```bash
  php artisan db:seed --class=LlttFormSeeder
  ```
- **Backward Compatibility:** Data pengajuan lama yang telah tersimpan di kolom `form_data` (JSONB) pada tabel `lltt_submissions` tetap aman dan tidak akan terhapus karena kolom `form_data` bersifat *schemaless*.

---

## 5. Spesifikasi Desain UI/UX Mobile-Friendly

### 5.1 Prinsip Desain (*Design Principles*)
1. **Mobile Bottom Sheet:** Pada perangkat mobile (lebar layar `< 768px`), modal muncul dari bagian bawah layar (*bottom sheet drawer*) dengan *drag handle bar* abu-abu halus, memberikan pengalaman aplikasi *native mobile* (iOS / Android).
2. **Single-Tap Cards:** Setiap opsi kanal disajikan sebagai kartu interaktif dengan ikon berwarna, judul jelas, dan deskripsi singkat. Mengklik kartu langsung memilih opsi dengan efek *active ring* dan centang hijau.
3. **Ergonomi Jempol (*Thumb-Friendly Zone*):** Seluruh elemen aksi utama (kartu dan tombol kirim) berada di separuh bawah layar agar mudah dijangkau satu tangan. Target sentuh (*touch target size*) minimal 48 × 48 pixel.
4. **Non-Intrusive & Frictionless:** Pemohon diberikan kebebasan penuh. Jika pemohon sedang terburu-buru, tombol *"Lewati / Nanti Saja"* tersedia di pojok atas atau bawah tanpa penalti apapun.

### 5.2 Daftar Kanal Sumber Informasi & Ikon Visual

| No | Kode Nilai (`value`) | Label Tampilan | Ikon Visual | Sub-Label / Contoh |
|:--:|---|---|:--:|---|
| 1 | `sosial_media` | **Media Sosial** | 📱 | Instagram (@uptpal.pekanbaru), TikTok, Facebook |
| 2 | `rt_rw_kelurahan` | **RT / RW / Kelurahan** | 🏘️ | Sosialisasi lingkungan, info grup RT/RW, kantor lurah |
| 3 | `spanduk_banner` | **Spanduk / Banner / Baliho** | 🪧 | Spanduk jalan, baliho Dinas PUPR Kota Pekanbaru |
| 4 | `rekomendasi_teman` | **Teman / Tetangga / Keluarga** | 🗣️ | Rekomendasi mulut ke mulut dari warga sekitar |
| 5 | `petugas_lapangan` | **Petugas Lapangan / Armada** | 👷 | Sosialisasi door-to-door, brosur petugas armada |
| 6 | `website_portal` | **Website Resmi / Berita** | 🌐 | Portal Resmi Pemko Pekanbaru, media berita online |
| 7 | `kantor_upt_pal` | **Kantor UPT PAL / PUPR** | 🏢 | Datang langsung ke kantor UPT PAL / Call Center |
| 8 | `lainnya` | **Lainnya** | ✍️ | Tuliskan sumber informasi lainnya secara fleksibel |

---

## 6. Wireframe & Visual Layout Mockup

### 6.1 Tampilan Mobile (< 768px) — Bottom Sheet Design

```
┌───────────────────────────────────────────────┐
│ [Background Backdrop Gelap Blur - 60% Opacity] │
│                                               │
│ ┌───────────────────────────────────────────┐ │
│ │                  ──────                   │ │ <- Drag Handle Bar
│ │                                           │ │
│ │  🎉 Pengajuan Berhasil Diajukan!           │ │
│ │  Bantu Kami Mengenal Anda Lebih Dekat      │ │
│ │  Dari mana Anda mengetahui layanan SELARAS?│ │
│ │                                           │ │
│ │  ┌─────────────────┐  ┌─────────────────┐ │ │
│ │  │ 📱 Media Sosial │  │ 🏘️ RT / RW     │ │ │
│ │  │ Instagram, dsb  │  │ Lingkungan warga│ │ │
│ │  └─────────────────┘  └─────────────────┘ │ │
│ │  ┌─────────────────┐  ┌─────────────────┐ │ │
│ │  │ 🪧 Spanduk/Baliho│ │ 🗣️ Teman/Keluarga│ │
│ │  │ Info tepi jalan │  │ Rekomendasi warga│ │
│ │  └─────────────────┘  └─────────────────┘ │ │
│ │  ┌─────────────────┐  ┌─────────────────┐ │ │
│ │  │ 👷 Petugas Truk │  │ 🌐 Website/Berita│ │
│ │  │ Armada UPT PAL  │  │ Portal resmi PKU│ │
│ │  └─────────────────┘  └─────────────────┘ │ │
│ │  ┌─────────────────┐  ┌─────────────────┐ │ │
│ │  │ 🏢 Kantor PUPR  │  │ ✍️ Lainnya      │ │ │
│ │  │ Pelayanan UPT   │  │ Sumber lainnya  │ │ │
│ │  └─────────────────┘  └─────────────────┘ │ │
│ │                                           │ │
│ │  [Kolom Teks Muncul jika klik 'Lainnya']  │ │
│ │  [ Tuliskan sumber informasi...         ] │ │
│ │                                           │ │
│ │  ┌───────────────────────────────────────┐│ │
│ │  │  ✓  Kirim Jawaban & Lihat Tiket       ││ │ <- Primary Action
│ │  └───────────────────────────────────────┘│ │
│ │                 [ Lewati ]                │ │ <- Ghost Button
│ └───────────────────────────────────────────┘ │
└───────────────────────────────────────────────┘
```

### 6.2 Tampilan Desktop (≥ 768px) — Centered Elevated Card

```
┌─────────────────────────────────────────────────────────────┐
│                                                             │
│       ┌─────────────────────────────────────────────┐       │
│       │  [x] Tutup                                  │       │
│       │                                             │       │
│       │         ✨ Terima Kasih, Permohonan Anda    │       │
│       │            Telah Berhasil Terdaftar!        │       │
│       │                                             │       │
│       │   Satu hal kecil sebelum melihat rincian:   │       │
│       │   Dari mana Bapak/Ibu mengetahui layanan    │       │
│       │   UPT PAL Dinas PUPR Kota Pekanbaru?        │       │
│       │                                             │       │
│       │   ┌──────────────┐ ┌──────────────┐ ┌─────┐ │       │
│       │   │📱 Media Sosial│ │🏘️ RT/RW      │ │...  │ │       │
│       │   └──────────────┘ └──────────────┘ └─────┘ │       │
│       │   ┌──────────────┐ ┌──────────────┐ ┌─────┐ │       │
│       │   │🪧 Spanduk    │ │🗣️ Tetangga   │ │...  │ │       │
│       │   └──────────────┘ └──────────────┘ └─────┘ │       │
│       │                                             │       │
│       │   [ Kirim & Tampilkan Tiket Resmi ]         │       │
│       │   [ Lewati Pertanyaan Ini ]                 │       │
│       └─────────────────────────────────────────────┘       │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 7. Arsitektur Teknis Backend & State Management

### 7.1 Struktur Data & Penyimpanan
Jawaban survei sumber informasi disimpan langsung ke dalam kolom `form_data` pada model `LlttSubmission` dengan key `informasi_dari`:
```json
{
  "nama_pemohon": "Budi Santoso",
  "no_handphone": "081234567890",
  "alamat_lengkap": "Jl. Sudirman No. 123, Pekanbaru",
  "informasi_dari": "Media Sosial (Instagram)",
  "informasi_dari_detail": "Melihat postingan reel akun @uptpal.pekanbaru"
}
```

### 7.2 Komponen Livewire & Interaksi Alpine.js
1. **Komponen Pengendali:**
   - [`app/Livewire/Public/Booking/Index.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php)
   - [`app/Livewire/Public/Booking/History.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/History.php)
2. **Template View Reusable:**
   - [`resources/views/partials/public/booking-source-survey-modal.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/partials/public/booking-source-survey-modal.blade.php)
3. **Method Livewire:**
   ```php
   public function submitReferralSource(string $source, ?string $detail = null): void
   {
       if (!$this->submittedSubmissionId) {
           return;
       }

       $submission = LlttSubmission::find($this->submittedSubmissionId);
       if ($submission) {
           $formData = $submission->form_data ?? [];
           $formData['informasi_dari'] = $source;
           if (!empty($detail)) {
               $formData['informasi_dari_detail'] = trim($detail);
           }
           $submission->update(['form_data' => $formData]);
       }

       $this->closeSurveyModal();
   }
   ```

---

## 8. Rencana Implementasi Bertahap (*Phased Execution Plan*)

| Fase | Uraian Pengerjaan | Target Luaran (*Deliverable*) |
|---|---|---|
| **Fase 1** | **Penyusunan & Pengesahan PRD** | Dokumen `docs/modules/43-post-submission-source-survey-and-form-seeder-overhaul/PRD.md` lengkap dengan skema UI & alur teknis. |
| **Fase 2** | **Refaktorisasi Seeder Formulir** | Membersihkan field `informasi_dari` pada `PenyedotanKakusSeeder`, `SambunganBaruSeeder`, dan `PerbaikanPipaSeeder`, lalu eksekusi seeding database lokal & remote. |
| **Fase 3** | **Pengembangan Komponen UI Post-Submission** | Pembuatan partial blade `booking-source-survey-modal.blade.php`, styling Tailwind CSS/CSS variabel, dan integrasi trigger di `Booking/Index` & `Booking/History`. |
| **Fase 4** | **Testing Otomatis & Regresi** | Pembuatan test case feature untuk memvalidasi: form booking tidak lagi mensyaratkan `informasi_dari` saat submit, dan modal survei sukses menyimpan sumber ke database. |
| **Fase 5** | **Deploy & Sinkronisasi Server** | Kompilasi view, transfer tarball, migrasi/seeder di server remote, dan verifikasi akhir. |

---

## 9. Kriteria Penerimaan (*Acceptance Criteria*)

1. **Formulir Pendaftaran Bersih:** Pada halaman booking publik `/booking`, kolom *"Saya Mengetahui Informasi Layanan Ini Dari"* tidak lagi muncul di formulir pendaftaran manapun (Penyedotan Kakus, Sambungan Baru, Perbaikan Pipa).
2. **Kelancaran Submit:** Pengguna dapat menyelesaikan pendaftaran pengajuan tanpa ada error validasi terkait field `informasi_dari`.
3. **Kemunculan Modal Pasca-Submit:** Seketika setelah pengajuan berhasil disubmit, modal/bottom sheet survei sumber informasi muncul dengan animasi transisi yang mulus.
4. **Desain Mobile-Friendly:** Pada layar smartphone (viewport `< 768px`), survei tampil dalam format bottom sheet dengan drag handle bar, touch target kartu min 48px, dan opsi pemilihan yang nyaman disentuh dengan satu jempol.
5. **Penyimpanan Data Berhasil:** Memilih salah satu sumber informasi (dan mengisi teks tambahan jika memilih "Lainnya") dan menekan tombol simpan berhasil memperbarui data `form_data.informasi_dari` pada tiket terkait di database.
6. **Opsi Lewati Berfungsi:** Menekan tombol *"Lewati"* menutup modal survei dan langsung membawa pengguna ke modal ringkasan tiket resmi tanpa error.

