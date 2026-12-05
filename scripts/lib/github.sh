#!/usr/bin/env bash
# ==============================================================================
# scripts/lib/github.sh
# GitHub CLI and Template repository operations.
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

if [ "${BASH_SOURCE[0]}" -ef "$0" ]; then
    echo "Error: github.sh must be sourced from another script." >&2
    exit 1
fi

parse_github_remote() {
    local remote="$1"

    if [ -z "$remote" ]; then
        return 1
    fi

    local cleaned
    cleaned=$(echo "$remote" | sed 's/\.git$//')

    if echo "$cleaned" | grep -q '^git@github\.com:'; then
        echo "$cleaned" | sed 's/^git@github\.com://'
        return 0
    fi

    if echo "$cleaned" | grep -q '^ssh:\/\/git@github\.com\/'; then
        echo "$cleaned" | sed 's/^ssh:\/\/git@github\.com\///'
        return 0
    fi

    if echo "$cleaned" | grep -Eq '^https?:\/\/([^\/@]+@)?github\.com\/'; then
        echo "$cleaned" | sed -E 's/^https?:\/\/([^@\/]+@)?github\.com\///'
        return 0
    fi

    return 1
}

detect_template_repository() {
    local repo_dir="${1:-.}"

    if [ ! -d "$repo_dir/.git" ]; then
        return 1
    fi

    local remote_url
    remote_url=$(git -C "$repo_dir" remote get-url origin 2>/dev/null)

    if [ -z "$remote_url" ]; then
        return 1
    fi

    local parsed
    parsed=$(parse_github_remote "$remote_url")

    if [ -z "$parsed" ]; then
        return 1
    fi

    echo "$parsed"
    return 0
}

get_authenticated_user() {
    if ! command -v gh >/dev/null 2>&1; then
        return 1
    fi

    local user
    user=$(gh api user --jq '.login' 2>/dev/null)
    if [ -n "$user" ]; then
        echo "$user"
        return 0
    fi

    user=$(gh auth status 2>&1 | grep -E 'account [a-zA-Z0-9_-]+' | head -n1 | sed -E 's/.*account ([a-zA-Z0-9_-]+).*/\1/')
    if [ -n "$user" ]; then
        echo "$user"
        return 0
    fi

    return 1
}

verify_template_status() {
    local full_repo="$1"

    if ! command -v gh >/dev/null 2>&1; then
        return 1
    fi

    local is_template
    is_template=$(gh repo view "$full_repo" --json isTemplate --jq '.isTemplate' 2>/dev/null)

    if [ "$is_template" = "true" ]; then
        return 0
    fi

    return 1
}

enable_template_status() {
    local full_repo="$1"

    if ! command -v gh >/dev/null 2>&1; then
        return 1
    fi

    gh repo edit "$full_repo" --template >/dev/null 2>&1
}

check_repo_exists_on_github() {
    local full_repo="$1"

    if ! command -v gh >/dev/null 2>&1; then
        return 1
    fi

    if gh repo view "$full_repo" >/dev/null 2>&1; then
        return 0
    fi

    return 1
}

create_github_repository() {
    local target_repo="$1"
    local template_repo="$2"
    local visibility="${3:-private}"
    local description="${4:-}"

    if ! command -v gh >/dev/null 2>&1; then
        echo "Error: gh CLI is not available." >&2
        return 1
    fi

    local vis_flag="--private"
    if [ "$visibility" = "public" ]; then
        vis_flag="--public"
    elif [ "$visibility" = "internal" ]; then
        vis_flag="--internal"
    fi

    if [ -n "$description" ]; then
        gh repo create "$target_repo" \
            --template "$template_repo" \
            "$vis_flag" \
            --description "$description"
    else
        gh repo create "$target_repo" \
            --template "$template_repo" \
            "$vis_flag"
    fi
}

wait_for_repository_ready() {
    local target_repo="$1"
    local max_wait="${2:-60}"
    local elapsed=0
    local poll_interval=2

    printf "      Waiting for GitHub to initialize template repository"
    while [ "$elapsed" -lt "$max_wait" ]; do
        local is_empty
        is_empty=$(gh repo view "$target_repo" --json isEmpty --jq '.isEmpty' 2>/dev/null || echo "true")
        if [ "$is_empty" = "false" ]; then
            printf " done!\n"
            return 0
        fi
        printf "."
        sleep "$poll_interval"
        elapsed=$((elapsed + poll_interval))
    done

    printf " (proceeding)\n"
    return 0
}

clone_repository() {
    local full_repo="$1"
    local dest_dir="$2"
    local ref_dir="${3:-}"
    local use_ssh="${4:-false}"

    local clone_url
    if [ "$use_ssh" = "true" ]; then
        clone_url="git@github.com:${full_repo}.git"
    else
        clone_url="https://github.com/${full_repo}.git"
    fi

    wait_for_repository_ready "$full_repo" 60

    if [ -d "$dest_dir" ] && [ ! -f "$dest_dir/composer.json" ]; then
        echo "      Cleaning up incomplete previous clone in '$dest_dir'..."
        rm -rf "$dest_dir"
    fi

    if [ ! -d "$dest_dir" ]; then
        if [ -n "$ref_dir" ] && [ -d "$ref_dir/.git" ]; then
            echo "      Accelerating clone using local template objects (--dissociate)..."
            git -c http.postBuffer=524288000 -c http.version=HTTP/1.1 clone \
                --dissociate --reference "$ref_dir" "$clone_url" "$dest_dir"
        else
            git -c http.postBuffer=524288000 -c http.version=HTTP/1.1 clone "$clone_url" "$dest_dir"
        fi
    else
        echo "      Destination exists with valid files. Fetching latest from origin..."
        git -C "$dest_dir" remote set-url origin "$clone_url" 2>/dev/null || true
        git -C "$dest_dir" fetch origin main 2>/dev/null || true
        git -C "$dest_dir" checkout -f main 2>/dev/null || true
    fi

    local retries=0
    while [ ! -f "$dest_dir/composer.json" ] && [ "$retries" -lt 10 ]; do
        printf "      Waiting for template files to sync (%d/10)...\n" "$((retries + 1))"
        sleep 3
        git -C "$dest_dir" fetch origin main 2>/dev/null || git -C "$dest_dir" fetch origin 2>/dev/null || true
        git -C "$dest_dir" checkout -f main 2>/dev/null || true
        git -C "$dest_dir" reset --hard origin/main 2>/dev/null || true
        retries=$((retries + 1))
    done

    if [ ! -f "$dest_dir/composer.json" ]; then
        echo "Error: Cloned repository does not contain composer.json." >&2
        return 1
    fi

    return 0
}
