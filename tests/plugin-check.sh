#!/usr/bin/env bash
# WordPress.org's Plugin Check on a site from site.sh: plugin-check.sh NAME. Any error or warning fails, except:
# - NonPrefixedHooknameFound: our templates replace bbPress's, so they fire bbPress's own hooks for other plugins.
# - PostNotIn: the Courses page leaves out the few courses a member already takes.
set -uo pipefail
cd "${BOPAL_TESTS:-${TMPDIR:-/tmp}/bopal-tests}/$1" || exit 1
expected='NonPrefixedHooknameFound|PostNotIn_post__not_in'
# Once after it's switched on, LifterLMS opens its own setup guide, which ends the command without an error.
wp() { command wp "$@" --skip-plugins=lifterlms; }
wp plugin install plugin-check --activate --quiet || exit 1
out=$(wp plugin check buddy-ol-pal --format=csv --fields=line,type,code,message 2>&1)
wp plugin deactivate plugin-check --uninstall --quiet
# The expected warnings are always there, so without them the check didn't run.
grep -qE "$expected" <<< "$out" || { echo "$out"; echo "FAIL Plugin Check didn't run"; exit 1; }
found=$(grep -E '^[0-9]+,(ERROR|WARNING),|Fatal|^Error' <<< "$out" | grep -vE "$expected")
[ -z "$found" ] && echo "Nothing but the expected warnings." || { echo "$out" | grep -vE "$expected"; echo "FAIL Plugin Check"; exit 1; }
