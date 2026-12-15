#!/usr/bin/env sh
# Builds the installable zip from extension/, named after the manifest version.
set -e
cd "$(dirname "$0")"
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' extension/ohdear.xml | head -1)
mkdir -p build
rm -f "build/com_ohdear-$version.zip"
(cd extension && zip -qr "../build/com_ohdear-$version.zip" . -x '.*')
echo "build/com_ohdear-$version.zip"
