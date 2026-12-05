#!/usr/bin/env bash
# ==============================================================================
# scripts/lib/validation.sh
# Validation routines for prerequisites, inputs, extensions, paths, and repos.
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

if [ "${BASH_SOURCE[0]}" -ef "$0" ]; then
    echo "Error: validation.sh must be sourced from another script." >&2
    exit 1
fi

CANONICAL_EXTENSIONS="dynamic_forms service_catalog import_export campaigns organization_scope document_numbering digital_signature api_access_keys visitor_analytics short_urls workflow webhooks document_generation reporting sso_oidc ai_assistant"

validate_slug() {
    local slug="$1"

    if [ -z "$slug" ]; then
        return 1
    fi

    if [ "${#slug}" -gt 64 ]; then
        return 1
    fi

    if echo "$slug" | grep -Eq '^[a-z0-9]+(-[a-z0-9]+)*$'; then
        return 0
    fi

    return 1
}

validate_project_name() {
    local name="$1"

    if [ -z "$name" ]; then
        return 1
    fi

    local trimmed
    trimmed=$(echo "$name" | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//')

    if [ -z "$trimmed" ]; then
        return 1
    fi

    if [ "${#trimmed}" -gt 100 ]; then
        return 1
    fi

    return 0
}

validate_owner() {
    local owner="$1"

    if [ -z "$owner" ]; then
        return 1
    fi

    if [ "${#owner}" -gt 39 ]; then
        return 1
    fi

    if echo "$owner" | grep -Eq '^[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?$'; then
        if echo "$owner" | grep -q -e '--'; then
            return 1
        fi
        return 0
    fi

    return 1
}

validate_repo_name() {
    local repo="$1"

    if [ -z "$repo" ]; then
        return 1
    fi

    if [ "${#repo}" -gt 100 ]; then
        return 1
    fi

    if echo "$repo" | grep -Eq '^[a-zA-Z0-9_.-]+$'; then
        if [ "$repo" = "." ] || [ "$repo" = ".." ]; then
            return 1
        fi
        return 0
    fi

    return 1
}

validate_visibility() {
    local vis="$1"
    case "$vis" in
        private|public|internal)
            return 0
            ;;
        *)
            return 1
            ;;
    esac
}

validate_extensions() {
    local raw="$1"
    local normalized
    normalized=$(echo "$raw" | tr '[:upper:]' '[:lower:]' | tr -d '[:space:]')

    if [ -z "$normalized" ] || [ "$normalized" = "all" ] || [ "$normalized" = "none" ]; then
        return 0
    fi

    local old_ifs="$IFS"
    local requested=()
    IFS=','
    read -r -a requested <<< "$normalized"
    IFS="$old_ifs"

    local item
    for item in "${requested[@]}"; do
        if [ -z "$item" ]; then
            continue
        fi

        local found=0
        local known
        for known in $CANONICAL_EXTENSIONS; do
            if [ "$item" = "$known" ]; then
                found=1
                break
            fi
        done

        if [ "$found" -eq 0 ]; then
            echo "Error: Unknown extension '$item'. Allowed: $CANONICAL_EXTENSIONS (or 'all' / 'none')." >&2
            return 1
        fi
    done

    return 0
}

validate_local_path() {
    local target_path="$1"
    local dry_run="${2:-false}"

    if [ -z "$target_path" ]; then
        echo "Error: Target local path cannot be empty." >&2
        return 1
    fi

    if [ -e "$target_path" ]; then
        echo "Error: Target directory already exists: $target_path" >&2
        return 1
    fi

    local parent_dir
    parent_dir=$(dirname "$target_path")

    local check_dir="$parent_dir"
    while [ ! -d "$check_dir" ] && [ "$check_dir" != "/" ] && [ "$check_dir" != "." ]; do
        check_dir=$(dirname "$check_dir")
    done

    if [ "$dry_run" = "true" ]; then
        return 0
    fi

    if [ ! -w "$check_dir" ]; then
        echo "Error: Directory '$check_dir' is not writable." >&2
        return 1
    fi

    return 0
}

validate_uncommitted_changes() {
    local repo_dir="$1"

    if [ ! -d "$repo_dir/.git" ]; then
        return 0
    fi

    local status
    status=$(git -C "$repo_dir" status --porcelain 2>/dev/null)

    if [ -n "$status" ]; then
        return 1
    fi

    return 0
}

check_command_installed() {
    local cmd="$1"
    command -v "$cmd" >/dev/null 2>&1
}

check_php_version() {
    local min_ver="${1:-8.3}"
    if ! check_command_installed php; then
        return 1
    fi

    php -r '
        $min = "'"$min_ver"'";
        if (version_compare(PHP_VERSION, $min, "<")) {
            exit(1);
        }
        exit(0);
    ' 2>/dev/null
}

check_node_version() {
    local min_major="${1:-18}"
    if ! check_command_installed node; then
        return 1
    fi

    local node_ver
    node_ver=$(node -v 2>/dev/null | sed 's/^v//' | cut -d. -f1)
    if [ -n "$node_ver" ] && [ "$node_ver" -ge "$min_major" ] 2>/dev/null; then
        return 0
    fi

    return 1
}

validate_all_prerequisites() {
    local dry_run="${1:-false}"
    local failed=0

    # 1. Git
    if check_command_installed git; then
        local git_ver
        git_ver=$(git --version 2>/dev/null | head -n1)
        printf "      ✓ Git installed (%s)\n" "$git_ver"
    else
        printf "      ✗ Git is not installed.\n" >&2
        failed=1
    fi

    # 2. GitHub CLI (optional during dry-run)
    if check_command_installed gh; then
        local gh_ver
        gh_ver=$(gh --version 2>/dev/null | head -n1)
        printf "      ✓ GitHub CLI installed (%s)\n" "$gh_ver"

        if [ "$dry_run" = "false" ]; then
            if gh auth status >/dev/null 2>&1; then
                printf "      ✓ GitHub authenticated\n"
            else
                printf "      ✗ GitHub CLI is not authenticated (run: gh auth login).\n" >&2
                failed=1
            fi
        else
            printf "      ✓ [DRY-RUN] GitHub auth check skipped\n"
        fi
    else
        if [ "$dry_run" = "true" ]; then
            printf "      ! [DRY-RUN] GitHub CLI (gh) not installed (not required in dry-run)\n"
        else
            printf "      ✗ GitHub CLI (gh) is not installed.\n" >&2
            failed=1
        fi
    fi

    # 3. PHP
    if check_command_installed php; then
        if check_php_version "8.3"; then
            local php_ver
            php_ver=$(php -r 'echo PHP_VERSION;')
            printf "      ✓ PHP installed (v%s >= 8.3)\n" "$php_ver"
        else
            local cur_php
            cur_php=$(php -r 'echo PHP_VERSION;' 2>/dev/null || echo "unknown")
            printf "      ✗ PHP version %s is below required 8.3.\n" "$cur_php" >&2
            failed=1
        fi
    else
        printf "      ✗ PHP is not installed (PHP >= 8.3 required).\n" >&2
        failed=1
    fi

    # 4. Python 3
    if check_command_installed python3; then
        local py_ver
        py_ver=$(python3 --version 2>/dev/null | head -n1)
        printf "      ✓ Python 3 installed (%s)\n" "$py_ver"
    else
        printf "      ✗ Python 3 is not installed.\n" >&2
        failed=1
    fi

    # 5. Composer
    if check_command_installed composer; then
        local comp_ver
        comp_ver=$(composer --version 2>/dev/null | awk '{print $3}')
        printf "      ✓ Composer installed (v%s)\n" "$comp_ver"
    else
        if [ "$dry_run" = "true" ]; then
            printf "      ! [DRY-RUN] Composer not found\n"
        else
            printf "      ✗ Composer is not installed.\n" >&2
            failed=1
        fi
    fi

    # 6. Node.js & Frontend Package Manager
    if check_command_installed node; then
        if check_node_version "18"; then
            local node_v
            node_v=$(node -v 2>/dev/null)
            printf "      ✓ Node.js installed (%s >= v18)\n" "$node_v"
        else
            printf "      ✗ Node.js version is below v18.\n" >&2
            failed=1
        fi
    else
        if [ "$dry_run" = "true" ]; then
            printf "      ! [DRY-RUN] Node.js not found\n"
        else
            printf "      ✗ Node.js is not installed (Node >= 18 required).\n" >&2
            failed=1
        fi
    fi

    if check_command_installed npm; then
        local npm_v
        npm_v=$(npm -v 2>/dev/null || echo "installed")
        printf "      ✓ Frontend package manager available (npm %s)\n" "$npm_v"
    elif check_command_installed pnpm; then
        printf "      ✓ Frontend package manager available (pnpm)\n"
    elif check_command_installed yarn; then
        printf "      ✓ Frontend package manager available (yarn)\n"
    elif [ "$dry_run" = "false" ]; then
        printf "      ✗ No frontend package manager found (npm, pnpm, or yarn required).\n" >&2
        failed=1
    fi

    return $failed
}
