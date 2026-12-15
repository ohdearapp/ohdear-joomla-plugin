#!/usr/bin/env sh
# Installs Joomla (when it is not installed yet) and then the extension zip. Set JOOMLA to the running major version.
set -e
cd "$(dirname "$0")/.."
zip=$(./build.sh)

version=${JOOMLA:-6}
service=joomla
echo "== Joomla $version at https://ohdear-joomla.test"

# On a fresh volume the image copies Joomla in before Apache starts, so wait for Apache.
tries=0
until docker compose exec -T "$service" curl -s -o /dev/null http://localhost/; do
  tries=$((tries + 1))
  if [ "$tries" -gt 120 ]; then
    echo "Joomla $version did not start; check: docker compose logs $service" >&2
    exit 1
  fi
  sleep 1
done

if ! docker compose exec -T "$service" test -f configuration.php; then
  docker compose exec -T -u www-data "$service" php installation/joomla.php install \
    --site-name="Oh Dear Joomla $version" \
    --admin-user="Admin" --admin-username=admin --admin-password=admin-password-123 \
    --admin-email=admin@example.com \
    --db-type=mysqli --db-host=db --db-user=root --db-pass=root \
    --db-name="joomla$version" --db-prefix=jos_ --db-encryption=0 \
    --no-interaction
fi

# Traefik terminates HTTPS, so Joomla has to trust its X-Forwarded headers to build https:// URLs.
docker compose exec -T "$service" sed -i 's/public $behind_loadbalancer = false;/public $behind_loadbalancer = true;/' configuration.php

docker compose cp "$zip" "$service":/tmp/com_ohdear.zip
docker compose exec -T "$service" chown www-data /tmp/com_ohdear.zip
docker compose exec -T -u www-data "$service" php cli/joomla.php extension:install --path=/tmp/com_ohdear.zip
