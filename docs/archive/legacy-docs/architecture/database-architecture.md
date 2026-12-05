# Arsitektur Basis Data (Database Architecture)

Basis data **ProjectStarter** dirancang dengan struktur migrasi modular bertingkat (*folder partitions*) untuk memastikan keteraturan, kemudahan pemeliharaan, serta performa kueri relasional yang optimal.

---

## Pembagian Partisi Migrasi

Berkas migrasi dikelompokkan ke dalam 5 direktori partisi utama di `database/migrations/`:

```
database/migrations/
├── 01_core/                      # Tabel inti Laravel (users, password_reset_tokens, sessions, cache, jobs)
├── 02_iam/                       # Tabel Spatie Permissions & IAM Overrides (roles, permissions, overrides)
├── 03_forms/                     # Tabel formulir dinamis (forms, form_fields, form_answers, form_sections)
├── 04_audit/                     # Tabel audit trail, aktivitas login, dan histori mutasi entitas
└── 05_features/                  # Tabel fitur bisnis (letter_formats, wa_templates, cloud_storage, faq)
```

---

## Diagram Hubungan Antar Entitas (Entity-Relationship)

```mermaid
erDiagram
    USERS ||--o{ MODEL_HAS_ROLES : has
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : assigns
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : defines
    USERS ||--o{ USER_ROLE_PERMISSION_OVERRIDES : overrides
    
    USERS ||--o{ FORM_ANSWERS : submits
    FORMS ||--o{ FORM_SECTIONS : contains
    FORM_SECTIONS ||--o{ FORM_FIELDS : contains
    FORMS ||--o{ FORM_STATUS_STEPS : defines
    FORMS ||--o{ FORM_ANSWERS : records
    
    USERS ||--o{ AUDIT_LOGS : generates
    USERS ||--o{ USER_LOGIN_HISTORIES : tracks
    
    LETTER_FORMATS ||--o{ LETTER_NUMBER_LOGS : sequences
    WA_NOTIFICATION_TEMPLATES ||--o{ WA_NOTIFICATION_LOGS : triggers
```

---

## Indeks & Optimasi Performa

1. **Foreign Keys & Cascading**:
   Semua relasi antar tabel diproteksi menggunakan foreign key constraints dengan aturan `onDelete('cascade')` atau `onDelete('restrict')` yang sesuai.
2. **Indeks Kolom Kunci**:
   - Kolom pencarian berulang (`email`, `username`, `status`, `created_at`) diindeks untuk memastikan kueri pagination dan filter tetap cepat.
   - Kolom identitas unik diproteksi dengan `unique()` constraint pada level basis data.
3. **JSONB Data Types**:
   Jawaban formulir dinamis disimpan pada kolom bertipe `JSON` / `JSONB` (`form_answers.answers`), memungkinkan penyimpanan data survei yang fleksibel tanpa batasan skema kolom statis.

