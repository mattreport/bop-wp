#!/usr/bin/env bash
# WordPress.org's Plugin Check on a site from site.sh: plugin-check.sh NAME. Any error or warning fails, except:
# - NonPrefixedHooknameFound: our templates replace bbPress's, so they fire bbPress's own hooks for other plugins.
# - PostNotIn: the Courses page leaves out the few courses a member already takes.
set -uo pipefail
cd "${BOPAL_TESTS:-${TMPDIR:-/tmp}/bopal-tests}/$1" || exit 1
wp plugin install plugin-check --activate --quiet || exit 1
out=$(wp plugin check buddy-ol-pal --format=csv --fields=line,type,code,message --ignore-codes=WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in 2>&1)
code=$?
wp plugin deactivate plugin-check --uninstall --quiet
echo "$out"
[ $code = 0 ] && ! grep -qE '(^|,)(ERROR|WARNING),|Fatal|^Error' <<< "$out"
