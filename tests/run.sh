#!/usr/bin/env bash
# Everything, in order, on a zip made from the current commit: run.sh [ZIP]. ONLY="1 2 3" runs some stages. See README.md.
set -uo pipefail
here=$(cd "$(dirname "$0")" && pwd)
export BOPAL_TESTS=${BOPAL_TESTS:-${TMPDIR:-/tmp}/bopal-tests}
only=${ONLY:-1 2 3 4 5 6 check} zip=${1:-$BOPAL_TESTS/buddy-ol-pal.zip} port=${PORT:-8160} failed=0
mkdir -p "$BOPAL_TESTS"
[ $# -gt 0 ] || git -C "$here/.." archive --prefix=buddy-ol-pal/ -o "$zip" HEAD
stop() { for pid in "$BOPAL_TESTS"/*.pid; do [ -f "$pid" ] && kill "$(cat "$pid")" 2>/dev/null; rm -f "$pid"; done; }
trap stop EXIT

stage() { # NAME COMMAND...
	echo; echo "=== $1"; shift
	"$@" || { failed=1; echo "=== FAILED"; }
}
bash "$here/site.sh" main "$port" "$zip" || exit 1
for n in $only; do
	case $n in
		1) stage "1. Setup guide" node "$here/1-setup.mjs" main "$port";;
		2) stage "2. Joining and using it" node "$here/2-members.mjs" main "$port";;
		3) stage "3. Settings and the Library" node "$here/3-library.mjs" main "$port";;
		4) stage "4. LifterLMS" node "$here/4-lifterlms.mjs" main "$port";;
		5) if [ -f "${GF_ZIPS:-}/gravityforms.zip" ]; then stage "5. Gravity Forms" node "$here/5-gravityforms.mjs" main "$port"; else echo; echo "=== 5. Gravity Forms: SKIPPED, it's a paid plugin (see README.md)"; fi;;
		6) bash "$here/site.sh" old $((port + 1)) && stage "6. Existing sites and themes" node "$here/6-sites.mjs" old $((port + 1)) "$zip" || failed=1;;
		check) stage "Plugin Check" bash "$here/plugin-check.sh" main;;
	esac
done
echo; [ $failed = 0 ] && echo "All passed." || echo "Something failed: look for FAIL above."
exit $failed
