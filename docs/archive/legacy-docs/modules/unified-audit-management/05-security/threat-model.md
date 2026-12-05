# Threat Model & STRIDE Security Analysis

> **Modul**: Unified Audit & User Activity Management  
> **Metodologi**: Microsoft STRIDE Threat Modeling Framework  

---

## 1. Analisis Model Ancaman STRIDE

| Kategori STRIDE | Definisi Ancaman pada Sistem Audit | Dampak Potensial | Mitigasi Teknis yang Diterapkan |
|---|---|---|---|
| **S (Spoofing)** | Penyerang memalsukan identitas aktor pada log audit (mengaku sebagai user lain). | Investigasi salah sasaran, fitnah digital. | Identitas aktor tidak diambil dari input pengguna (HTTP Body), melainkan diambil langsung dari sesi terverifikasi server `auth()->user()`. Nilai teks nama dan peran di-snapshot secara atomik. |
| **T (Tampering)** | Penyerang / orang dalam mengubah isi log di database untuk menghapus jejak kejahatan. | Hilangnya integritas alat bukti hukum. | Penerapan append-only di level Eloquent model, pencabutan izin `UPDATE/DELETE` di PostgreSQL, dan deteksi rantai hash kriptografis SHA-256 (*Hash Chaining*). |
| **R (Repudiation)** | Pengguna menyangkal telah menyetujui permohonan atau mengunduh data sensitif. | Keraguan hukum perizinan dinas. | Pencatatan lengkap konteks forensik: IP Address klien, User-Agent browser, timestamp tersinkronisasi NTP, session ID, target record ID, dan log TTE tersertifikasi. |
| **I (Information Disclosure)** | Penyerang membaca tabel audit dan mendapatkan password pemohon atau NIK secara massal. | Kebocoran data pribadi (Pelanggaran UU PDP). | Masking otomatis seluruh PII (NIK disensor sebagian), pelarangan total penyimpanan password/token rahasia, serta proteksi RBAC ketat pada endpoint dan Livewire component. |
| **D (Denial of Service)** | Penyerang membanjiri sistem dengan request massal untuk memenuhi disk database audit. | Database kehabisan ruang disk, server lambat. | Rate Limiting pada level middleware, pemrosesan log asinkron melalui Redis queue dengan batasan kapasitas, serta auto-blocking IP via Firewall setelah 5 kali strike. |
| **E (Elevation of Privilege)**| Pengguna biasa (role `USER` / staf loket) mencoba membuka menu audit Super-Admin. | Kebocoran rahasia operasional kota. | Pengecekan otorisasi 4 lapis: Route Middleware, Sidebar Gate, Livewire Component `mount()`, dan Row-Level Scoping pada query database. |

---

## 2. Matriks Risiko & Mitigasi Cepat (Risk Response Matrix)

```
       Dampak (Impact)
         ▲
CRITICAL │ [Tampering Database]     [Information Disclosure NIK]
         │ └─ SHA-256 Chaining       └─ PII Redaction Pipeline
   HIGH  │ [Repudiation Aksi]       [Elevation of Privilege]
         │ └─ Nonce & IP Snapshot    └─ Spatie RBAC & Policies
  MEDIUM │ [DoS Flooding Log]       [Spoofing Header]
         │ └─ Rate Limit + Async Q   └─ Server-Side Auth Session
         └─────────────────────────────────────────────────────► Probabilitas (Likelihood)
             LOW                     MEDIUM                  HIGH
```
