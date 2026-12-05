#!/usr/bin/env bash
# ==============================================================================
# scripts/lib/dependencies.sh
# Composer and Frontend dependencies installation and asset compilation.
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

if [ "${BASH_SOURCE[0]}" -ef "$0" ]; then
    echo "Error: dependencies.sh must be sourced from another script." >&2
    exit 1
fi

detect_frontend_package_manager() {
    local project_dir="$1"

    if [ -f "$project_dir/pnpm-lock.yaml" ] && command -v pnpm >/dev/null 2>&1; then
        echo "pnpm"
        return 0
    elif [ -f "$project_dir/yarn.lock" ] && command -v yarn >/dev/null 2>&1; then
        echo "yarn"
        return 0
    elif [ -f "$project_dir/package-lock.json" ] && command -v npm >/dev/null 2>&1; then
        echo "npm"
        return 0
    elif command -v npm >/dev/null 2>&1; then
        echo "npm"
        return 0
    fi

    echo "none"
    return 1
}

install_composer_dependencies() {
    local project_dir="$1"

    if [ ! -f "$project_dir/composer.json" ]; then
        echo "Error: composer.json not found in '$project_dir'." >&2
        return 1
    fi

    echo "      Running composer install..."
    (
        cd "$project_dir" || exit 1
        composer install --no-interaction --prefer-dist --optimize-autoloader
    )
}

generate_application_key() {
    local project_dir="$1"

    if [ ! -f "$project_dir/artisan" ]; then
        echo "Error: artisan not found in '$project_dir'." >&2
        return 1
    fi

    echo "      Generating application key..."
    (
        cd "$project_dir" || exit 1
        php artisan key:generate --ansi --force
    )
}

install_frontend_dependencies() {
    local project_dir="$1"
    local pm
    pm=$(detect_frontend_package_manager "$project_dir")

    case "$pm" in
        pnpm)
            echo "      Installing frontend dependencies using pnpm..."
            (
                cd "$project_dir" || exit 1
                pnpm install --frozen-lockfile
            )
            ;;
        yarn)
            echo "      Installing frontend dependencies using yarn..."
            (
                cd "$project_dir" || exit 1
                yarn install
            )
            ;;
        npm)
            echo "      Installing frontend dependencies using npm..."
            (
                cd "$project_dir" || exit 1
                if [ -f "package-lock.json" ]; then
                    npm ci --no-audit || npm install --no-audit
                else
                    npm install --no-audit
                fi
            )
            ;;
        *)
            echo "Error: No suitable frontend package manager found (npm, pnpm, yarn)." >&2
            return 1
            ;;
    esac
}

build_frontend_assets() {
    local project_dir="$1"
    local pm
    pm=$(detect_frontend_package_manager "$project_dir")

    echo "      Building frontend assets using $pm run build..."
    (
        cd "$project_dir" || exit 1
        "$pm" run build
    )
}

install_all_dependencies() {
    local project_dir="$1"
    local skip_install="${2:-false}"

    if [ "$skip_install" = "true" ]; then
        printf "      ✓ Dependency installation skipped (--skip-install specified)\n"
        return 0
    fi

    if ! install_composer_dependencies "$project_dir"; then
        echo "✗ Failed to install Composer dependencies." >&2
        return 1
    fi
    printf "      ✓ Composer dependencies installed\n"

    if ! generate_application_key "$project_dir"; then
        echo "✗ Failed to generate application key." >&2
        return 1
    fi
    printf "      ✓ Application key generated\n"

    if ! install_frontend_dependencies "$project_dir"; then
        echo "✗ Failed to install frontend dependencies." >&2
        return 1
    fi
    printf "      ✓ Frontend dependencies installed\n"

    if ! build_frontend_assets "$project_dir"; then
        echo "✗ Failed to build frontend assets." >&2
        return 1
    fi
    printf "      ✓ Frontend assets built\n"

    return 0
}
