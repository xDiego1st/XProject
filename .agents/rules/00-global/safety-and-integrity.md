---
name: safety-and-integrity
description: "Core safety, version-awareness, and codebase integrity standards for all AI agents working on SELARAS."
---

# Global Safety & Codebase Integrity Standard

This rule is mandatory across all directories and modules in **SELARAS Pekanbaru**.

---

## 1. Zero Destructive Operations
- **Database Safety**: Never run `php artisan migrate:fresh`, `php artisan db:wipe`, or schema drop commands. Preserve all database tables, columns, and seed data.
- **Account & Password Immutability**: Jangan pernah mengubah, menimpa, mereset, atau mengupdate password akun pengguna/admin di database, baik saat migrasi, seeding, pembuatan fitur, maupun saat menjalankan pengujian (testing).
- **Git State Protection**: Never run `git reset --hard`, `git checkout .`, `git clean -fd`, or discard uncommitted user work.
- **Preserve Documentation & Comments**: Never wipe out existing docstrings, business logic comments, or architectural annotations.

---

## 2. Surgical, Scope-Limited Changes
- **No Drive-by Refactoring**: Only modify files directly related to the user request.
- **Preserve Working Interfaces**: Do not rename public Livewire properties, methods, or database schema columns without verifying all call sites.
- **No Unapproved Packages**: Do not add dependencies to `composer.json` or `package.json` without explicit approval.

---

## 3. Code Quality & Formatting
- **Laravel Pint**: Whenever PHP files are added or modified, always format dirty files:
  ```bash
  vendor/bin/pint --dirty --format agent
  ```
- **PHP 8.5 & Laravel 13 Strictness**:
  - Always declare parameter and return types.
  - Use PHP 8 constructor property promotion.
  - Use curly braces `{}` for all control structures.

---

## 4. Privacy & Security
- **Proteksi Kredensial & Password Pengguna/Admin (Termasuk Saat Testing)**: Dilarang keras mengubah, menimpa, mereset, atau mengutak-atik password maupun kredensial akun pengguna/admin yang ada di database saat melakukan pengujian (testing), penulisan test cases, seeders, factories, test fixtures, maupun kode aplikasi tanpa instruksi eksplisit dari user. Pengujian harus selalu menggunakan transaksi database terisolasi (`DatabaseTransactions`), instance dummy baru yang dibuat via factory (misal: `User::factory()->create()`), atau mock/actingAs tanpa pernah memodifikasi record akun asli di database.
- Never output secrets, passwords, database credentials, API tokens, or session IDs in chat responses or generated documentation.
- Never log user input directly with `Log::info($request->all())`.
