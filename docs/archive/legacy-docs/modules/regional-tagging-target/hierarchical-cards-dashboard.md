# Hierarchical Region Cards Dashboard — Data Master Wilayah & Target Tagging RW

Dokumentasi arsitektur, desain UI/UX, dan implementasi teknis untuk halaman **Data Master → Wilayah & Target Tagging RW** (`/data/master/wilayah`, route `admin.master.wilayah.index`).

---

## 1. Latar Belakang & Paradigma Baru

Sebelumnya, halaman Data Master Wilayah didominasi oleh tabel datar (*flat data table*) konvensional yang menyajikan ribuan baris data RW secara linier. Pendekatan ini memiliki sejumlah kelemahan krusial:
- **Kehilangan Konteks Hierarki**: Sulit bagi Camat atau Lurah melihat performa wilayahnya secara utuh dari tingkat Kecamatan ke Kelurahan hingga ke tiap RW.
- **Kepadatan Informasi Ekstrem**: Tabel data memerlukan scrolling vertikal yang sangat panjang dan pergantian halaman pagination yang repetitif.
- **Minim Daya Visual**: Realisasi dan persentase pencapaian target harian sulit dipantau secara intuitif dalam bentuk grafik atau progress bar.

### Solusi: Hierarchical Region Cards

Halaman didesain ulang secara menyeluruh menjadi **Hierarchical Region Cards Dashboard**. Pendekatan visual bertingkat yang menyajikan struktur tata kelola kewilayahan Kota Pekanbaru:

```
KOTA PEKANBARU (Executive Metric Summary Deck)
└── KECAMATAN (Primary Region Card)
    ├── KELURAHAN (Nested Sub-District Section)
    │   ├── RW 001 (Compact RW Item Card)
    │   ├── RW 002 (Compact RW Item Card)
    │   └── RW 003 (Compact RW Item Card)
    └── KELURAHAN
        ├── RW 001
        └── RW 002
```

---

## 2. Struktur Hierarki & Anatomi Card

### A. Executive Metric Summary Deck (Top Bar)
Di bagian atas halaman, dashboard menampilkan 6 kartu metrik ringkasan (*metric cards deck*) menggunakan `<x-custom.cards.metric-card>`:
1. **Total Kecamatan**: Jumlah kecamatan yang dapat diakses pengguna sesuai lingkup otorisasinya.
2. **Total Kelurahan**: Jumlah kelurahan dalam cakupan pengawasan.
3. **Total RW Terdaftar**: Jumlah unit RW definitif yang tercatat pada master wilayah.
4. **Target Harian Kota/Wilayah**: Akumulasi target tagging harian seluruh RW aktif.
5. **Realisasi Periode**: Total tagging sah yang terkumpul pada rentang periode terpilih.
6. **Belum Ber-Target**: Jumlah RW yang target taggingnya belum dikonfigurasi (perlu perhatian operasional).

### B. Kecamatan Card (Primary Card)
Setiap kecamatan direpresentasikan sebagai satu card kontainer utama (`.kecamatan-card`) dengan gaya visual modern:
- **Header Section**:
  - Badge nomor urut & nama Kecamatan dengan ikon distrik.
  - KPI Pills: Jumlah Kelurahan, Jumlah RW, Target Harian, Realisasi Tagging, dan Persentase Capaian.
  - Progress Bar Dinamis: Mengindikasikan tingkat pemenuhan target kecamatan.
  - Indikator Konfigurasi: Menampilkan jumlah RW yang sudah memiliki target vs belum dikonfigurasi.
  - Action Controls: Tombol *Expand/Collapse* accordion interaktif dengan animasi chevron rotasi.

### C. Kelurahan Section (Nested Card)
Saat Kecamatan dibuka (*expanded*), ditampilkan daftar kelurahan di dalamnya menggunakan nested card (`.kelurahan-nested-card`):
- **Header Section**:
  - Nama Kelurahan dan badge jumlah RW.
  - KPI Pills ringkas: Target Harian Kelurahan, Realisasi Tagging, dan Persentase Capaian.
  - Progress Bar Kelurahan.
  - Action Button: `+ Tambah RW` kontekstual yang otomatis mengisi (*pre-fill*) dropdown Kecamatan dan Kelurahan saat modal formulir dibuka.
  - Toggle Expand/Collapse daftar RW.

### D. RW Compact Card (Grid Item)
Setiap RW ditampilkan sebagai kartu ringkas (`.rw-compact-card`) dalam tata letak responsif CSS Grid (`row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4`):
- **Identitas RW**: Nomor 3-digit RW (misal `RW 001`, `RW 008`) beserta nama lokal jika diatur.
- **Status Target**:
  - Jika sudah ber-target: Menampilkan badge target (misal `15 /hari`), realisasi periode, dan persentase capaian dengan warna dinamis (Hijau $\ge 100\%$, Kuning $50-99\%$, Merah $<50\%$).
  - Jika belum ber-target: Menampilkan badge peringatan bernuansa amber `Belum Diatur` yang menarik perhatian administrator.
- **Konfigurator & Waktu**: Informasi pejabat pengatur target terakhir (misal `Super Admin • 20/11/26`).
- **Action Dropdown**:
  - `Atur Target Tagging`: Membuka modal pengaturan target harian bersertifikat snapshot.
  - `Riwayat Target`: Membuka timeline snapshot historis perubahan target RW.
  - `Ubah Data RW`: Mengedit nama/catatan RW.
  - `Nonaktifkan / Aktifkan RW`: Toggle status operasional RW.
  - `Hapus RW`: Penghapusan aman dengan validasi relasi data (dilindungi dari penghapusan jika ada survey atau penempatan surveyor).

---

## 3. Realisasi Dinamis & Kalkulasi Hari Kerja

### Pemilihan Periode Realisasi
Toolbar menyediakan filter periode realisasi fleksibel:
- `Hari Ini` (default)
- `Kemarin`
- `7 Hari Terakhir`
- `Bulan Ini`
- `Rentang Khusus` (input tanggal mulai & tanggal akhir kustom)

### Formula Multi-Hari Proporsional
Untuk periode yang mencakup lebih dari 1 hari kerja, target wilayah dikalikan dengan jumlah hari kerja efektif pada periode tersebut melalui `WorkingCalendarService::countWorkingDays()`:

$$\text{Rencana Target Wilayah} = \text{Target Harian} \times \text{Hari Kerja Efektif}$$

Contoh:
- Target harian RW 001 = $10\text{ tagging/hari}$.
- Periode `7 Hari Terakhir` (5 hari kerja efektif, 2 hari akhir pekan).
- Target periode = $10 \times 5 = 50\text{ tagging}$.
- Jika realisasi terkumpul $40\text{ tagging}$, maka pencapaian adalah $\frac{40}{50} = 80\%$.

Dashboard menyajikan banner notifikasi kalkulasi hari kerja (*working days notice banner*) agar administrator memahami dasar perhitungan target proporsional secara transparan.

---

## 4. Performa: Zero N+1 Query Architecture

Seluruh data agregasi realisasi dihitung menggunakan **Single SQL Aggregation Query** pada tabel `form_answers` dan `form_answer_locations` dalam method `getHierarchyData()`:

```php
$realizationQuery = DB::table('form_answers')
    ->join('form_answer_locations', 'form_answers.id', '=', 'form_answer_locations.form_answer_id')
    ->whereBetween('form_answers.created_at', [$periodStart, $periodEnd])
    ->where('form_answers.status_penolakan', false)
    ->where('form_answers.status_survey', '>=', 1)
    ->select(
        'form_answer_locations.kelurahan_id',
        'form_answer_locations.rw',
        DB::raw('COUNT(form_answers.id) as total_realization')
    )
    ->groupBy('form_answer_locations.kelurahan_id', 'form_answer_locations.rw');
```

Data realisasi tersebut kemudian dipetakan ke dalam struktur memori hierarki dalam satu kali traversal ($O(N)$), sehingga halaman dapat me-render ratusan RW di seluruh kecamatan dengan beban database konstan ($O(1)$ query) tanpa gejala *N+1 problem*.

---

## 5. Pencarian Pintar & Auto-Expanding Traversal

Input pencarian (`textSearch`) bekerja secara reaktif melintasi ketiga level hierarki:
- Nama Kecamatan (misal: "Marpoyan Damai", "Tuah Madani", "Binawidya").
- Nama Kelurahan (misal: "Delima", "Sidomulyo Barat", "Simpang Tiga").
- Nomor atau Nama RW (misal: "001", "008", "RW Khusus").

### Perilaku Otomatis:
1. **Auto-Expand Matched Cards**: Saat pengguna mengetik kata kunci pencarian, sistem secara otomatis membuka kontainer Kecamatan dan Kelurahan yang memiliki item cocok (`$this->expandedKecamatans[$kecId] = true` dan `$this->expandedKelurahans[$kelId] = true`).
2. **Text Highlighting**: Karakter atau kata yang cocok diberi tanda visual highlight kuning terang (`<mark class="bg-warning text-dark px-1 rounded">`) menggunakan helper `highlightText()`.
3. **Penyaringan Bersih**: Kartu kecamatan atau kelurahan yang sama sekali tidak memiliki item cocok otomatis disembunyikan.

---

## 6. Otorisasi Berjenjang (Multi-Tier Authorization)

Sistem menerapkan prinsip *Least Privilege* sesuai peran pengguna:

| Peran | Lingkup Akses Wilayah | Hak Kelola Target RW | Hak Tambah/Hapus RW |
|---|---|---|---|
| **SUPER-ADMIN** | Seluruh Kecamatan & Kelurahan Kota Pekanbaru | Seluruh RW se-Kota | Seluruh RW se-Kota |
| **ADMIN-KECAMATAN / CAMAT** | Hanya Kecamatan tempat ditugaskan | Seluruh RW dalam kecamatannya | Seluruh RW dalam kecamatannya |
| **ADMIN-KELURAHAN / LURAH** | Hanya Kelurahan tempat ditugaskan | Seluruh RW dalam kelurahannya | Seluruh RW dalam kelurahannya |
| **SURVEYOR / PETUGAS** | Wilayah penugasan (hanya baca) | Tidak ada (hanya melihat) | Tidak ada |

Penegakan otorisasi divalidasi ganda:
1. **Query Scoping**: Pada saat membangun data hierarki, filter `where('kecamatans.id', $userKecamatanId)` diterapkan langsung ke database.
2. **Action Policy**: Pada saat mengeksekusi method aksi (`saveTarget`, `saveNewRw`, `deleteRw`), komponen memverifikasi izin melalui `RegionalRwPolicy` atau `auth()->user()->can()`.

---

## 7. Master RW Berdiri Sendiri & Non-Dependensi Survey

Master wilayah tidak bergantung pada keberadaan data survey:
- RW baru (misal `RW 008` pada Kelurahan pemekaran baru) dapat didaftarkan dan diberi target harian meskipun belum ada satu pun lembar survey yang pernah dikerjakan di RW tersebut.
- Penambahan RW mendukung normalisasi otomatis format 3-digit (misal input `5` otomatis dinormalisasi menjadi `005`).
- Penghapusan RW dilindungi secara ketat (`confirmDeleteRw`): jika RW telah terhubung dengan data survey (`form_answer_locations`) atau memiliki surveyor yang ditugaskan, sistem menolak penghapusan demi menjaga integritas data historis.

---

## 8. Dukungan Dual-Theme & Tampilan Mobile

Komponen kartu hierarki mematuhi standar aplikasi SIDAK:
- **5 Quad-Ancestor Dark Mode Selectors**: Mendukung penuh tema gelap melalui `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, dan `body.dark-mode` di `resources/css/app.css`.
- **Blue Super App & Emerald Parity**: Aksen progress bar dan badge menyesuaikan palet warna korporat yang aktif.
- **Mobile First Responsiveness**:
  - Di layar kecil ($< 576\text{px}$), kartu metrik tersusun 2 kolom, toolbar filter beralih ke susunan vertikal bertumpuk penuh, dan kartu RW beradaptasi menjadi 1 kolom vertikal tanpa melanggar batas horizontal (*zero layout break*).
  - Target sentuh tombol (*touch targets*) memenuhi standar aksesibilitas minimal $44 \times 44\text{px}$.

---

## 9. Berkas Kode Terkait

| Berkas | Peran / Deskripsi |
|---|---|
| `app/Livewire/System/MasterWilayahIndex.php` | Komponen backend Livewire: logika agregasi hierarki, filter, kalkulasi periode, auto-expand pencarian, dan penanganan modal CRUD. |
| `resources/views/livewire/system/master-wilayah-index.blade.php` | Template Blade hierarkis: metric deck, toolbar filter, loop Kecamatan $\rightarrow$ Kelurahan $\rightarrow$ RW cards, dan 4 modal interaktif. |
| `resources/css/app.css` | Styling khusus `.kecamatan-card`, `.kelurahan-nested-card`, `.rw-compact-card`, animasi transisi hover, dan dukungan tema gelap. |
| `app/Services/Wilayah/RegionalTargetService.php` | Layanan bisnis penentuan target resmi, riwayat snapshot, dan agregasi multi-wilayah. |
| `app/Services/Wilayah/WorkingCalendarService.php` | Layanan kalender kerja, eliminasi akhir pekan, dan hari libur nasional. |
| `tests/Feature/HierarchicalRegionCardsTest.php` | Automated test suite untuk rendering kartu hierarki, metrik deck, expand/collapse, pencarian auto-expand, kalkulasi hari kerja, dan proteksi hapus RW. |
