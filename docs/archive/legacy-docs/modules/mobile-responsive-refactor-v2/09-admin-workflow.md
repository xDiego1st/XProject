# Modul 09 — Alur Kerja Operasional & Interaksi Admin
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Siklus Hidup Alur Kerja Transaksi LLTT

Alur kerja operasional **SELARAS Pekanbaru** menghubungkan lima peran utama dalam rantai komando sanitasi perkotaan:

```
[1. PEMOHON] ──▶ Permohonan Baru Masuk (Tiket #TK-xxx)
                        │
                        ▼
[2. VERIFIKATOR] ─▶ Verifikasi Berkas & Lokasi Septic Tank
                        │
                        ▼
[3. ADMIN UPT] ───▶ Penugasan Armada Truk & Pembuatan Draft SPK
                        │
                        ▼
[4. KEPALA UPT] ──▶ Pengesahan Tanda Tangan Digital SPK Resmi
                        │
                        ▼
[5. KRU OPERATOR] ▶ Perjalanan Lapangan ──▶ Sedot Tinja ──▶ Pembuangan ke IPLT
                        │
                        ▼
[6. BENDAHARA] ───▶ Pembayaran Retribusi & Penerbitan Manifest Resmi
```

---

## 2. Alur Penugasan Armada & Seleksi Unit "Sedang Bertugas"

### A. Masalah Eksisting
Sebelumnya, jika sebuah armada truk sedang bertugas melayani tiket lain di lapangan, kartu armada di-disable (`null` clickAction). Admin tidak bisa melihat rincian tugas apa yang sedang dikerjakan, berapa lama estimasi selesainya, atau menugaskan armada tersebut sebagai antrean order berikutnya.

### B. Alur Interaksi Baru (Interactive Task Viewer & Override Modal)
1. **Status Armada Selalu Terlihat**:
   - Armada berstatus `on_duty` tetap menampilkan plat nomor polisi, kapasitas m³, operator aktif, dan badge penanda: `[Sedang Bertugas: #TK-0192]`.
2. **Kartu Tetap Dapat Diklik (*Selectable*)**:
   - Saat admin menyentuh kartu armada yang sedang bertugas, sistem tidak mengabaikan klik, melainkan memunculkan **Modal Informasi Tugas Aktif & Konfirmasi Penugasan**:
     ```html
     <!-- Modal Rincian Tugas Aktif Armada -->
     <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px);">
         <div class="modal-dialog modal-dialog-centered modal-md">
             <div class="modal-content rounded-4 border-0 shadow-2xl p-4">
                 <div class="d-flex align-items-center gap-3 mb-3">
                     <div class="user-avatar bg-warning text-white rounded-circle shadow-sm" style="width: 44px; height: 44px;">
                         <em class="icon ni ni-truck fs-4"></em>
                     </div>
                     <div>
                         <h5 class="fw-bold text-dark mb-0">Armada Sedang di Lapangan</h5>
                         <span class="text-muted small">Truk 02 (BM 8412 AP) • Supir: Budi Santoso</span>
                     </div>
                 </div>

                 <!-- Rincian Tugas Saat Ini -->
                 <div class="p-3 bg-light rounded-3 border mb-3">
                     <div class="d-flex justify-content-between mb-1">
                         <span class="text-muted small">Tiket Aktif:</span>
                         <strong class="text-primary font-monospace">#TK-2026-0925-0081</strong>
                     </div>
                     <div class="d-flex justify-content-between mb-1">
                         <span class="text-muted small">Lokasi Layanan:</span>
                         <strong class="text-dark small text-truncate" style="max-width: 220px;">Jl. Soebrantas No. 45, Panam</strong>
                     </div>
                     <div class="d-flex justify-content-between">
                         <span class="text-muted small">Tahapan Saat Ini:</span>
                         <span class="badge bg-warning text-white rounded-pill px-2 py-0.5">Sedang Penyedotan (SLA: ±20 mnt)</span>
                     </div>
                 </div>

                 <!-- Opsi Keputusan Admin -->
                 <div class="d-flex flex-column gap-2">
                     <button type="button" wire:click="selectArmadaFromActiveDuty('{{ $armadaId }}')" 
                             class="btn btn-primary rounded-pill py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                         <em class="icon ni ni-calendar-add"></em>
                         <span>Tugaskan Sebagai Antrean Berikutnya (Next Job)</span>
                     </button>
                     <button type="button" wire:click="closeActiveDutyModal" class="btn btn-light rounded-pill py-2">
                         Batal & Pilih Armada Lain
                     </button>
                 </div>
             </div>
         </div>
     </div>
     ```

---

## 3. Alur Smooth-Scroll & Interactive Target Highlight

Saat admin mengoperasikan halaman transaksi panjang melalui smartphone:
1. Menekan tombol pintas aksi (seperti *"Lengkapi Berkas"*, *"Tugaskan Armada"*, atau *"Terbitkan SPK"*).
2. Sistem secara instan:
   - Mengaktifkan tab yang relevan via state Livewire.
   - Menghitung posisi koordinat target dikurangi tinggi fixed header (-80px).
   - Menjalankan **Smooth Scrolling**.
   - Memicu animasi keyframe pulsa cahaya (`action-highlight-pulse`) selama 2 detik pada kartu target.
   - Melakukan auto-focus ke input pertama dalam form tersebut.

---

## 4. Alur Pengesahan Tanda Tangan Digital Kepala UPT

Kepala UPT PAL seringkali melakukan pengesahan SPK saat berada di luar kantor menggunakan smartphone:
1. **Notifikasi Masuk**: Menerima push notification / WhatsApp: *"SPK #SPK-00192 Menunggu Pengesahan"*.
2. **Mobile Quick Action**: Membuka halaman detail, sistem langsung menyorot **Lembar Tanda Tangan Digital**.
3. **Pengesahan 1-Sentuh (*1-Tap Digital Sign*)**:
   - Jika sesi Auto-TTD aktif: Kepala UPT cukup menekan tombol *"Sahkan & Tanda Tangani SPK"* berlatar hijau cerah.
   - Tanda tangan digital resmi berstempel Dinas PUPR disematkan ke dalam database dan file PDF dokumen SPK seketika.
   - Notifikasi otomatis terkirim ke ponsel supir armada truk tangki.

---

## 5. Standar Format Nomor Identitas & Tombol 1-Sentuh Salin

Seluruh kode identitas sistem wajib mengadopsi format baku berikut agar rapi dan tidak merusak layout:

| Tipe Dokumen | Format Standar | Contoh Tampilan Monospace Chip | Fitur Tombol |
| :--- | :--- | :--- | :--- |
| **Nomor Tiket** | `#TK-YYYY-MMDD-XXXX` | `#TK-2026-0925-0012` | 1-Tap Copy + WhatsApp share |
| **Nomor SPK** | `SPK/LLTT/YYYY/MM/XXXX`| `SPK/LLTT/2026/09/0192`| 1-Tap Copy + Download PDF |
| **Nomor Manifest**| `MNF/IPLT/YYYY/XXXX` | `MNF/IPLT/2026/0412` | 1-Tap Copy + Cetak Barcode |
| **Nomor Invoice** | `INV/PUPR/YYYY/XXXX` | `INV/PUPR/2026/1089` | 1-Tap Copy + QRIS Payment Link |
