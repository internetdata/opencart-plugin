#!/bin/bash

# The extension as OpenCart's installer takes it: dist/internetdata.ocmod.zip, whose name is the extension's code, with
# install.json at its root.

set -euo pipefail

cd "$(dirname "$0")/../upload"
mkdir -p ../dist
rm -f ../dist/internetdata.ocmod.zip
zip -qrX ../dist/internetdata.ocmod.zip install.json admin catalog system
echo "dist/internetdata.ocmod.zip"
