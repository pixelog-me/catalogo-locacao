#!/usr/bin/env bash
set -euo pipefail
out=$1
mkdir -p "$out"
field() { sed -n "s/^ \* $1: *//p" catalogo-locacao.php | tr -d '\r'; }
version=$(field Version)
awk -v v="## $version" '{ sub(/\r$/, "") } $0 == v { on = 1; next } /^## / { on = 0 } on' CHANGELOG.md | sed '/./,$!d' > "$out/notes.txt"
test -s "$out/notes.txt"
jq -n --arg version "$version" --arg requires "$(field 'Requires at least')" --arg requires_php "$(field 'Requires PHP')" --arg date "$(date -u +%F)" --rawfile notes "$out/notes.txt" '$ARGS.named' > "$out/update.json"
git archive --format=zip --prefix=catalogo-locacao/ -o "$out/catalogo-locacao.zip" HEAD
