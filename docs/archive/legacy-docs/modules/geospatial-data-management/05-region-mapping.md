# 05. Rekonsiliasi & Pemetaan Wilayah

## Tantangan Toponimi Data Spasial
Data GeoJSON dari berbagai instansi (BPN/Kemen ATR, OPD, atau surveyor lapangan) kerap memiliki nama wilayah yang berbeda dari master database SIDAK:
1. Penulisan huruf kapital/kecil: `SUKAJADI` vs `Sukajadi`.
2. Prefix administrasi: `Kec. Sukajadi` atau `Kelurahan Jadirejo`.
3. Anotasi historis/pemekaran wilayah: `Simpang Baru (Dahulu kec Tampan)`.
4. Spasi berlebih atau karakter khusus.

## Strategi Multi-Level Rekonsiliasi

```mermaid
graph TD
    Raw["Nama Wilayah GeoJSON Raw"] --> Norm["Normalisasi Teks<br/>(Trim, Lowercase, Strip Prefix/Suffix 'Dahulu kec...')"]
    Norm --> Exact{"Exact Match ke Master SIDAK?"}
    Exact -- Ya --> Matched["Status: Cocok Otomatis (Confidence 100%)"]
    Exact -- Tidak --> Fuzzy{"Fuzzy Matching Score >= 75%?"}
    Fuzzy -- Ya --> Suggestion["Rekomendasi Cerdas (Confidence 75-99%)"]
    Fuzzy -- Tidak --> Manual["Manual Mapping Dropdown (Pilihan Admin)"]
    
    Matched --> ScopeCheck{"Validasi Relasi Kelurahan ∈ Kecamatan?"}
    Suggestion --> AdminApprove{"Admin Setuju?"}
    AdminApprove -- Ya --> ScopeCheck
    AdminApprove -- Tidak --> Manual
    Manual --> ScopeCheck
    
    ScopeCheck -- Valid --> FinalMapping["Mapping Final Terverifikasi"]
    ScopeCheck -- Tidak Valid --> Warning["Peringatan: Kelurahan Tidak Cocok dengan Kecamatan"]
```

## Normalisasi Suffix & Anotasi
Sistem mendeteksi dan membersihkan pola-pola berikut secara otomatis:
- `/\(dahulu.*\)/i` (contoh: `Simpang Baru (Dahulu kec Tampan)` -> `Simpang Baru`).
- `/^(kecamatan|kec\.|kelurahan|kel\.)\s+/i` (menghilangkan prefix kata).
- Normalisasi pemekaran wilayah Kota Pekanbaru (misalnya bekas Kecamatan Tampan yang dimekarkan menjadi Binawidya dan Tuah Madani).
