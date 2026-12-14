#!/usr/bin/env bash
set -euo pipefail

branch=automation/update-core
ref="refs/heads/$branch"
title="chore(core): update imported dependencies"
bot="$APP_SLUG[bot]"
repo="repos/$GITHUB_REPOSITORY"
body="$RUNNER_TEMP/body.md"

gh auth setup-git
git fetch --no-tags origin main
if [[ $(git rev-parse FETCH_HEAD) != "$GITHUB_SHA" ]]; then
  echo "main moved during verification. Run the workflow again." >&2
  exit 1
fi

previous=$(git ls-remote origin "$ref" | cut -f1)
pull=$(gh api --method GET "$repo/pulls" -f head="$GITHUB_REPOSITORY_OWNER:$branch" -f base=main -f state=all -F per_page=1 --jq '.[0] // {}')
number=$(jq -r 'select(.state == "open") | .number' <<< "$pull")

if [[ -n "$previous" || -n "$number" ]]; then
  # Only replace a tip explicitly recorded by this App on its last PR.
  if [[ -z "$previous" ]] || ! jq -e --arg bot "$bot" --arg sha "$previous" \
    '.user.login == $bot and (.body | contains("<!-- core-update: " + $sha + " -->"))' <<< "$pull" >/dev/null; then
    echo "Unrecognized automation branch or manual commits. Review the branch before retrying." >&2
    exit 1
  fi
  git fetch --no-tags origin "$ref"
  if [[ -n "$number" ]] && git diff --cached --quiet "$previous" --; then
    echo "PR #$number already contains these changes."
    exit 0
  fi
fi

id=$(gh api "users/$bot" --jq .id)
git config user.name "$bot"
git config user.email "$id+$bot@users.noreply.github.com"
commit=$(git commit-tree "$(git write-tree)" -p "$GITHUB_SHA" -m "$title")
echo "<!-- core-update: $commit -->" >> "$body"
git push --force-with-lease="$ref:$previous" origin "$commit:$ref"

if [[ -n "$number" ]]; then
  gh api --method PATCH "$repo/pulls/$number" -f title="$title" -F body=@"$body" --jq .html_url
else
  gh pr create --base main --head "$branch" --title "$title" --body-file "$body"
fi
