#!/bin/bash
# Full-page screenshot of the local WordPress: tools/shot.sh <path> [width] [height] [name]
# e.g. tools/shot.sh lc-test-product-collection/ 1440 4000
D=$(cd "$(dirname "$0")" && pwd); mkdir -p "$D/shots"; U=$(mktemp -d)
NAME=${4:-$(echo "${1:-home}" | tr '/' '_' | sed 's/_$//')}
OUT="$D/shots/$NAME-${2:-1440}.png"
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --disable-gpu --hide-scrollbars --no-first-run --user-data-dir="$U" \
  --force-device-scale-factor=1 --virtual-time-budget=8000 --window-size=${2:-1440},${3:-4000} \
  --screenshot="$OUT" "http://localhost:8890/$1" >/dev/null 2>&1
rm -rf "$U"; echo "$OUT"
