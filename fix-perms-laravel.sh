#!/usr/bin/env bash
# ----------------------------------------------------------------------
# fix-perms-laravel.sh (ROBUST ACL & DUAL-USER PERMISSION FIXER)
#
# Fixes:
# - Memberikan hak akses bersama untuk www-data (Apache) & user CLI ($SUDO_USER)
# - Menghindari crash log Monolog (Permission Denied)
# - Mempertahankan eksekusi binary node_modules/.bin/vite
# ----------------------------------------------------------------------

set -euo pipefail

WWW_USER="www-data"
WWW_GROUP="www-data"
BASE="/var/www"
APACHE_VHOST_DIR="/etc/apache2/sites-enabled"

DEPLOY_USER="${SUDO_USER:-$USER}"
DEPLOY_GROUP="$(id -gn "$DEPLOY_USER" 2>/dev/null || echo "$DEPLOY_USER")"

GREEN="\033[0;32m"
YELLOW="\033[1;33m"
RED="\033[0;31m"
BLUE="\033[0;34m"
NC="\033[0m"

step=0
say() { echo -e "$1"; }
divider() { echo "------------------------------------------------------------"; }
log_step() { step=$((step+1)); say "${BLUE}[$step]${NC} $1"; }
ok() { say "    ${GREEN}✔${NC} $1"; }
warn() { say "    ${YELLOW}⚠${NC} $1"; }
die() { say "    ${RED}✖${NC} $1"; exit 1; }

silent() { "$@" >/dev/null 2>&1; }
silent_bash() { bash -c "$1" >/dev/null 2>&1; }

APP_DIR=""

divider
say "Laravel Permission Fixer (Robust ACL + Vite Support)"
divider

log_step "Deteksi project Laravel…"
if [ "${1:-}" != "" ]; then
  # Cek apakah argumen berupa path langsung atau prefix subdomain
  if [ -d "$1" ] && [ -f "$1/artisan" ]; then
    APP_DIR="$1"
  else
    APP_DIR="$BASE/$1.pekanbaru.go.id/html"
  fi
  [ -d "$APP_DIR" ] || die "Folder tidak ditemukan: $APP_DIR"
  [ -f "$APP_DIR/artisan" ] || die "Bukan root Laravel (artisan tidak ada): $APP_DIR"
  ok "Target (override): $APP_DIR"
else
  mapfile -t DOCROOTS < <(
    grep -RhsE '^\s*DocumentRoot\s+' "$APACHE_VHOST_DIR" 2>/dev/null \
      | awk '{print $2}' | sed 's#"##g' | sort -u
  )

  for dr in "${DOCROOTS[@]:-}"; do
    if [[ "$dr" == $BASE/*/html* ]] && [ -f "$dr/artisan" ]; then
      APP_DIR="$dr"
      break
    fi
  done

  if [ -z "${APP_DIR:-}" ]; then
    mapfile -t CANDS < <(
      find "$BASE" -maxdepth 2 -type d -name "*.pekanbaru.go.id" 2>/dev/null \
        | while read -r d; do
            [ -f "$d/html/artisan" ] && echo "$d/html"
          done
    )
    [ "${#CANDS[@]}" -gt 0 ] || die "Tidak menemukan project Laravel (artisan)."
    APP_DIR="$(ls -td "${CANDS[@]}" 2>/dev/null | head -n 1)"
  fi

  [ -f "$APP_DIR/artisan" ] || die "Bukan root Laravel (artisan tidak ada): $APP_DIR"
  ok "Target: $APP_DIR"
fi

ok "Deploy user: $DEPLOY_USER"
ok "Web user:    $WWW_USER"
divider

log_step "Pastikan dependensi ACL (setfacl) tersedia…"
if command -v setfacl >/dev/null 2>&1; then
  ok "ACL siap"
else
  warn "ACL belum ada, menginstall…"
  apt update -y >/dev/null 2>&1 || true
  apt install -y acl >/dev/null 2>&1 || true
  command -v setfacl >/dev/null 2>&1 && ok "ACL terpasang" || die "Gagal install ACL"
fi
divider

log_step "Struktur folder framework & log…"
silent mkdir -p "$APP_DIR/storage/framework/"{cache/data,sessions,views} "$APP_DIR/storage/logs" "$APP_DIR/bootstrap/cache" || true
silent touch "$APP_DIR/storage/logs/laravel.log" || true
ok "Folder log dan framework siap"
divider

log_step "Ownership dasar project…"
# Seluruh file dimiliki oleh deploy user dan group www-data
silent chown -R "$DEPLOY_USER:$WWW_GROUP" "$APP_DIR" || true
ok "Ownership: $DEPLOY_USER:$WWW_GROUP"
divider

log_step "Normalisasi permission file & direktori source code…"
# Set standard 755 untuk folder dan 644 untuk file, kecualikan runtime & packages
silent_bash "
  find '$APP_DIR' \
    -path '$APP_DIR/.git' -prune -o \
    -path '$APP_DIR/storage' -prune -o \
    -path '$APP_DIR/bootstrap/cache' -prune -o \
    -path '$APP_DIR/node_modules' -prune -o \
    -path '$APP_DIR/vendor' -prune -o \
    -type d -exec chmod 755 {} \;
"
silent_bash "
  find '$APP_DIR' \
    -path '$APP_DIR/.git' -prune -o \
    -path '$APP_DIR/storage' -prune -o \
    -path '$APP_DIR/bootstrap/cache' -prune -o \
    -path '$APP_DIR/node_modules' -prune -o \
    -path '$APP_DIR/vendor' -prune -o \
    -type f -exec chmod 644 {} \;
"
silent chmod 755 "$APP_DIR/artisan" || true
ok "Source code rapi (dir 755, file 644)"
divider

log_step "Konfigurasi Shared Access & ACL (storage & bootstrap/cache)…"
# Berikan SGID bit agar setiap file baru otomatis mewarisi group www-data
silent chmod -R 2775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" || true

# Pastikan file yang sudah ada memiliki permission 664
silent find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type f -exec chmod 664 {} \; || true

# ACL ganda: izinkan Apache ($WWW_USER) DAN user CLI ($DEPLOY_USER) membaca + menulis
silent setfacl -R -m u:"$WWW_USER":rwx -m u:"$DEPLOY_USER":rwx "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" || true
silent setfacl -R -d -m u:"$WWW_USER":rwx -m u:"$DEPLOY_USER":rwx "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" || true

ok "ACL ganda storage & bootstrap/cache aktif"
divider

log_step "Penanganan node_modules & binary Vite…"
if [ -d "$APP_DIR/node_modules" ]; then
  # Folder 755, file 644
  silent_bash "find '$APP_DIR/node_modules' -type d -exec chmod 755 {} \;" || true
  silent_bash "find '$APP_DIR/node_modules' -type f -exec chmod 644 {} \;" || true

  # Kembalikan izin eksekusi (+x) ke semua target binary di node_modules/.bin
  if [ -d "$APP_DIR/node_modules/.bin" ]; then
    silent chmod -R 755 "$APP_DIR/node_modules/.bin" || true
    silent_bash "
      find '$APP_DIR/node_modules/.bin' -type l -print0 | while IFS= read -r -d '' link; do
        target=\$(readlink -f \"\$link\" 2>/dev/null || true)
        if [ -n \"\$target\" ] && [ -f \"\$target\" ]; then
          chmod 755 \"\$target\" 2>/dev/null || true
        fi
      done
    " || true
    ok "node_modules/.bin executable OK"
  fi
else
  warn "node_modules belum ada (abaikan jika belum npm install)"
fi
divider

log_step "Vendor directory permission…"
if [ -d "$APP_DIR/vendor" ]; then
  [ -d "$APP_DIR/vendor/bin" ] && silent chmod -R 755 "$APP_DIR/vendor/bin" || true
  ok "vendor OK"
else
  warn "vendor belum ada"
fi
divider

log_step "Membersihkan cache view & bootstrap…"
silent rm -rf "$APP_DIR/storage/framework/views/"* || true
silent rm -rf "$APP_DIR/storage/framework/cache/data/"* || true
silent rm -rf "$APP_DIR/bootstrap/cache/"*.php || true
ok "Cache dibersihkan"
divider

log_step "Rebuild Frontend Assets..."
cd "$APP_DIR"
say "    Menghapus node_modules..."
npx rimraf node_modules || true
say "    Menjalankan npm install..."
npm install || true
say "    Menjalankan npm run build..."
npm run build || true
ok "Rebuild frontend selesai"
divider

log_step "Verifikasi write access…"
if sudo -u "$WWW_USER" test -w "$APP_DIR/storage/logs/laravel.log" 2>/dev/null; then 
  ok "www-data writable ke laravel.log"
else 
  die "www-data TIDAK bisa menulis ke laravel.log"; 
fi

if sudo -u "$DEPLOY_USER" test -w "$APP_DIR/storage/logs/laravel.log" 2>/dev/null; then 
  ok "$DEPLOY_USER writable ke laravel.log"
else 
  die "$DEPLOY_USER TIDAK bisa menulis ke laravel.log"; 
fi

divider
say "${GREEN}Permission berhasil diperbaiki!${NC}"