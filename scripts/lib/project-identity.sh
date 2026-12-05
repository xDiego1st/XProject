#!/usr/bin/env bash
# ==============================================================================
# scripts/lib/project-identity.sh
# Application identity coordination and php artisan platform:init integration.
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

if [ "${BASH_SOURCE[0]}" -ef "$0" ]; then
    echo "Error: project-identity.sh must be sourced from another script." >&2
    exit 1
fi

LIB_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

configure_project_identity() {
    local project_dir="$1"
    local name="$2"
    local slug="$3"
    local description="$4"
    local owner="$5"
    local repo="$6"
    local url="${7:-http://localhost:8000}"
    local dry_run="${8:-false}"
    local extensions="${9:-all}"
    local tagline="${10:-$description}"

    if [ ! -d "$project_dir" ]; then
        echo "Error: Project directory '$project_dir' not found." >&2
        return 1
    fi

    if [ "$dry_run" = "false" ]; then
        if [ ! -f "$project_dir/.env" ] && [ -f "$project_dir/.env.example" ]; then
            cp "$project_dir/.env.example" "$project_dir/.env"
        fi
    fi

    local dry_flag=""
    if [ "$dry_run" = "true" ]; then
        dry_flag="--dry-run"
    fi

    python3 "$LIB_DIR/identity_replacer.py" \
        --project-dir "$project_dir" \
        --name "$name" \
        --slug "$slug" \
        --description "$description" \
        --tagline "$tagline" \
        --owner "$owner" \
        --repo "$repo" \
        --url "$url" \
        --extensions "$extensions" \
        $dry_flag || return 1

    if [ "$dry_run" = "false" ] && [ -f "$project_dir/artisan" ] && [ -f "$project_dir/vendor/autoload.php" ] && command -v php >/dev/null 2>&1; then
        (
            cd "$project_dir" || exit 1
            php artisan platform:init \
                --name="$name" \
                --slug="$slug" \
                --tagline="$tagline" \
                --url="$url" \
                --extensions="$extensions" \
                --env-path="$project_dir/.env" \
                --force \
                --no-interaction >/dev/null
        ) || return 1
    fi

    return 0
}
