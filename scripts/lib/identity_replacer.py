#!/usr/bin/env python3
"""
scripts/lib/identity_replacer.py
Controlled application identity & extension configuration replacer for ProjectStarter v2.1.
Safely updates:
  - composer.json (package name & description)
  - package.json (package name)
  - .env.example & .env (APP_NAME, PLATFORM_APP_SLUG, APP_TAGLINE, APP_URL, DB_DATABASE, REVERB keys, EXT_*_ENABLED)
  - config/app.php (app name & tagline fallbacks)
  - config/platform.php (name, slug, tagline fallbacks)
  - README.md (tailored developer documentation for the generated project)

Guarantees:
  - No global find-and-replace
  - Preserves class names, namespaces, database migrations, and existing DB credentials
  - Preserves lockfiles and internal platform core logic
"""

import argparse
import json
import os
import re
import secrets
import sys

CANONICAL_EXTENSIONS = [
    "dynamic_forms",
    "service_catalog",
    "import_export",
    "campaigns",
    "organization_scope",
    "document_numbering",
    "digital_signature",
    "api_access_keys",
    "visitor_analytics",
    "short_urls",
    "workflow",
    "webhooks",
    "document_generation",
    "reporting",
    "sso_oidc",
    "ai_assistant",
]


def sanitize_slug_for_db(slug: str) -> str:
    """Convert slug into valid database name (snake_case, alphanumeric)."""
    clean = re.sub(r"[^a-zA-Z0-9_]", "_", slug.lower())
    clean = re.sub(r"_+", "_", clean).strip("_")
    return clean or "app_db"


def resolve_extension_states(raw_extensions: str) -> dict:
    """Parse --extensions flag ('all', 'none', or comma-separated list)."""
    raw = (raw_extensions or "all").strip().lower()
    if raw == "all":
        return {ext: True for ext in CANONICAL_EXTENSIONS}
    if raw in ("none", ""):
        return {ext: False for ext in CANONICAL_EXTENSIONS}

    requested = [item.strip() for item in raw.split(",") if item.strip()]
    unknown = [item for item in requested if item not in CANONICAL_EXTENSIONS]
    if unknown:
        raise ValueError(
            f"Unknown extension(s): {', '.join(unknown)}. Valid keys: {', '.join(CANONICAL_EXTENSIONS)}"
        )

    requested_set = set(requested)
    return {ext: (ext in requested_set) for ext in CANONICAL_EXTENSIONS}


def update_composer_json(
    file_path: str, owner: str, slug: str, description: str, dry_run: bool = False
) -> bool:
    """Update composer.json name and description safely without touching autoload or dependencies."""
    if not os.path.isfile(file_path):
        return False

    with open(file_path, "r", encoding="utf-8") as f:
        data = json.load(f)

    clean_owner = re.sub(r"[^a-zA-Z0-9_-]", "", owner.lower()) or "app"
    clean_slug = re.sub(r"[^a-zA-Z0-9_-]", "", slug.lower()) or "starter"
    data["name"] = f"{clean_owner}/{clean_slug}"
    if description:
        data["description"] = description

    if not dry_run:
        with open(file_path, "w", encoding="utf-8") as f:
            json.dump(data, f, indent=4, ensure_ascii=False)
            f.write("\n")
    return True


def update_package_json(file_path: str, slug: str, dry_run: bool = False) -> bool:
    """Update or inject name property in package.json safely."""
    if not os.path.isfile(file_path):
        return False

    with open(file_path, "r", encoding="utf-8") as f:
        data = json.load(f)

    clean_slug = re.sub(r"[^a-zA-Z0-9_-]", "", slug.lower()) or "starter"
    new_data = {"name": clean_slug}
    for k, v in data.items():
        if k != "name":
            new_data[k] = v

    if not dry_run:
        with open(file_path, "w", encoding="utf-8") as f:
            json.dump(new_data, f, indent=4, ensure_ascii=False)
            f.write("\n")
    return True


def update_env_file(
    file_path: str,
    app_name: str,
    app_url: str,
    slug: str,
    tagline: str,
    extension_states: dict,
    dry_run: bool = False,
) -> bool:
    """Line-by-line update of environment variables without touching DB passwords."""
    if not os.path.isfile(file_path):
        return False

    with open(file_path, "r", encoding="utf-8") as f:
        lines = f.readlines()

    db_name = sanitize_slug_for_db(slug)
    reverb_id = slug.replace("-", "") or "app"
    reverb_key = secrets.token_hex(16)
    reverb_secret = secrets.token_hex(32)
    escaped_name = app_name.replace("\\", "\\\\").replace('"', '\\"')
    escaped_tagline = (tagline or app_name).replace("\\", "\\\\").replace('"', '\\"')

    ext_env_updates = {
        f"EXT_{ext.upper()}_ENABLED": ("true" if enabled else "false")
        for ext, enabled in extension_states.items()
    }

    target_updates = {
        "APP_NAME": f'"{escaped_name}"',
        "PLATFORM_APP_SLUG": slug,
        "APP_TAGLINE": f'"{escaped_tagline}"',
        "APP_URL": app_url,
        "DB_DATABASE": db_name,
        "REVERB_APP_ID": reverb_id,
        "REVERB_APP_KEY": reverb_key,
        "REVERB_APP_SECRET": reverb_secret,
        **ext_env_updates,
    }

    handled = set()
    new_lines = []
    for line in lines:
        stripped = line.lstrip()
        if not stripped or stripped.startswith("#") or "=" not in line:
            new_lines.append(line)
            continue

        key = line.split("=", 1)[0].strip()
        if key in target_updates:
            new_lines.append(f"{key}={target_updates[key]}\n")
            handled.add(key)
        else:
            new_lines.append(line)

    missing_keys = [k for k in target_updates if k not in handled]
    if missing_keys:
        if new_lines and not new_lines[-1].endswith("\n"):
            new_lines[-1] += "\n"
        new_lines.append("\n")
        for key in missing_keys:
            new_lines.append(f"{key}={target_updates[key]}\n")

    if not dry_run:
        with open(file_path, "w", encoding="utf-8") as f:
            f.writelines(new_lines)
    return True


def update_config_php_fallbacks(
    file_path: str, app_name: str, slug: str, tagline: str, dry_run: bool = False
) -> bool:
    """Update default name, slug, and tagline fallbacks in config/app.php or config/platform.php."""
    if not os.path.isfile(file_path):
        return False

    with open(file_path, "r", encoding="utf-8") as f:
        content = f.read()

    php_escaped_name = app_name.replace("\\", "\\\\").replace("'", "\\'")
    php_escaped_tagline = (tagline or app_name).replace("\\", "\\\\").replace("'", "\\'")
    php_escaped_slug = slug.replace("\\", "\\\\").replace("'", "\\'")

    content = re.sub(
        r"('name'\s*=>\s*env\('APP_NAME',\s*')(?:[^'\\]|\\.)*('\),)",
        lambda m: f"{m.group(1)}{php_escaped_name}{m.group(2)}",
        content,
        count=1,
    )
    content = re.sub(
        r"('slug'\s*=>\s*env\('PLATFORM_APP_SLUG',\s*')(?:[^'\\]|\\.)*('\),)",
        lambda m: f"{m.group(1)}{php_escaped_slug}{m.group(2)}",
        content,
        count=1,
    )
    content = re.sub(
        r"('tagline'\s*=>\s*env\('APP_TAGLINE',\s*')(?:[^'\\]|\\.)*('\),)",
        lambda m: f"{m.group(1)}{php_escaped_tagline}{m.group(2)}",
        content,
        count=1,
    )

    if not dry_run:
        with open(file_path, "w", encoding="utf-8") as f:
            f.write(content)
    return True


def update_readme(
    file_path: str,
    app_name: str,
    slug: str,
    description: str,
    owner: str,
    repo: str,
    extension_states: dict,
    dry_run: bool = False,
) -> bool:
    """Generate clean README.md for the newly provisioned ProjectStarter v2.1 project."""
    if not os.path.isfile(file_path):
        return False

    desc_text = description if description else f"{app_name} enterprise web application."
    full_repo = f"{owner}/{repo}" if owner and repo else slug
    enabled_list = [k for k, v in extension_states.items() if v]
    ext_summary = ", ".join(f"`{k}`" for k in enabled_list) if enabled_list else "None (Core only)"

    readme_content = f"""# {app_name}

> {desc_text}

---

## Ringkasan Proyek

**{app_name}** (`{slug}`) dibangun di atas fondasi modular **ProjectStarter v2.1** (Laravel 13, Livewire 4, Dual-Theme UI Kit, Unified IAM & Audit Ledger).

- **Repository**: `{full_repo}`
- **Stack**: PHP ^8.3 • Laravel 13 • Livewire 4 • Vite • PostgreSQL / MySQL / SQLite
- **Ekstensi Aktif Awal**: {ext_summary}

---

## Panduan Instalasi Cepat

1. **Pasang dependensi & kompilasi aset:**
   ```bash
   composer install
   npm ci && npm run build
   ```
2. **Konfigurasi lingkungan & kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan platform:init --name="{app_name}" --slug={slug} --force
   ```
3. **Migrasi & seeder awal (database bersih):**
   ```bash
   php artisan migrate --seed
   ```
4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```

---

## Lisensi

Proyek ini menggunakan lisensi [MIT License](LICENSE).
"""

    if not dry_run:
        with open(file_path, "w", encoding="utf-8") as f:
            f.write(readme_content)
    return True


def main() -> None:
    parser = argparse.ArgumentParser(
        description="Application Identity & Extension Replacer for ProjectStarter v2.1"
    )
    parser.add_argument("--project-dir", required=True, help="Target project root directory")
    parser.add_argument("--name", required=True, help="Application display name")
    parser.add_argument("--slug", required=True, help="Application slug (e.g. acme-portal)")
    parser.add_argument("--description", default="", help="Application description")
    parser.add_argument("--tagline", default="", help="Application tagline")
    parser.add_argument("--owner", default="", help="GitHub owner")
    parser.add_argument("--repo", default="", help="GitHub repository name")
    parser.add_argument("--url", default="http://localhost:8000", help="Application URL")
    parser.add_argument(
        "--extensions",
        default="all",
        help="Comma-separated extension keys, 'all', or 'none'",
    )
    parser.add_argument(
        "--dry-run", action="store_true", help="Simulate changes without modifying files"
    )

    args = parser.parse_args()

    try:
        extension_states = resolve_extension_states(args.extensions)
    except ValueError as exc:
        print(f"Error: {exc}", file=sys.stderr)
        sys.exit(1)

    project_dir = os.path.abspath(args.project_dir)
    if not os.path.isdir(project_dir):
        print(f"Error: Target directory does not exist: {project_dir}", file=sys.stderr)
        sys.exit(1)

    tagline = args.tagline or args.description or args.name

    print(f"Configuring ProjectStarter v2.1 identity in: {project_dir}")
    print(f"  Name       : {args.name}")
    print(f"  Slug       : {args.slug}")
    print(f"  Tagline    : {tagline}")
    print(f"  Owner/Repo : {args.owner}/{args.repo or args.slug}")
    print(f"  App URL    : {args.url}")
    print(f"  Extensions : {args.extensions}")
    print(f"  Dry Run    : {args.dry_run}")

    composer_path = os.path.join(project_dir, "composer.json")
    if update_composer_json(
        composer_path, args.owner or "app", args.slug, args.description or tagline, args.dry_run
    ):
        print("  ✓ composer.json metadata updated")

    package_path = os.path.join(project_dir, "package.json")
    if update_package_json(package_path, args.slug, args.dry_run):
        print("  ✓ package.json metadata updated")

    env_example_path = os.path.join(project_dir, ".env.example")
    if update_env_file(
        env_example_path,
        args.name,
        args.url,
        args.slug,
        tagline,
        extension_states,
        args.dry_run,
    ):
        print("  ✓ .env.example configuration updated")

    env_path = os.path.join(project_dir, ".env")
    if update_env_file(
        env_path,
        args.name,
        args.url,
        args.slug,
        tagline,
        extension_states,
        args.dry_run,
    ):
        print("  ✓ .env configuration updated")

    for cfg_name in ("app.php", "platform.php"):
        cfg_path = os.path.join(project_dir, "config", cfg_name)
        if update_config_php_fallbacks(cfg_path, args.name, args.slug, tagline, args.dry_run):
            print(f"  ✓ config/{cfg_name} fallback updated")

    readme_path = os.path.join(project_dir, "README.md")
    if update_readme(
        readme_path,
        args.name,
        args.slug,
        args.description,
        args.owner,
        args.repo or args.slug,
        extension_states,
        args.dry_run,
    ):
        print("  ✓ README.md customized for new project")

    print("Application identity configuration completed.")


if __name__ == "__main__":
    main()
