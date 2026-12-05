# Import Repeatability & Idempotency Specification

## 1. Kebijakan Idempotensi
Command migrasi `sidak:restore-surveyor` dirancang agar dapat dijalankan berulang kali secara aman tanpa menghasilkan duplikasi data (*duplicate records*) atau merusak integritas foreign key.

### Prinsip Eksekusi:
1. **Primary Key Preservation**:
   - Record dari database sumber dipertahankan Primary Key (`id`)-nya untuk memastikan seluruh relasi foreign key (seperti `kk_anggotas.form_answer_id`, `media.model_id`, `form_answer_locations.form_answer_id`) tetap konsisten 1:1.
2. **Upsert / ON CONFLICT Handling**:
   - Untuk tabel master (seperti `forms`, `form_sections`, `form_fields`, `users`, `roles`), query menggunakan strategi `ON CONFLICT (id) DO UPDATE` atau pengecekan keberadaan ID sebelumnya.
3. **Penyelarasan Sequence PostgreSQL**:
   - Setelah batch import selesai, seluruh sequence PostgreSQL disinkronkan kembali menggunakan `setval(pg_get_serial_sequence('table', 'id'), COALESCE(MAX(id), 1))` untuk mencegah error *duplicate key value violates unique constraint* saat ada insert data baru oleh pengguna.

---

## 2. Struktur Pencatatan Batch (`data_import_batches`)
Setiap kali import dijalankan, satu record baru dibuat:
- `batch_uuid`: Pengenal unik proses eksekusi.
- `source_checksum`: SHA-256 hash file backup.
- `status`: `pending`, `processing`, `completed`, atau `failed`.
- `total_source_records`: JSON ringkasan jumlah baris tiap tabel sumber.
- `total_imported_records`: JSON ringkasan jumlah baris yang berhasil diimpor.
- `error_details`: Catatan error detail jika terjadi pengecualian.

Jika file backup diperbarui di kemudian hari, command dapat mendeteksi perubahan checksum dan memperbarui data target secara terukur.
