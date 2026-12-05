# Audit Reporting & Export Specification

> **Modul**: Unified Audit & User Activity Management  
> **Format Output**: Excel (.xlsx), CSV (.csv), Dokumen Kepatuhan PDF (.pdf)  

---

## 1. Kebutuhan Bisnis Pelaporan Audit

Dalam rangka audit kepatuhan eksternal (Badan Pemeriksa Keuangan / Inspektorat Daerah Kota Pekanbaru) serta kepatuhan undang-undang pelindungan data, administrator memerlukan mekanisme ekspor laporan rekam jejak yang kredibel, terstandarisasi, dan terlindungi.

---

## 2. Format & Mekanisme Ekspor

| Format Berkas | Sasaran Penggunaan | Mekanisme Eksekusi | Pembatasan / Batas Baris |
|---|---|---|---|
| **Excel (.xlsx)** | Analisis detail, pivoting data, dan filtering internal | Sinkron (data $< 1.000$) / Asinkron via Queue ($> 1.000$) | Maksimal $50.000$ baris per file |
| **CSV (.csv)** | Ingestion ke SIEM (Security Information & Event Management) | Streaming download via PHP output stream | Maksimal $250.000$ baris per file |
| **PDF Resmi** | Laporan berkas dinas fisik untuk inspektorat/pimpinan | FPDF / DomPDF dengan watermark dinas & QR verifikasi | Maksimal $200$ halaman ringkasan |

---

## 3. Ekspor Asinkronus Berkapasitas Besar (Large Dataset Queue Pipeline)

Jika jumlah data yang diekspor melebihi 1.000 baris, sistem **dilarang mengeksekusi ekspor secara langsung di request web** untuk mencegah timeout (`max_execution_time`) dan lonjakan memori:

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrator
    participant UI as Livewire Component
    participant Queue as Background Queue Worker
    participant Storage as Cloud / Local Storage
    participant Notif as Notification Center

    Admin->>UI: Klik "Ekspor Semua Hasil Filter (Excel)"
    UI->>UI: Deteksi total baris > 1.000 (misal: 12.450 baris)
    UI->>Queue: Dispatch ExportAuditLogsJob(filterParams, user_id)
    UI-->>Admin: Notifikasi Toast "Ekspor sedang diproses di latar belakang. Anda akan diberitahu setelah selesai."

    Queue->>Queue: Chunk data (1.000 baris/chunk) & Tulis ke file Excel
    Queue->>Storage: Simpan file terenkripsi ke storage/app/audit-exports/
    Queue->>Notif: Kirim notifikasi sistem ke user_id pemohon (link download berbatas waktu 2 jam)
    Admin->>Notif: Buka notifikasi & unduh berkas .xlsx
```

---

## 4. Keamanan & Integritas Laporan Ekspor

1. **Audit the Export Action**: Setiap kali tombol ekspor ditekan, aksi tersebut **wajib dicatat ke `user_activity_logs`** dengan tingkat risiko `HIGH`:
   - Aktor: Administrator yang meminta ekspor.
   - Kategori: `DATA_EXPORT`.
   - Action: `EXPORT_USER_ACTIVITY_EXCEL`.
   - Metadata: Parameter filter yang diterapkan, perkiraan jumlah baris yang diekspor, dan SHA-256 hash dari file yang dihasilkan.
2. **Pencegahan Kebocoran Data (Data Masking pada Ekspor)**:
   - Data sensitif pemohon (NIK, tanggal lahir, nomor HP) disensor sebagian (misal: `147101******0001`) kecuali administrator memiliki izin eksplisit `paten.pdp.unmask_pii`.
   - Kolom password, hash kredensial, dan API secrets **dilarang keras diekspor** dalam kondisi apa pun.
3. **Watermarking pada PDF**: Berkas PDF resmi menyertakan watermark dinamis:
   *"DOKUMEN AUDIT RAHASIA — DICETAK OLEH [NAMA ADMIN] PADA [WAKTU] — IP [ALAMAT IP]"*.
