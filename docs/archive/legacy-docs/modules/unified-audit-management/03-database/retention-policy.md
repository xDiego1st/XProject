# Data Retention Policy & Archival Strategy

> **Modul**: Unified Audit & User Activity Management  
> **Kepatuhan Hukum**: UU No. 27 Tahun 2022 (UU PDP), ISO 27001 Control A.12.4, Perwako PATEN 2026  

---

## 1. Siklus Hidup Data Audit (Data Lifecycle Tiers)

Untuk menjaga kestabilan kapasitas disk dan performa database jangka panjang tanpa melanggar kewajiban hukum penyimpanan rekam jejak, data audit diklasifikasikan ke dalam 3 tingkatan penyimpanan (*3-Tier Storage Model*):

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        SIKLUS HIDUP REKAM JEJAK AUDIT                                  │
├─────────────────────────┬──────────────────────────┬───────────────────────────────────┤
│ HOT TIER (0 - 90 Hari)  │ WARM TIER (91 - 365 Hari)│ COLD TIER (1 - 5 Tahun)           │
│ • Database Utama        │ • Database Utama         │ • Berkas Arsip Terenkripsi        │
│ • Indeks Lengkap B-Tree │ • Pencarian Terindeks    │ • Format: JSON Lines (.jsonl.gz)  │
│ • Akses Real-time Instant│ • Latensi Normal         │ • Disimpan di Cold Storage / S3   │
│ • Analisis Operasional  │ • Tinjauan Kepatuhan     │ • Rekonstruksi Hukum Khusus       │
└─────────────────────────┴──────────────────────────┴───────────────────────────────────┘
```

---

## 2. Kebijakan Retensi per Tabel Audit

| Tabel Audit | Masa Simpan Aktif (Database) | Masa Simpan Arsip (Cold Storage) | Total Retensi | Alasan Regulasi / Teknis |
|---|:---:|:---:|:---:|---|
| `user_activity_logs` | **12 Bulan** (1 Tahun) | **4 Tahun** (Arsip Gzip) | **5 Tahun** | Standar tata kelola aparatur sipil negara & audit BPK |
| `advanced_audit_logs` | **12 Bulan** (1 Tahun) | **4 Tahun** (Arsip Gzip) | **5 Tahun** | Bukti mutasi data hukum; audit forensik database |
| `iam_audit_logs` | **24 Bulan** (2 Tahun) | **3 Tahun** (Arsip Gzip) | **5 Tahun** | Audit keamanan akses dan eskalasi privilege |
| `iam_login_history` | **6 Bulan** | **18 Bulan** | **2 Tahun** | Pelacakan sesi autentikasi dan korelasi IP |
| `security_events` | **12 Bulan** | **24 Bulan** | **3 Tahun** | Rekam ancaman keamanan siber dan riwayat blokir |
| `paten_audit_logs` | **24 Bulan** (2 Tahun) | **8 Tahun** (Total 10 Thn) | **10 Tahun** | Ketentuan kearsipan dokumen izin dinas (Perwako 2026) |

---

## 3. Perintah Otomatis: `audit:prune-archive`

Proses pengarsipan dan pembersihan dijalankan secara terjadwal setiap akhir bulan melalui Artisan Console Command:

```bash
php artisan audit:prune-archive --days=365
```

### Prosedur Keamanan Pembersihan (Archival Before Delete):
1. **Pencegahan Data Loss**: Sistem **dilarang keras menghapus baris basis data sebelum berkas arsip berhasil dibuat dan divalidasi integritasnya**.
2. **Langkah-langkah Eksekusi Command**:
   - Step 1: Query data yang berusia lebih dari batas `--days`.
   - Step 2: Streaming data per 5.000 baris ke berkas lokal kompresi:
     `storage/app/audit-archives/user_activity_logs_2025_11.jsonl.gz`.
   - Step 3: Hitung tanda tangan SHA-256 dari berkas `.jsonl.gz` yang dihasilkan dan simpan ke tabel manifest arsip.
   - Step 4: Unggah berkas arsip ke Cloud Storage (S3 / Cloud Storage Center) jika terkonfigurasi.
   - Step 5: Setelah berkas terkonfirmasi aman, baris data pada database dipangkas (`DELETE WHERE created_at < ?`).
   - Step 6: Catat eksekusi pruning ke log aktivitas dengan severity `CRITICAL` dan aktor `SYSTEM`.

---

## 4. Perlindungan Hukum (Legal Hold)

Jika terjadi penyelidikan hukum atau audit khusus dari aparat penegak hukum / inspektorat terhadap suatu periode waktu:
- Administrator dapat mengaktifkan status **Legal Hold** via IAM Settings.
- Saat Legal Hold aktif, seluruh proses pemangkasan data (`DELETE` / `TRUNCATE`) dibekukan secara global oleh sistem, menjamin integritas alat bukti digital di pengadilan.
