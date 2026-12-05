# Komponen Reusable: DashboardDataModal

## 1. Konsep Desain Komponen
`App\Livewire\Dashboard\DashboardDataModal` adalah komponen modal dinamis universal yang bertugas menyajikan tabel rincian data ketika pengguna mengklik salah satu tombol **Lihat Data →** pada kartu dashboard.

### Karakteristik Kunci:
1. **Zero Initial Overhead**: Jika modal tertutup (`$isOpen = false`), render langsung mengembalikan `null` tanpa menyentuh database sama sekali.
2. **Kategori Dinamis (8 Kategori)**:
   - `total`: Seluruh data survei wilayah.
   - `pending_kelurahan`: Status code = 1, belum ditolak.
   - `verified_kelurahan`: Status code = 2, belum ditolak.
   - `verified_kecamatan`: Status code = 3 (Final), belum ditolak.
   - `rejected`: Is rejected = true.
   - `anomaly`: Memiliki relasi anomali lapangan (`form_answer_anomalies`).
   - `kk`: Data Kartu Keluarga agregat dari tabel `kks` & `kk_anggotas`.
   - `warga`: Data perorangan penduduk dari tabel `kk_anggotas`.
3. **Pencarian Real-Time**: Input teks dengan event debounce 350ms yang otomatis mereset halaman paginasi ke halaman 1.
4. **Penyaringan Wilayah Otomatis**: Menghormati batas teritorial peran akun pengguna:
   - `SUPER-ADMIN`, `ADMIN`, `WALIKOTA`: Dapat melihat seluruh kota Pekanbaru.
   - `ADMIN-KECAMATAN`: Terkunci pada kecamatan akun bersangkutan.
   - `ADMIN-KELURAHAN`: Terkunci pada kelurahan akun bersangkutan.
   - `USER`: Terkunci pada data yang diinput oleh surveyor itu sendiri (`created_by = user->id`).

---

## 2. Struktur Template & Pencegahan Masalah UI
- **Anti-Premature Loading**: Elemen loader tidak menggunakan class Bootstrap `.d-flex` yang memiliki `!important`, melainkan `style="display: none;"` dengan `wire:loading` spesifik:
  ```blade
  <div wire:loading wire:target="category, openModal, closeModal, search, previousPage, nextPage, gotoPage" 
       class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center"
       style="display: none !important; background: rgba(255,255,255,0.7); z-index: 1055;">
  ```
- **Responsive Table Header**: Kolom header tabel menyesuaikan kategori yang dipilih (misalnya tabel KK menampilkan Nomor KK, Kepala Keluarga, dan Total Anggota; sedangkan tabel survei menampilkan ID Survei, Responden, Wilayah, Status Workflow, dan Tanggal).
- **Aksi Cepat**: Setiap baris survei memiliki tautan langsung ke halaman detail verifikasi (`/verifikasi-survey/{id}`).
