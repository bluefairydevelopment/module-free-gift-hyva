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

# Where a package's files sit in the repository: "" for a one-package repository, "FreeGift/"
# in the monorepo. The docs-only cases put their files there, because the hook only looks there.
PKG="${PKG:-}"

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
        redgreen) echo "verdict VERDICT RED (installs 249 248)"; echo "verdict VERDICT GREEN (installs 249 248)"
              echo "verdict VERDICT GREEN (installs 249c 248c)" ;;
        counts) echo "verdict VERDICT GREEN (installs 249 248; 2 skipped allow-listed; 1 cases with 0 assertions)"
              echo "verdict VERDICT GREEN (installs 249c 248c)" ;;
        removed) echo "verdict VERDICT GREEN (installs 249 248; removed hyva-themes/*)"
              echo "verdict VERDICT GREEN (installs 249c 248c)" ;;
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
tag_push "A8 one pair RED is not read as GREEN" 1 "not GREEN" "$ONE_TAG" RIG_VERDICT="$WORK/red"

tag_push "A9 two tags in one push" 1 "push exactly one tag" \
    "$ONE_TAG
refs/tags/v9.9.8 $TAG_SHA refs/tags/v9.9.8 0000000000000000000000000000000000000000" RIG_VERDICT="$WORK/good"

tag_push "A10 a tag that is not a version" 1 "make it a version" \
    "refs/tags/latest $TAG_SHA refs/tags/latest 0000000000000000000000000000000000000000" RIG_VERDICT="$WORK/good"

# A local install named in the environment changes nothing: there is no local path to take.
tag_push "A11 MAGENTO_ROOT set and no verdict: still refused, nothing run" 1 "RIG_VERDICT is not set" \
    "$ONE_TAG" RIG_VERDICT= MAGENTO_ROOT=/var/www/m249

# A tag typed as an explicit refspec reports local_ref as HEAD or a branch. It lands as a tag,
# and must be judged as one.
tag_push "A12 HEAD:refs/tags/v9.9.9 with no verdict is still a tag, and refused" 1 "RIG_VERDICT is not set" \
    "HEAD $TAG_SHA refs/tags/v9.9.9 0000000000000000000000000000000000000000" RIG_VERDICT=
tag_push "A13 refs/heads/x:refs/tags/v9.9.9 with a good verdict is accepted as a tag" 0 "recorded verdict accepted" \
    "refs/heads/x $TAG_SHA refs/tags/v9.9.9 0000000000000000000000000000000000000000" RIG_VERDICT="$WORK/good"

mkverdict "$WORK/counts" "$TAG_TREE" counts
tag_push "A14 a GREEN pair carrying allow-listed skip and 0-assertion counts is accepted" 0 "recorded verdict accepted" \
    "$ONE_TAG" RIG_VERDICT="$WORK/counts"

mkverdict "$WORK/removed" "$TAG_TREE" removed
tag_push "A15 a pair gated with packages removed is not a release verdict" 1 "a release needs both" \
    "$ONE_TAG" RIG_VERDICT="$WORK/removed"

mkverdict "$WORK/redgreen" "$TAG_TREE" redgreen
tag_push "A16 a RED line refuses even beside a GREEN line for the same pair" 1 "not GREEN" \
    "$ONE_TAG" RIG_VERDICT="$WORK/redgreen"

# A throwaway repository runs no hooks of its own, wherever this suite runs.
mkdir -p "$WORK/no-hooks"
throwaway() {  # throwaway <dir>
    git init -q "$1"
    git -C "$1" config user.email gate@example.invalid
    git -C "$1" config user.name gate
    git -C "$1" config core.hooksPath "$WORK/no-hooks"
}

# --- DOCS-ONLY RELEASES, IN A THROWAWAY REPOSITORY -------------------------------------------
# rig tag writes "docs-only 1" and "docs-only-base <tag>" instead of the two pairs when nothing
# but documentation changed since the previous tag. The hook must recompute that diff itself.
docs_push() {  # docs_push <label> <want-rc> <want-substring> <base-in-verdict> <files-changed-after-base> [scope] [runs]
    # <files>: paths to touch; EIGNORE:<path> appends "<path> export-ignore" to .gitattributes.
    # [runs] (scope shipped only): good (default), none (RIG_GATE_RUNS unset), red, advisory.
    local label="$1" want_rc="$2" want_txt="$3" base="$4" after="$5" scope="${6:-}" runs="${7:-good}"
    local repo="$WORK/docs-$pass-$fail" out rc sha f gr="" ee_last="VERDICT GREEN (installs 249c 248c)" lint=block
    throwaway "$repo"
    mkdir -p "$repo/${PKG}src" "$repo/${PKG}docs" "$repo/${PKG}Test"
    echo x > "$repo/${PKG}src/a.php"; echo x > "$repo/${PKG}README.md"; echo x > "$repo/${PKG}Test/t.php"
    # As in the real packages, .gitattributes does not ship itself - so a change to it is visible
    # only through what it does to the archive (D12).
    printf 'Test/ export-ignore\n.gitattributes export-ignore\n%s' "${EXTRA_IGNORE:+$EXTRA_IGNORE export-ignore
}" > "$repo/${PKG}.gitattributes"
    git -C "$repo" add -A; git -C "$repo" commit -q -m base; git -C "$repo" tag v1.0.0
    git -C "$repo" branch gated
    git -C "$repo" checkout -q -b side; echo s >> "$repo/${PKG}README.md"; git -C "$repo" commit -qam side
    git -C "$repo" checkout -q -
    [ "$base" = GATED ] && base=$(git -C "$repo" rev-parse gated)
    [ "$base" = SIDE ] && base=$(git -C "$repo" rev-parse side)
    for f in $after; do
        case "$f" in
            EIGNORE:*) printf '%s export-ignore\n' "${f#EIGNORE:}" >> "$repo/${PKG}.gitattributes" ;;
            *) mkdir -p "$repo/$(dirname "${PKG}$f")"; echo y >> "$repo/${PKG}$f" ;;
        esac
    done
    git -C "$repo" add -A; [ -z "$after" ] || git -C "$repo" commit -q -m change
    sha=$(git -C "$repo" rev-parse HEAD)
    { echo "rig-verdict 1"; echo "tree $(git -C "$repo" rev-parse 'HEAD^{tree}')"
      echo "docs-only 1"; echo "docs-only-base $base"; [ -n "$scope" ] && echo "docs-only-scope $scope"
      [ -n "$scope" ] && echo "docs-only-runs 20261210-000000-1 20261210-000000-2"
      echo "verdict VERDICT GREEN (docs-only; composer validate only, base $base)"; } > "$repo.verdict"
    if [ -n "$scope" ] && [ "$runs" != none ]; then
        gr="$repo.runs"; [ "$runs" = red ] && ee_last="VERDICT RED (installs 249c 248c)"; [ "$runs" = advisory ] && lint=advisory
        mkdir -p "$gr/20261210-000000-1" "$gr/20261210-000000-2"
        printf 'info tree Pkg HEAD %s dirty=0 manifest x\ninfo lint mode: block\nVERDICT GREEN (installs 249 248)\n' "$base" > "$gr/20261210-000000-1/summary"
        printf 'info tree Pkg HEAD %s dirty=0 manifest x\ninfo lint mode: %s\n%s\n' "$base" "$lint" "$ee_last" > "$gr/20261210-000000-2/summary"
    fi
    out=$(cd "$repo" && RIG_VERDICT="$repo.verdict" RIG_GATE_RUNS="$gr" bash "$HOOK" origin x \
        <<< "refs/tags/v1.0.1 $sha refs/tags/v1.0.1 0000000000000000000000000000000000000000" 2>&1)
    rc=$?
    check "$label" "$want_rc" "$want_txt" "$rc" "$out"
}

docs_push "D1 only docs changed since the base: the docs-only verdict is accepted" 0 "docs-only release" \
    v1.0.0 docs/guide.pdf
docs_push "D2 a .php changed since the base: the docs-only claim is refused" 1 "files other than documentation" \
    v1.0.0 src/a.php
docs_push "D3 a base that does not exist: the docs-only claim is refused" 1 "files other than documentation" \
    v0.0.0-nope docs/guide.pdf

# Measured from a commit gated GREEN on both pairs: only shipped files count.
docs_push "D4 since a gated commit, a non-shipped test and docs changed: accepted" 0 "docs-only release" \
    GATED "Test/t.php CHANGELOG.md" shipped
docs_push "D5 since a gated commit, a shipped .php changed: refused" 1 "files other than documentation" \
    GATED src/a.php shipped
docs_push "D6 a gated base that is not an ancestor of the tag: refused" 1 "not an ancestor" \
    SIDE docs/guide.pdf shipped
docs_push "D7 the same non-shipped test change with NO scope (plain diff since the tag): refused" 1 "files other than documentation" \
    v1.0.0 Test/t.php
docs_push "D8 a scope the hook does not know: refused" 1 "unknown docs-only scope" \
    GATED docs/guide.pdf everything
docs_push "D9 shipped scope with no run records handed over: refused" 1 "RIG_GATE_RUNS is not set" \
    GATED "CHANGELOG.md" shipped none
docs_push "D10 shipped scope whose named Commerce run is RED: refused" 1 "is not GREEN" \
    GATED "CHANGELOG.md" shipped red
docs_push "D11 shipped scope whose named run only advised on lint: refused" 1 "did not block on lint" \
    GATED "CHANGELOG.md" shipped advisory
docs_push "D12 an export-ignore that stops shipping src/ (blobs unchanged): refused" 1 "files other than documentation" \
    GATED "EIGNORE:src/ CHANGELOG.md" shipped
# The tag IS the gated commit, or only unshipped files changed since it: the gated runs tested
# exactly what ships (2026-12-10: Free Gift 1.2.5 re-gated a whole edition pair for this).
docs_push "D13 the tag is the gated commit itself (shipped scope): accepted" 0 "docs-only release" \
    GATED "" shipped
docs_push "D14 since a gated commit only a non-shipped test changed: accepted" 0 "docs-only release" \
    GATED "Test/t.php" shipped
docs_push "D15 CONTROL nothing changed since the previous TAG (no scope): still refused" 1 "nothing changed since" \
    v1.0.0 ""
docs_push "D16 CONTROL the tag is the gated commit but its Commerce run is RED: refused" 1 "is not GREEN" \
    GATED "" shipped red
EXTRA_IGNORE='*' docs_push "D17 the tag is the gated commit but the package ships no files: refused" 1 "ships no files" \
    GATED "" shipped

# --- THE BRANCH RULE, IN A THROWAWAY REPOSITORY ----------------------------------------------
branch_push() {  # branch_push <label> <want-rc> <want-substring> <file>...
    local label="$1" want_rc="$2" want_txt="$3"; shift 3
    local repo="$WORK/repo-$pass-$fail" out rc f
    throwaway "$repo"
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
branch_push "B2 three commits with no CHANGELOG.md change are refused" 1 "CHANGELOG.md has" \
    src/a.php src/b.php src/c.php

# A new branch made from commits the remote already has brings nothing new to describe.
new_branch_of_pushed() {  # new_branch_of_pushed <label> <want-rc> <want-substring> <push-first:yes|no>
    local label="$1" want_rc="$2" want_txt="$3" first="$4"
    local repo="$WORK/nb-$pass-$fail" out rc
    throwaway "$repo"; git init -q --bare "$repo.git"
    echo x > "$repo/a.php"; git -C "$repo" add a.php; git -C "$repo" commit -q -m a
    git -C "$repo" remote add origin "$repo.git"
    [ "$first" = yes ] && git -C "$repo" push -q origin HEAD:refs/heads/main
    git -C "$repo" fetch -q origin 2>/dev/null
    out=$(cd "$repo" && bash "$HOOK" origin "$repo.git" \
        <<< "refs/heads/main $(git -C "$repo" rev-parse HEAD) refs/heads/release-x 0000000000000000000000000000000000000000" 2>&1)
    rc=$?
    check "$label" "$want_rc" "$want_txt" "$rc" "$out"
}
new_branch_of_pushed "B3 a new branch of commits already on the remote is accepted" 0 "" yes
new_branch_of_pushed "B4 the same branch, its commit NOT on the remote, is refused" 1 "CHANGELOG.md has" no

echo
echo "  $pass passed, $fail failed, $((pass+fail)) cases"
[ "$fail" = 0 ] || exit 1
