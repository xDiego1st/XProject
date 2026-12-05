# Business Rules & Operational Constraints

Dokumen ini mendefinisikan seluruh aturan bisnis, batasan, normalisasi, dan penanganan kondisi operasional pada Sistem Target Tagging Dinamis Berbasis Wilayah (SIDAK).

---

## 1. Kemandirian Master Wilayah (Non-Dependence on Survey Data)

> **Prinsip Utama**: Master wilayah dan RW TIDAK BOLEH bergantung pada keberadaan data survey yang sudah ada.

- **Contoh Kasus**: Kelurahan Jadirejo memiliki RW 001, RW 002, dan RW 008. RW 008 adalah pemekaran baru dan belum memiliki satupun data survey.
- **Implementasi**:
  1. Lurah / Camat / Super-Admin dapat langsung mendaftarkan RW 008 melalui menu **Data Master → Wilayah**.
  2. RW 008 dapat langsung diberikan target harian (misal 15 tagging/hari).
  3. RW 008 langsung muncul pada pilihan penempatan petugas dan formulir survey.
  4. Pada laporan Rekap Harian atau dashboard, RW 008 akan tercatat dengan Rencana Target = 15, Realisasi = 0, Status = Belum Tercapai. Sistem tidak mengabaikan RW hanya karena belum ada survey.

---

## 2. Normalisasi Format RW (3-Digit Zero Padded)

Untuk mencegah data ganda akibat variasi input pengguna, seluruh penyimpanan kode RW diwajibkan melalui fungsi kanonikal:

$$\text{RW}_{\text{norm}} = \text{sprintf}('\%03d', \text{filter\_digits}(\text{input}))$$

### Tabel Aturan Normalisasi

| Input Pengguna | Hasil Normalisasi | Status Pengecekan Duplikasi |
|---|:---:|---|
| `8` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `08` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `008` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `RW 008` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `RW. 8` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `rw08` | `008` | Ditolak jika `008` sudah ada di kelurahan |
| `012` | `012` | Valid |

Constraint tingkat basis data:
`UNIQUE (kelurahan_id, rw)` menjamin tidak akan pernah ada RW ganda dalam satu kelurahan.

---

## 3. Ketentuan Nilai Target Harian

1. **Bilangan Bulat Non-Negatif**: Target harian harus berupa integer $\ge 0$.
2. **Batas Maksimum Masuk Akal**: Nilai target divalidasi dengan batas wajar $\le 1000$ tagging/hari.
3. **Target 0 (Nol)**: Target bernilai 0 diizinkan untuk menandai wilayah yang sedang libur tugas, masa tanggap darurat, atau wilayah tanpa kewajiban tagging aktif. Wajib menyertakan keterangan alasan.
4. **RW Belum Dikonfigurasi**: RW aktif yang belum diatur target hariannya memiliki `target_harian = NULL`, dan pada UI diberi tanda status **Belum Diatur** (tidak otomatis diisi 10).
5. **Pemisahan Konsep Target vs Realisasi**:
   - Target adalah **rencana operasional** (*operational plan*) yang ditetapkan sebelum kegiatan berlangsung.
   - Realisasi adalah **hasil pencapaian lapangan** (*actual accomplishment*).
   - Target dilarang keras dihitung dari jumlah survey yang masuk.

---

## 4. Penanganan Multi-Surveyor pada Satu RW

Pada kondisi lapangan di mana satu RW memiliki lebih dari satu petugas survey aktif:

1. **Target Kolektif RW vs Target Individual**:
   - Tabel `regional_rws.target_harian` menetapkan standar target harian untuk RW tersebut.
   - Jika dibutuhkan target khusus per petugas, tabel relasi `regional_rw_assignments` menyediakan kolom `target_individual`.
   - Jika `target_individual` bernilai `NULL`, petugas secara default mengemban target standar RW penugasannya.
2. **Pencegahan Double Counting pada Agregasi Wilayah**:
   - Saat menghitung agregat Rencana Target pada tingkat Kelurahan/Kecamatan/Kota:
     - Target RW dihitung per penugasan aktif petugas di wilayah tersebut.
     - Setiap surveyor memiliki kuota harian masing-masing untuk menjaga konsistensi dengan total row pada Excel Export (`RekapHarianExport` & `RekapHarianMultiSheetExport`).

---

## 5. Kalender Kerja & Tanggal Efektif

1. **Hari Kerja (Working Days)**:
   - Secara default aplikasi mendukung mode 5 hari kerja (Senin s.d. Jumat).
   - Hari Sabtu dan Minggu diperlakukan sebagai hari libur non-kerja.
   - Hari libur nasional (konfigurasi `national_holidays`) otomatis dikecualikan dari hari kerja efektif.
2. **Target pada Hari Libur**:
   - Pada hari libur, `effective_target = 0` dan status pencapaian ditandai sebagai **Libur/Non-Hari Kerja**.
   - Jika petugas tetap melakukan pendataan pada hari libur, realisasi tagging tetap dicatat dan persentase pencapaian tidak mengalami kegagalan (*Tercapai / Surplus*).
