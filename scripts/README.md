# ProjectStarter v2.0 Provisioning Scripts

Direktori ini berisi skrip automasi provisioning proyek baru dari fondasi **ProjectStarter v2.0** (`XProject`) yang terintegrasi dengan `config/platform.php`, 11 ekstensi modular (`EXT_*_ENABLED`), serta perintah Artisan `php artisan platform:init`.

---

## Struktur Direktori

```text
scripts/
├── create-project.sh           # Skrip utama provisioning proyek baru & setup ekstensi
├── lib/
│   ├── validation.sh           # Validasi prasyarat sistem, slug, target path, & ekstensi
│   ├── github.sh               # Operasi GitHub CLI & template repository
│   ├── project-identity.sh     # Koordinator penyesuaian identitas & php artisan platform:init
│   ├── identity_replacer.py    # Engine Python untuk update aman JSON, .env, config, & README
│   ├── dependencies.sh         # Instalasi Composer, app key, dan build aset Vite
│   └── git.sh                  # Pemeriksaan anti-secret & commit awal Git
└── README.md                   # Dokumentasi penggunaan skrip provisioning
```

---

## Penggunaan Cepat

### 1. Simulasi Offline (`--dry-run`)

Berjalan tanpa menyentuh disk, GitHub, jaringan, maupun database:

```bash
./scripts/create-project.sh \
    --dry-run \
    --name="Demo App" \
    --slug=demo-app \
    --extensions=dynamic_forms,workflow \
    --target=/tmp/xproject_cli_dry_run
```

### 2. Provisioning Proyek Baru Non-Interaktif

```bash
./scripts/create-project.sh \
    --name="Acme Portal" \
    --slug=acme-portal \
    --tagline="Enterprise Application Portal" \
    --extensions=dynamic_forms,workflow,import_export \
    --owner=my-org \
    --visibility=private \
    --target=~/Projects/acme-portal \
    --yes
```

### 3. Inisialisasi Ulang `.env` pada Proyek Eksisting (`platform:init`)

Jika proyek sudah di-clone secara manual, gunakan perintah Artisan bawaan:

```bash
php artisan platform:init \
    --name="Acme Portal" \
    --slug=acme-portal \
    --extensions=dynamic_forms,workflow \
    --force
```

Atau pratinjau tanpa menulis file:

```bash
php artisan platform:init --dry-run --name="Acme Portal" --extensions=all
```

---

## Daftar 11 Ekstensi Konfigurabel (`--extensions`)

Nilai yang diterima oleh `--extensions`: `all` (default), `none`, atau daftar dipisahkan koma dari kunci berikut:

- `dynamic_forms` (`EXT_DYNAMIC_FORMS_ENABLED`)
- `workflow` (`EXT_WORKFLOW_ENABLED`)
- `service_catalog` (`EXT_SERVICE_CATALOG_ENABLED`)
- `import_export` (`EXT_IMPORT_EXPORT_ENABLED`)
- `campaigns` (`EXT_CAMPAIGNS_ENABLED`)
- `organization_scope` (`EXT_ORGANIZATION_SCOPE_ENABLED`)
- `document_numbering` (`EXT_DOCUMENT_NUMBERING_ENABLED`)
- `digital_signature` (`EXT_DIGITAL_SIGNATURE_ENABLED`)
- `api_access_keys` (`EXT_API_ACCESS_KEYS_ENABLED`)
- `visitor_analytics` (`EXT_VISITOR_ANALYTICS_ENABLED`)
- `short_urls` (`EXT_SHORT_URLS_ENABLED`)

---

## Verifikasi Sintaks Skrip

```bash
bash -n scripts/create-project.sh scripts/lib/*.sh
python3 -m py_compile scripts/lib/identity_replacer.py
./scripts/create-project.sh --dry-run --name="Demo App" --target=/tmp/xproject_cli_dry_run
```
