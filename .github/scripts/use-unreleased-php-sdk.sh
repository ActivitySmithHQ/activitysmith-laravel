#!/usr/bin/env bash
# Lets a pull request test against a PHP SDK version that is not on Packagist yet.
#
# When composer.json requires an unreleased version, this script installs the PHP SDK
# from its open release pull request. CI runs it for pull requests only: on main, the
# required version must be on Packagist, because users install it from there.
set -euo pipefail

package="activitysmith/activitysmith"
repo="ActivitySmithHQ/activitysmith-php"
target="${PHP_SDK_DIR:-${RUNNER_TEMP:?}/activitysmith-php}"

version="$(jq -r --arg p "$package" '.require[$p]' composer.json | sed 's/^[^0-9]*//')"
if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "::error::Cannot read the PHP SDK version from composer.json. Write it as ^X.Y.Z."
  exit 1
fi

published="$(curl -fsSL --retry 3 "https://repo.packagist.org/p2/$package.json" |
  jq -r --arg p "$package" '.packages[$p][].version')"
if grep -qxE "v?${version//./\\.}" <<<"$published"; then
  echo "PHP SDK $version is on Packagist."
  exit 0
fi

# Only branches of the repository itself, never forks.
heads="$(gh api "repos/$repo/pulls?state=open&per_page=100" \
  --jq ".[] | select(.head.repo.full_name == \"$repo\") | [.number, .head.sha] | @tsv")"
while IFS=$'\t' read -r number sha; do
  [[ -n "$sha" ]] || continue
  source="$(gh api "repos/$repo/contents/src/Version.php?ref=$sha" -H "Accept: application/vnd.github.raw")"
  grep -qF "VERSION = '$version'" <<<"$source" || continue

  git init -q "$target"
  git -C "$target" fetch -q --depth 1 "https://github.com/$repo.git" "$sha"
  git -C "$target" checkout -q FETCH_HEAD
  composer config repositories.php-sdk --json \
    "$(jq -nc --arg url "$target" --arg p "$package" --arg v "$version" \
      '{type: "path", url: $url, options: {symlink: false, versions: {($p): $v}}}')"
  echo "::notice::PHP SDK $version is not on Packagist. Testing against $repo#$number. Release it before you merge this pull request."
  exit 0
done <<<"$heads"

echo "::error::PHP SDK $version is not on Packagist, and no open pull request in $repo has that version."
exit 1
