#!/usr/bin/env sh
# Writes the update server XML for a built zip, which Joomla reads to offer the update.
# Usage: ./update-xml.sh <zip> <download-url> > updates.xml
set -e
cd "$(dirname "$0")"
zip=$1
url=$2
if [ -z "$zip" ] || [ -z "$url" ]; then
  echo "Usage: ./update-xml.sh <zip> <download-url>" >&2
  exit 1
fi

version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' extension/ohdear.xml | head -1)
if command -v sha512sum > /dev/null; then
  sha512=$(sha512sum "$zip" | cut -d' ' -f1)
else
  sha512=$(shasum -a 512 "$zip" | cut -d' ' -f1)
fi

cat <<XML
<?xml version="1.0" encoding="utf-8"?>
<updates>
    <update>
        <name>Oh Dear</name>
        <description>Oh Dear monitoring for your site</description>
        <element>com_ohdear</element>
        <type>component</type>
        <client>administrator</client>
        <version>$version</version>
        <infourl title="Oh Dear">https://github.com/ohdearapp/ohdear-joomla-plugin/releases/tag/$version</infourl>
        <downloads>
            <downloadurl type="full" format="zip">$url</downloadurl>
        </downloads>
        <sha512>$sha512</sha512>
        <tags>
            <tag>stable</tag>
        </tags>
        <maintainer>Oh Dear</maintainer>
        <maintainerurl>https://ohdear.app</maintainerurl>
        <targetplatform name="joomla" version="(4|5|6)\..*"/>
        <php_minimum>8.0</php_minimum>
    </update>
</updates>
XML
