#!/bin/bash

# The packed extension in a real OpenCart, in a container of its own: installed by the shop's own installer, set up, then a guest
# buys from one address after another over HTTP. The API is stood in for by scripts/stand-in.php, so no key is needed.
#
#   bash scripts/e2e.sh [<OpenCart version>]
#
# Three minutes the first time, most of it building the image, and under a minute after that.

set -euo pipefail

cd "$(dirname "$0")/.."
version="${1:-4.1.0.4}"
image="internetdata-opencart-e2e:${version}"
bash scripts/pack.sh > /dev/null
docker build -q --build-arg "OPENCART=${version}" -t "$image" scripts > /dev/null
docker run --rm --init -v "$PWD/dist:/dist:ro" -v "$PWD/scripts:/scripts:ro" "$image" bash /scripts/shop.sh
