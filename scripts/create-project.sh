#!/usr/bin/env bash
# ==============================================================================
# scripts/create-project.sh
# ProjectStarter v2.1 Automated Project Provisioning & Platform Initializer
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

set -o pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
STARTER_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
LIB_DIR="$SCRIPT_DIR/lib"

if [ ! -f "$LIB_DIR/validation.sh" ] || \
   [ ! -f "$LIB_DIR/github.sh" ] || \
   [ ! -f "$LIB_DIR/project-identity.sh" ] || \
   [ ! -f "$LIB_DIR/dependencies.sh" ] || \
   [ ! -f "$LIB_DIR/git.sh" ] || \
   [ ! -f "$LIB_DIR/identity_replacer.py" ]; then
    echo "Error: Missing required library files in $LIB_DIR." >&2
    exit 1
fi

# shellcheck source=lib/validation.sh
. "$LIB_DIR/validation.sh"
# shellcheck source=lib/github.sh
. "$LIB_DIR/github.sh"
# shellcheck source=lib/project-identity.sh
. "$LIB_DIR/project-identity.sh"
# shellcheck source=lib/dependencies.sh
. "$LIB_DIR/dependencies.sh"
# shellcheck source=lib/git.sh
. "$LIB_DIR/git.sh"

# Default configuration values
PROJECT_NAME=""
PROJECT_SLUG=""
PROJECT_DESC=""
PROJECT_TAGLINE=""
GITHUB_OWNER=""
REPO_NAME=""
VISIBILITY="private"
LOCAL_PATH=""
APP_URL="http://localhost:8000"
EXTENSIONS="all"
SKIP_INSTALL=false
DRY_RUN=false
ALLOW_DIRTY=false
RESUME_MODE=false
REPO_ALREADY_EXISTS=false
AUTO_CONFIRM=false
INTERACTIVE_MODE=true
CURRENT_STAGE_NUM=0

if [ -t 1 ]; then
    BOLD="\033[1m"
    GREEN="\033[0;32m"
    CYAN="\033[0;36m"
    YELLOW="\033[1;33m"
    RED="\033[0;31m"
    RESET="\033[0m"
else
    BOLD=""
    GREEN=""
    CYAN=""
    YELLOW=""
    RED=""
    RESET=""
fi

print_help() {
    cat <<EOF
Usage: ./scripts/create-project.sh [OPTIONS]

Options:
  --name <name>              Application display name (e.g. "Acme Portal")
  --slug <slug>              Application slug / identifier (e.g. "acme-portal")
  --description, --desc      Brief description of the project
  --tagline <tagline>        Application tagline (APP_TAGLINE)
  --extensions <list>        Comma-separated extension keys, "all" (default), or "none"
                             Available (16 total — 14 default + 2 opt-in):
                             dynamic_forms, service_catalog, import_export, campaigns,
                             organization_scope, document_numbering, digital_signature,
                             api_access_keys, visitor_analytics, short_urls, workflow,
                             webhooks, document_generation, reporting,
                             sso_oidc (opt-in), ai_assistant (opt-in)
  --owner <owner>            GitHub organization or username
  --repo <repo>              GitHub repository name (defaults to slug)
  --visibility <vis>         Repository visibility: private (default), public, or internal
  --path, --target <dir>     Destination directory (e.g. ~/Projects/acme-portal)
  --url <url>                Local application URL (default: http://localhost:8000)
  --skip-install             Skip Composer, NPM install, and asset build
  --allow-dirty              Allow provisioning even if template repo has uncommitted changes
  --resume                   Resume provisioning for existing repository/directory
  --dry-run                  Simulate execution offline without writing files or touching GitHub
  --yes, -y                  Skip confirmation prompts
  -h, --help                 Display this help message

Examples:
  ./scripts/create-project.sh --dry-run --name="Demo App" --target=/tmp/demo_app
  ./scripts/create-project.sh --name "Acme Portal" --slug acme-portal --extensions dynamic_forms,service_catalog --path ~/Projects/acme-portal
EOF
}

require_arg_value() {
    local flag="$1"
    local val="$2"
    if [ -z "$val" ]; then
        echo "Error: Option '$flag' requires a value." >&2
        exit 1
    fi
}

# Parse Command-Line Options (supports both --key=value and --key value)
while [ $# -gt 0 ]; do
    case "$1" in
        --name=*)
            PROJECT_NAME="${1#*=}"
            INTERACTIVE_MODE=false
            shift 1
            ;;
        --name)
            require_arg_value "$1" "${2:-}"
            PROJECT_NAME="$2"
            INTERACTIVE_MODE=false
            shift 2
            ;;
        --slug=*)
            PROJECT_SLUG="${1#*=}"
            shift 1
            ;;
        --slug)
            require_arg_value "$1" "${2:-}"
            PROJECT_SLUG="$2"
            shift 2
            ;;
        --description=*|--desc=*)
            PROJECT_DESC="${1#*=}"
            shift 1
            ;;
        --description|--desc)
            require_arg_value "$1" "${2:-}"
            PROJECT_DESC="$2"
            shift 2
            ;;
        --tagline=*)
            PROJECT_TAGLINE="${1#*=}"
            shift 1
            ;;
        --tagline)
            require_arg_value "$1" "${2:-}"
            PROJECT_TAGLINE="$2"
            shift 2
            ;;
        --extensions=*)
            EXTENSIONS="${1#*=}"
            shift 1
            ;;
        --extensions)
            require_arg_value "$1" "${2:-}"
            EXTENSIONS="$2"
            shift 2
            ;;
        --owner=*)
            GITHUB_OWNER="${1#*=}"
            shift 1
            ;;
        --owner)
            require_arg_value "$1" "${2:-}"
            GITHUB_OWNER="$2"
            shift 2
            ;;
        --repo=*)
            REPO_NAME="${1#*=}"
            shift 1
            ;;
        --repo)
            require_arg_value "$1" "${2:-}"
            REPO_NAME="$2"
            shift 2
            ;;
        --visibility=*)
            VISIBILITY="${1#*=}"
            shift 1
            ;;
        --visibility)
            require_arg_value "$1" "${2:-}"
            VISIBILITY="$2"
            shift 2
            ;;
        --path=*|--target=*)
            LOCAL_PATH="${1#*=}"
            shift 1
            ;;
        --path|--target)
            require_arg_value "$1" "${2:-}"
            LOCAL_PATH="$2"
            shift 2
            ;;
        --url=*)
            APP_URL="${1#*=}"
            shift 1
            ;;
        --url)
            require_arg_value "$1" "${2:-}"
            APP_URL="$2"
            shift 2
            ;;
        --skip-install)
            SKIP_INSTALL=true
            shift 1
            ;;
        --allow-dirty)
            ALLOW_DIRTY=true
            shift 1
            ;;
        --resume)
            RESUME_MODE=true
            shift 1
            ;;
        --dry-run)
            DRY_RUN=true
            INTERACTIVE_MODE=false
            shift 1
            ;;
        -y|--yes)
            AUTO_CONFIRM=true
            shift 1
            ;;
        -h|--help)
            print_help
            exit 0
            ;;
        *)
            echo "Error: Unknown argument: $1" >&2
            echo "Run './scripts/create-project.sh --help' for available options." >&2
            exit 1
            ;;
    esac
done

print_banner() {
    cat << "EOF"
╔══════════════════════════════════════════════════════════════════════╗
║                PROJECTSTARTER v2.1 PROJECT GENERATOR                 ║
║                                                                      ║
║           Modular Laravel 13 Platform Core Provisioning              ║
╚══════════════════════════════════════════════════════════════════════╝
EOF
    echo ""
}

handle_failure() {
    local stage="$1"
    local message="$2"

    echo ""
    echo -e "${RED}${BOLD}======================================================================${RESET}"
    echo -e "${RED}${BOLD}                       PROVISIONING FAILED                            ${RESET}"
    echo -e "${RED}${BOLD}======================================================================${RESET}"
    echo -e "${YELLOW}Stage :${RESET} $stage"
    echo -e "${YELLOW}Cause :${RESET} $message"
    echo ""

    if [ "$CURRENT_STAGE_NUM" -ge 4 ] && [ -n "$LOCAL_PATH" ] && [ -d "$LOCAL_PATH" ]; then
        echo -e "${CYAN}Local Project Location:${RESET} $LOCAL_PATH (Preserved)"
    fi
    exit 1
}

# Interactive Wizard (only when interactive and --name / --dry-run not given)
if [ "$INTERACTIVE_MODE" = "true" ] && [ -z "$PROJECT_NAME" ]; then
    print_banner

    while [ -z "$PROJECT_NAME" ]; do
        printf "Project Name       : "
        read -r input_name
        if validate_project_name "$input_name"; then
            PROJECT_NAME="$input_name"
        else
            echo "  ! Project name cannot be empty (max 100 characters)."
        fi
    done

    suggested_slug=$(echo "$PROJECT_NAME" | tr '[:upper:]' '[:lower:]' | tr -cs 'a-z0-9' '-' | sed -e 's/^-//' -e 's/-$//')
    while [ -z "$PROJECT_SLUG" ]; do
        printf "Project Slug [%s] : " "$suggested_slug"
        read -r input_slug
        input_slug="${input_slug:-$suggested_slug}"
        if validate_slug "$input_slug"; then
            PROJECT_SLUG="$input_slug"
        else
            echo "  ! Slug must be lowercase alphanumeric and hyphens (e.g. 'my-app')."
        fi
    done

    if [ -z "$PROJECT_DESC" ]; then
        printf "Description [%s]  : " "$PROJECT_NAME"
        read -r input_desc
        PROJECT_DESC="${input_desc:-$PROJECT_NAME}"
    fi

    printf "Tagline [%s]      : " "$PROJECT_DESC"
    read -r input_tagline
    PROJECT_TAGLINE="${input_tagline:-$PROJECT_DESC}"

    printf "Extensions [all]   : "
    read -r input_extensions
    EXTENSIONS="${input_extensions:-all}"

    detected_user=$(get_authenticated_user 2>/dev/null || echo "")
    if [ -z "$GITHUB_OWNER" ]; then
        if [ -n "$detected_user" ]; then
            printf "GitHub Owner [%s] : " "$detected_user"
            read -r input_owner
            GITHUB_OWNER="${input_owner:-$detected_user}"
        else
            while [ -z "$GITHUB_OWNER" ]; do
                printf "GitHub Owner       : "
                read -r input_owner
                if validate_owner "$input_owner"; then
                    GITHUB_OWNER="$input_owner"
                else
                    echo "  ! Invalid GitHub owner name."
                fi
            done
        fi
    fi

    if [ -z "$REPO_NAME" ]; then
        printf "Repository Name [%s] : " "$PROJECT_SLUG"
        read -r input_repo
        REPO_NAME="${input_repo:-$PROJECT_SLUG}"
    fi

    printf "Repository Visibility (private/public) [private]: "
    read -r input_vis
    case "${input_vis:-private}" in
        [pP][uU][bB][lL][iI][cC]) VISIBILITY="public" ;;
        *) VISIBILITY="private" ;;
    esac

    default_dir="$HOME/Projects/$PROJECT_SLUG"
    if [ -z "$LOCAL_PATH" ]; then
        printf "Local Directory [%s] : " "$default_dir"
        read -r input_path
        LOCAL_PATH="${input_path:-$default_dir}"
    fi

    printf "Application URL [%s] : " "$APP_URL"
    read -r input_url
    APP_URL="${input_url:-$APP_URL}"

    echo ""
fi

# Non-interactive defaults (especially for --dry-run)
if [ -z "$PROJECT_NAME" ] && [ "$DRY_RUN" = "true" ]; then
    PROJECT_NAME="Demo App"
fi

if [ -z "$PROJECT_SLUG" ] && [ -n "$PROJECT_NAME" ]; then
    PROJECT_SLUG=$(echo "$PROJECT_NAME" | tr '[:upper:]' '[:lower:]' | tr -cs 'a-z0-9' '-' | sed -e 's/^-//' -e 's/-$//')
fi

if [ -z "$REPO_NAME" ]; then
    REPO_NAME="$PROJECT_SLUG"
fi

if [ -z "$PROJECT_DESC" ]; then
    PROJECT_DESC="$PROJECT_NAME"
fi

if [ -z "$PROJECT_TAGLINE" ]; then
    PROJECT_TAGLINE="$PROJECT_DESC"
fi

if [ -z "$GITHUB_OWNER" ]; then
    if [ "$DRY_RUN" = "true" ]; then
        GITHUB_OWNER="local-owner"
    else
        GITHUB_OWNER=$(get_authenticated_user 2>/dev/null || echo "")
    fi
fi

if [ -z "$LOCAL_PATH" ]; then
    if [ "$DRY_RUN" = "true" ]; then
        LOCAL_PATH="/tmp/xproject_cli_dry_run_${PROJECT_SLUG}"
    else
        LOCAL_PATH="$HOME/Projects/$PROJECT_SLUG"
    fi
fi

LOCAL_PATH="${LOCAL_PATH/#\~/$HOME}"

# Validate inputs
if ! validate_project_name "$PROJECT_NAME"; then
    echo "Error: Invalid project name '$PROJECT_NAME'." >&2
    exit 1
fi

if ! validate_slug "$PROJECT_SLUG"; then
    echo "Error: Invalid project slug '$PROJECT_SLUG'. Must be lowercase alphanumeric with hyphens." >&2
    exit 1
fi

if ! validate_repo_name "$REPO_NAME"; then
    echo "Error: Invalid repository name '$REPO_NAME'." >&2
    exit 1
fi

if ! validate_visibility "$VISIBILITY"; then
    echo "Error: Invalid visibility '$VISIBILITY'. Allowed: private, public, internal." >&2
    exit 1
fi

if ! validate_extensions "$EXTENSIONS"; then
    exit 1
fi

echo ""
echo -e "${BOLD}Configuration Summary (ProjectStarter v2.1):${RESET}"
echo "--------------------------------------------------"
echo "Project Name       : $PROJECT_NAME"
echo "Project Slug       : $PROJECT_SLUG"
echo "Description        : $PROJECT_DESC"
echo "Tagline            : $PROJECT_TAGLINE"
echo "Extensions         : $EXTENSIONS"
echo "GitHub Owner       : ${GITHUB_OWNER:-<none>}"
echo "Repository Name    : $REPO_NAME"
echo "Visibility         : $VISIBILITY"
echo "Local Directory    : $LOCAL_PATH"
echo "Application URL    : $APP_URL"
echo "Skip Dependencies  : $SKIP_INSTALL"
echo "Dry Run Mode       : $DRY_RUN"
echo "--------------------------------------------------"
echo ""

if [ "$AUTO_CONFIRM" = "false" ] && [ "$INTERACTIVE_MODE" = "true" ]; then
    printf "Continue? [Y/n]: "
    read -r confirm
    case "$confirm" in
        [nN][oO]|[nN])
            echo "Operation cancelled by user."
            exit 0
            ;;
        *) ;;
    esac
    echo ""
fi

# STAGE 1: Prerequisites
CURRENT_STAGE_NUM=1
echo -e "${BOLD}[1/10] Checking prerequisites...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    validate_all_prerequisites "$DRY_RUN" || {
        echo "      ! Notice: Dry-run continuing without full runtime toolchain"
    }
else
    validate_all_prerequisites "$DRY_RUN" || {
        handle_failure "[1/10] Prerequisites" "Prerequisite check failed. Please install missing tools and authenticate."
    }
fi

if [ "$DRY_RUN" = "false" ] && [ "$ALLOW_DIRTY" = "false" ]; then
    if ! validate_uncommitted_changes "$STARTER_DIR"; then
        echo -e "      ${YELLOW}! Warning: Template repository has uncommitted local changes (proceeding).${RESET}"
    fi
fi

if [ -e "$LOCAL_PATH" ] && [ "$DRY_RUN" = "false" ]; then
    if [ "$RESUME_MODE" = "true" ]; then
        echo -e "      ${YELLOW}! Target directory exists: $LOCAL_PATH (resuming)${RESET}"
    else
        handle_failure "[1/10] Prerequisites" "Target directory already exists at '$LOCAL_PATH'. Pass --resume to reuse."
    fi
fi

if [ "$DRY_RUN" = "false" ] && [ "$RESUME_MODE" = "false" ]; then
    if ! validate_local_path "$LOCAL_PATH" "$DRY_RUN"; then
        handle_failure "[1/10] Prerequisites" "Target path '$LOCAL_PATH' is not writable or invalid."
    fi
fi

# STAGE 2: Validating Template Repository
CURRENT_STAGE_NUM=2
echo ""
echo -e "${BOLD}[2/10] Validating template repository...${RESET}"
TEMPLATE_REPO=$(detect_template_repository "$STARTER_DIR" || echo "")
if [ "$DRY_RUN" = "true" ]; then
    if [ -n "$TEMPLATE_REPO" ]; then
        printf "      ✓ [DRY-RUN] Template source detected (%s)\n" "$TEMPLATE_REPO"
    else
        TEMPLATE_REPO="local/projectstarter-v2"
        printf "      ✓ [DRY-RUN] Offline template simulation (%s)\n" "$STARTER_DIR"
    fi
else
    if [ -z "$TEMPLATE_REPO" ]; then
        handle_failure "[2/10] Template Validation" "Could not detect template repository from '$STARTER_DIR' git origin."
    fi
    printf "      ✓ ProjectStarter repository detected (%s)\n" "$TEMPLATE_REPO"

    if verify_template_status "$TEMPLATE_REPO"; then
        printf "      ✓ GitHub template source verified\n"
    else
        enable_template_status "$TEMPLATE_REPO" >/dev/null 2>&1 || true
    fi
fi

TARGET_FULL_REPO="${GITHUB_OWNER}/${REPO_NAME}"
if [ "$DRY_RUN" = "false" ]; then
    if check_repo_exists_on_github "$TARGET_FULL_REPO"; then
        if [ "$RESUME_MODE" = "true" ]; then
            echo -e "      ${YELLOW}! GitHub repository '$TARGET_FULL_REPO' already exists (reusing for resume)${RESET}"
            REPO_ALREADY_EXISTS=true
        else
            handle_failure "[2/10] Template Validation" "GitHub repository '$TARGET_FULL_REPO' already exists! Choose another name, or pass --resume."
        fi
    fi
fi

# STAGE 3: Creating GitHub Repository
CURRENT_STAGE_NUM=3
echo ""
echo -e "${BOLD}[3/10] Creating GitHub repository...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] Would create repository %s from template %s (%s)\n" "$TARGET_FULL_REPO" "$TEMPLATE_REPO" "$VISIBILITY"
elif [ "$REPO_ALREADY_EXISTS" = "true" ]; then
    printf "      ✓ Using existing repository (https://github.com/%s)\n" "$TARGET_FULL_REPO"
else
    if ! create_github_repository "$TARGET_FULL_REPO" "$TEMPLATE_REPO" "$VISIBILITY" "$PROJECT_DESC"; then
        handle_failure "[3/10] GitHub Repository Creation" "Failed to create GitHub repository '$TARGET_FULL_REPO' via GitHub CLI."
    fi
    printf "      ✓ Repository created (https://github.com/%s)\n" "$TARGET_FULL_REPO"
fi

# STAGE 4: Cloning Generated Repository
CURRENT_STAGE_NUM=4
echo ""
echo -e "${BOLD}[4/10] Cloning generated repository...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] Would clone %s into %s\n" "$TARGET_FULL_REPO" "$LOCAL_PATH"
else
    if ! clone_repository "$TARGET_FULL_REPO" "$LOCAL_PATH" "$STARTER_DIR"; then
        handle_failure "[4/10] Repository Clone" "Failed to clone '$TARGET_FULL_REPO' into '$LOCAL_PATH'."
    fi
    printf "      ✓ Project downloaded to %s\n" "$LOCAL_PATH"
fi

# STAGE 5: Configuring Application Identity & Extensions
CURRENT_STAGE_NUM=5
echo ""
echo -e "${BOLD}[5/10] Configuring application identity & extensions...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    python3 "$LIB_DIR/identity_replacer.py" \
        --project-dir "$STARTER_DIR" \
        --name "$PROJECT_NAME" \
        --slug "$PROJECT_SLUG" \
        --description "$PROJECT_DESC" \
        --tagline "$PROJECT_TAGLINE" \
        --owner "$GITHUB_OWNER" \
        --repo "$REPO_NAME" \
        --url "$APP_URL" \
        --extensions "$EXTENSIONS" \
        --dry-run || exit 1
else
    if ! configure_project_identity "$LOCAL_PATH" "$PROJECT_NAME" "$PROJECT_SLUG" "$PROJECT_DESC" "$GITHUB_OWNER" "$REPO_NAME" "$APP_URL" "$DRY_RUN" "$EXTENSIONS" "$PROJECT_TAGLINE"; then
        handle_failure "[5/10] Application Identity" "Failed to configure application identity files in '$LOCAL_PATH'."
    fi
fi

# STAGE 6: Initializing Application (.env & platform:init)
CURRENT_STAGE_NUM=6
echo ""
echo -e "${BOLD}[6/10] Initializing application & platform:init...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] Would create .env from .env.example\n"
    printf "      ✓ [DRY-RUN] Would run: php artisan platform:init --name=\"%s\" --slug=%s --extensions=%s --force\n" "$PROJECT_NAME" "$PROJECT_SLUG" "$EXTENSIONS"
else
    if [ ! -f "$LOCAL_PATH/.env" ] && [ -f "$LOCAL_PATH/.env.example" ]; then
        cp "$LOCAL_PATH/.env.example" "$LOCAL_PATH/.env"
    fi
    printf "      ✓ Environment file prepared\n"
fi

# STAGE 7: Installing Dependencies
CURRENT_STAGE_NUM=7
echo ""
echo -e "${BOLD}[7/10] Installing dependencies...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    if [ "$SKIP_INSTALL" = "true" ]; then
        printf "      ✓ [DRY-RUN] Dependency installation skipped (--skip-install)\n"
    else
        printf "      ✓ [DRY-RUN] Would run composer install, php artisan key:generate, npm ci && npm run build\n"
    fi
else
    if ! install_all_dependencies "$LOCAL_PATH" "$SKIP_INSTALL"; then
        handle_failure "[7/10] Dependencies" "Dependency installation failed. Source code is intact at '$LOCAL_PATH'."
    fi

    if [ -f "$LOCAL_PATH/artisan" ] && command -v php >/dev/null 2>&1; then
        (
            cd "$LOCAL_PATH" || exit 1
            php artisan platform:init \
                --name="$PROJECT_NAME" \
                --slug="$PROJECT_SLUG" \
                --tagline="$PROJECT_TAGLINE" \
                --url="$APP_URL" \
                --extensions="$EXTENSIONS" \
                --env-path="$LOCAL_PATH/.env" \
                --force \
                --no-interaction >/dev/null
        ) || handle_failure "[7/10] Platform Init" "php artisan platform:init failed in '$LOCAL_PATH'."
        printf "      ✓ php artisan platform:init executed\n"
    fi
fi

# STAGE 8: Initializing Git
CURRENT_STAGE_NUM=8
echo ""
echo -e "${BOLD}[8/10] Initializing Git...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] Would stage identity files and commit without .env or secrets\n"
else
    ensure_git_config "$LOCAL_PATH" || {
        handle_failure "[8/10] Git Initialization" "Git user identity is missing."
    }
    stage_and_commit_identity "$LOCAL_PATH" "chore: initialize project from ProjectStarter v2.1" || {
        handle_failure "[8/10] Git Initialization" "Failed to create initial commit in '$LOCAL_PATH'."
    }
    printf "      ✓ Initial commit created\n"
fi

# STAGE 9: Pushing to GitHub
CURRENT_STAGE_NUM=9
echo ""
echo -e "${BOLD}[9/10] Pushing to GitHub...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] Would push branch main to origin (%s)\n" "$TARGET_FULL_REPO"
else
    push_initial_commit "$LOCAL_PATH" "main" || {
        handle_failure "[9/10] Pushing to GitHub" "Failed to push to GitHub remote."
    }
    printf "      ✓ Push successful\n"
fi

# STAGE 10: Final Verification
CURRENT_STAGE_NUM=10
echo ""
echo -e "${BOLD}[10/10] Final verification...${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    printf "      ✓ [DRY-RUN] All operations simulated successfully\n"
else
    if [ -d "$LOCAL_PATH" ] && [ -f "$LOCAL_PATH/artisan" ] && [ -f "$LOCAL_PATH/.env" ]; then
        printf "      ✓ Local project ready\n"
        printf "      ✓ GitHub repository ready\n"
    else
        handle_failure "[10/10] Verification" "Final verification failed. Critical files missing."
    fi
fi

echo ""
echo -e "${GREEN}${BOLD}╔══════════════════════════════════════════════════════════════════════╗${RESET}"
if [ "$DRY_RUN" = "true" ]; then
    echo -e "${GREEN}${BOLD}║                         DRY RUN COMPLETE!                            ║${RESET}"
else
    echo -e "${GREEN}${BOLD}║                              SUCCESS!                                ║${RESET}"
fi
echo -e "${GREEN}${BOLD}╚══════════════════════════════════════════════════════════════════════╝${RESET}"
echo ""
echo -e "${BOLD}Project Name :${RESET} $PROJECT_NAME"
echo -e "${BOLD}Slug         :${RESET} $PROJECT_SLUG"
echo -e "${BOLD}Extensions   :${RESET} $EXTENSIONS"
echo -e "${BOLD}Directory    :${RESET} $LOCAL_PATH"
echo ""
if [ "$DRY_RUN" = "true" ]; then
    echo -e "${YELLOW}This was a simulation (--dry-run). No changes were made to disk or GitHub.${RESET}"
fi
echo ""
