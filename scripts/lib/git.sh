#!/usr/bin/env bash
# ==============================================================================
# scripts/lib/git.sh
# Git configuration, initial commit, safety verification, and remote push.
# Compatible with Bash 3.2+ (macOS / Linux).
# ==============================================================================

if [ "${BASH_SOURCE[0]}" -ef "$0" ]; then
    echo "Error: git.sh must be sourced from another script." >&2
    exit 1
fi

ensure_git_config() {
    local project_dir="$1"

    local user_name user_email
    user_name=$(git -C "$project_dir" config user.name 2>/dev/null || git config --global user.name 2>/dev/null)
    user_email=$(git -C "$project_dir" config user.email 2>/dev/null || git config --global user.email 2>/dev/null)

    if [ -z "$user_name" ] || [ -z "$user_email" ]; then
        echo "Error: Git user.name or user.email is not configured." >&2
        echo "Please configure git identity:" >&2
        echo "  git config --global user.name \"Your Name\"" >&2
        echo "  git config --global user.email \"you@example.com\"" >&2
        return 1
    fi

    return 0
}

verify_no_secrets_staged() {
    local project_dir="$1"

    local staged
    staged=$(git -C "$project_dir" diff --cached --name-only 2>/dev/null)

    if echo "$staged" | grep -qE '(^|/)\.env($|\.(?!example$))|\.(pem|key|p12|pfx|jks)$|(^|/)id_rsa(\.pub)?$|(^|/)credentials\.json$'; then
        echo "Security Error: Sensitive file detected in git staging area!" >&2
        git -C "$project_dir" reset HEAD -- .env .env.local .env.production '*.pem' '*.key' '*.p12' '*.pfx' '*.jks' 'credentials.json' 2>/dev/null || true
        return 1
    fi

    return 0
}

stage_and_commit_identity() {
    local project_dir="$1"
    local commit_msg="${2:-chore: initialize project from ProjectStarter v2.0}"

    if [ ! -d "$project_dir/.git" ]; then
        echo "Error: '$project_dir' is not a git repository." >&2
        return 1
    fi

    local candidate_files=(
        "composer.json"
        "package.json"
        ".env.example"
        "README.md"
        "config/app.php"
        "config/platform.php"
    )

    for file in "${candidate_files[@]}"; do
        if [ -f "$project_dir/$file" ]; then
            git -C "$project_dir" add "$file" 2>/dev/null || true
        fi
    done

    if [ -f "$project_dir/.env" ]; then
        git -C "$project_dir" rm --cached .env >/dev/null 2>&1 || \
        git -C "$project_dir" reset HEAD .env >/dev/null 2>&1 || true
    fi

    verify_no_secrets_staged "$project_dir" || return 1

    if git -C "$project_dir" diff --cached --quiet; then
        echo "      Notice: No identity changes to commit."
        return 0
    fi

    git -C "$project_dir" commit -m "$commit_msg"
}

push_initial_commit() {
    local project_dir="$1"
    local branch="${2:-main}"

    if [ ! -d "$project_dir/.git" ]; then
        echo "Error: '$project_dir' is not a git repository." >&2
        return 1
    fi

    git -C "$project_dir" branch -M "$branch" 2>/dev/null || true

    echo "      Pushing to origin/$branch..."
    if ! git -C "$project_dir" push -u origin "$branch"; then
        echo "✗ Failed to push to GitHub remote repository." >&2
        echo "  Your local project is preserved at: $project_dir" >&2
        echo "  To push manually later, run:" >&2
        echo "    cd '$project_dir' && git push -u origin $branch" >&2
        return 1
    fi

    return 0
}
