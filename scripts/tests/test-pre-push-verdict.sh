#!/usr/bin/env bash
#
# The pre-push hook's tag path, seen to accept AND to refuse.
#
#   bash scripts/tests/test-pre-push-verdict.sh
#
# The accept path lets a tag be pushed without running anything on this machine. A bug in it
# that wrongly accepts is invisible: the push succeeds, which is what it does when everything is
# right. The only way to know it still refuses is to make it refuse, on purpose, for each reason
# it claims to refuse for. There is no local fallback: every refusal exits 1 with its reason.
#
# Also driven here: the branch rule (a push with no CHANGELOG.md change is refused, one with it is
# accepted), run in a throwaway repository so it reads real commits.

set -u

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
HOOK="$ROOT/.githooks/pre-push"
WORK="$(mktemp -d "${TMPDIR:-/tmp}/pre-push-verdict.XXXXXX")"
trap 'rm -rf "$WORK"' EXIT

[ -r "$HOOK" ] || { echo "no hook at $HOOK" >&2; exit 2; }

TAG_SHA="$(git -C "$ROOT" rev-parse HEAD)"
TAG_TREE="$(git -C "$ROOT" rev-parse 'HEAD^{tree}')"
OTHER_TREE="$(git -C "$ROOT" rev-parse 'HEAD~1^{tree}')"
[ "$TAG_TREE" != "$OTHER_TREE" ] || { echo "HEAD and HEAD~1 have the same tree; the wrong-tree case would mean nothing" >&2; exit 2; }

pass=0; fail=0

check() {  # check <label> <want-rc> <want-substring> <got-rc> <output>
    # An empty <want-substring> means "any output, including none": grep reads no line from an
    # empty output and would fail the case for a hook that rightly said nothing.
    if [ "$4" = "$2" ] && { [ -z "$3" ] || printf '%s' "$5" | grep -qF "$3"; }; then
        printf '  ok    %s\n' "$1"; pass=$((pass+1))
    else
        printf '  FAIL  %s\n        wanted exit %s containing %s\n        got exit %s: %s\n' \
            "$1" "$2" "'$3'" "$4" "$(printf '%s' "$5" | tr '\n' ' ' | cut -c1-240)"
        fail=$((fail+1))
    fi
}

# Drive the hook exactly as git does: one refspec line per ref on stdin, from the repository root.
tag_push() {  # tag_push <label> <want-rc> <want-substring> <stdin> [env...]
    local label="$1" want_rc="$2" want_txt="$3" input="$4"; shift 4
    local out rc
    out=$(cd "$ROOT" && env "$@" bash "$HOOK" origin git@example.invalid:x/y.git <<< "$input" 2>&1)
    rc=$?
    check "$label" "$want_rc" "$want_txt" "$rc" "$out"
}

ONE_TAG="refs/tags/v9.9.9 $TAG_SHA refs/tags/v9.9.9 0000000000000000000000000000000000000000"

mkverdict() {  # mkverdict <file> <tree> <pairs:both|os|ee|none|red>
    { echo "rig-verdict 1"
      echo "tree $2"
      echo "repo module-free-gift-hyva"
      echo "version 9.9.9"
      case "$3" in
        both) echo "verdict VERDICT GREEN (installs 249 248)"; echo "run 20261210-000000-1"
              echo "verdict VERDICT GREEN (installs 249c 248c)"; echo "run 20261210-000000-2" ;;
        os)   echo "verdict VERDICT GREEN (installs 249 248)" ;;
        ee)   echo "verdict VERDICT GREEN (installs 249c 248c)" ;;
        red)  echo "verdict VERDICT RED (installs 249 248)"; echo "verdict VERDICT GREEN (installs 249c 248c)" ;;
        none) : ;;
      esac
    } > "$1"
}

echo "pre-push tag path"
echo "  tag sha  $TAG_SHA"
echo "  tag tree $TAG_TREE"
echo

# --- THE ONE CASE THAT MUST PASS -------------------------------------------------------------
mkverdict "$WORK/good" "$TAG_TREE" both
tag_push "A1 a verdict for THIS tree with both pairs GREEN is accepted" 0 "recorded verdict accepted" \
    "$ONE_TAG" RIG_VERDICT="$WORK/good"

# --- EVERY WAY IT MUST REFUSE ----------------------------------------------------------------
tag_push "A2 no RIG_VERDICT at all is refused, with nothing run locally instead" 1 "RIG_VERDICT is not set" \
    "$ONE_TAG" RIG_VERDICT=

tag_push "A3 a RIG_VERDICT naming a file that does not exist" 1 "cannot be read" \
    "$ONE_TAG" RIG_VERDICT="$WORK/nope"

mkverdict "$WORK/wrongtree" "$OTHER_TREE" both
tag_push "A4 a verdict for a DIFFERENT tree (the squash-merge trap)" 1 "does not vouch for what is being pushed" \
    "$ONE_TAG" RIG_VERDICT="$WORK/wrongtree"

mkverdict "$WORK/os" "$TAG_TREE" os
tag_push "A5 Open Source pair only" 1 "a release needs both" "$ONE_TAG" RIG_VERDICT="$WORK/os"

mkverdict "$WORK/ee" "$TAG_TREE" ee
tag_push "A6 Commerce pair only" 1 "a release needs both" "$ONE_TAG" RIG_VERDICT="$WORK/ee"

mkverdict "$WORK/none" "$TAG_TREE" none
tag_push "A7 right tree, no GREEN pair" 1 "a release needs both" "$ONE_TAG" RIG_VERDICT="$WORK/none"

mkverdict "$WORK/red" "$TAG_TREE" red
tag_push "A8 one pair RED is not read as GREEN" 1 "a release needs both" "$ONE_TAG" RIG_VERDICT="$WORK/red"

tag_push "A9 two tags in one push" 1 "push exactly one tag" \
    "$ONE_TAG
refs/tags/v9.9.8 $TAG_SHA refs/tags/v9.9.8 0000000000000000000000000000000000000000" RIG_VERDICT="$WORK/good"

tag_push "A10 a tag that is not a version" 1 "make it a version" \
    "refs/tags/latest $TAG_SHA refs/tags/latest 0000000000000000000000000000000000000000" RIG_VERDICT="$WORK/good"

# A local install named in the environment changes nothing: there is no local path to take.
tag_push "A11 MAGENTO_ROOT set and no verdict: still refused, nothing run" 1 "RIG_VERDICT is not set" \
    "$ONE_TAG" RIG_VERDICT= MAGENTO_ROOT=/var/www/m249

# --- THE BRANCH RULE, IN A THROWAWAY REPOSITORY ----------------------------------------------
branch_push() {  # branch_push <label> <want-rc> <want-substring> <file>...
    local label="$1" want_rc="$2" want_txt="$3"; shift 3
    local repo="$WORK/repo-$pass-$fail" out rc f
    git init -q "$repo"
    git -C "$repo" config user.email gate@example.invalid
    git -C "$repo" config user.name gate
    for f in "$@"; do
        mkdir -p "$repo/$(dirname "$f")"; echo x >> "$repo/$f"
        git -C "$repo" add "$f"; git -C "$repo" commit -q -m "commit $f"
    done
    out=$(cd "$repo" && bash "$HOOK" origin x \
        <<< "refs/heads/main $(git -C "$repo" rev-parse HEAD) refs/heads/main 0000000000000000000000000000000000000000" 2>&1)
    rc=$?
    check "$label" "$want_rc" "$want_txt" "$rc" "$out"
}

branch_push "B1 three commits, the middle one updating CHANGELOG.md, are accepted" 0 "" \
    src/a.php CHANGELOG.md src/b.php
branch_push "B2 three commits with no CHANGELOG.md change are refused" 1 "CHANGELOG.md has not been updated" \
    src/a.php src/b.php src/c.php

echo
echo "  $pass passed, $fail failed, $((pass+fail)) cases"
[ "$fail" = 0 ] || exit 1
