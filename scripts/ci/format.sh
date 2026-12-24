#!/usr/bin/env bash

# Checks or fixes the formatting of PHP files changed since a base revision.
# Usage: format.sh check|fix [base-revision]

set -euo pipefail

mode="${1:-}"
base="${2:-${FORMAT_BASE:-main}}"

if [[ "$mode" != "check" && "$mode" != "fix" ]]; then
  echo 'Usage: format.sh check|fix [base-revision]' >&2
  exit 1
fi

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$repo_root"

git rev-parse --verify --quiet "${base}^{commit}" >/dev/null || {
  printf 'Formatting base revision [%s] is unavailable.\n' "$base" >&2
  exit 1
}
merge_base="$(git merge-base "$base" HEAD)"
changed="$(git diff --name-only --diff-filter=d "$merge_base" -- '*.php')"
untracked="$(git ls-files --others --exclude-standard -- '*.php')"

files=()
while IFS= read -r file; do
  if [[ -n "$file" ]]; then
    files+=("$file")
  fi
done <<< "${changed}"$'\n'"${untracked}"

if [[ "${#files[@]}" -eq 0 ]]; then
  printf 'No PHP files changed since %s.\n' "$merge_base"
  exit 0
fi

arguments=(--config=.php-cs-fixer.php --path-mode=intersection --sequential --diff)
printf 'Formatting %s: %s PHP file(s) changed since %s.\n' "$mode" "${#files[@]}" "$merge_base"
vendor/bin/php-cs-fixer "$mode" "${arguments[@]}" -- "${files[@]}"
