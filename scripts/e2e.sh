#!/bin/bash

# The packed extension in a real OpenCart, in a container of its own: installed by the shop's own installer, set up, then a guest
# buys from one address after another over HTTP. The API is stood in for by scripts/stand-in.php, so no key is needed.
#
#   bash scripts/e2e.sh [<OpenCart version>...]
#
# In every 4.1 release unless told which, side by side. Up to 4.1.0.3 OpenCart takes the buyer's address from a header of theirs, so
# one release says nothing of the others. Under a minute, and three more for the image the first time.

set -euo pipefail

cd "$(dirname "$0")/.."
versions=(4.1.0.4 4.1.0.3 4.1.0.2 4.1.0.1 4.1.0.0)
[ $# -eq 0 ] || versions=("$@")
bash scripts/pack.sh > /dev/null
out="$(mktemp -d)"
trap 'rm -rf "$out"' EXIT
declare -A shops
for version in "${versions[@]}" ; do
    image="internetdata-opencart-e2e:${version}"
    docker build -q --build-arg "OPENCART=${version}" -t "$image" scripts > /dev/null
    docker run --rm --init -v "$PWD/dist:/dist:ro" -v "$PWD/scripts:/scripts:ro" "$image" bash /scripts/shop.sh > "${out}/${version}" 2>&1 &
    shops[$version]=$!
done
failed=0
for version in "${versions[@]}" ; do
    wait "${shops[$version]}" || failed=1
    sed "s/^/${version}: /" "${out}/${version}"
done
exit "$failed"
