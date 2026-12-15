# Oh Dear for Joomla

Integrates Joomla with [Oh Dear](https://ohdear.app) monitoring. It's the Joomla counterpart of the [Oh Dear WordPress plugin](https://github.com/ohdearapp/ohdear-wordpress-plugin), and it does the same things:

- **Your checks in Joomla.** **Components → Oh Dear** shows every Oh Dear check on your site's monitor, whether it passes and when it last ran. Each check has its own page. With write access you can request a new run, and turn checks on or off.
- **Fix broken links.** For each broken link, the extension finds the article or Custom module that holds it. You can **Edit** the URL, **Unlink** it (the text stays), or **Ignore** it in Oh Dear.
- **Health endpoint.** Oh Dear's application health check can read your database, disk space, Scheduled Tasks, PHP and Joomla versions, and pending extension updates.

It connects to Oh Dear with OAuth, like the WordPress plugin. It never asks for an API token.

## Requirements

- Joomla 4, 5 or 6
- PHP 8.0 or newer. Joomla 5 needs PHP 8.1 and Joomla 6 needs PHP 8.3 anyway. The installer refuses older PHP versions.
- MySQL, MariaDB or PostgreSQL

The code is written to PHP 8.0. Don't use PHP 8.1+ syntax (`readonly`, enums, `new` in initializers, first-class callables like `foo(...)`) or functions (`array_is_list`). `composer lint-php80` checks every file with PHP 8.0.

## Install

Build the zip, then upload it under **System → Install → Extensions**:

```bash
./build.sh   # writes build/com_ohdear-<version>.zip
```

## Connect

1. Open **Components → Oh Dear**. Only users who may manage the component see it.
2. Click **Yes, I have an account**, then **Continue with Oh Dear**.
3. In Oh Dear, pick the team that monitors this site. Tick **Write access** to request runs, turn checks on or off, and ignore broken links from Joomla.

The extension picks the monitor whose URL matches the site root. If the team has only one monitor, it uses that one.

## Health endpoint

```
https://your-site.com/index.php?option=com_ohdear&task=health.show&format=json
```

Enter that URL as the **Health report URL** in your monitor's Application health settings. Then copy the **Health report secret** from Oh Dear into **Oh Dear → Settings**. Until a secret is saved, the endpoint answers every request with a `401`.

| Check | Warns or fails when |
|-------|---------------------|
| Database Connectivity | Joomla can't query its database |
| Free Disk Space | Less than 100 MB is free |
| Scheduled Tasks | An enabled task is more than 10 minutes past its next run (Joomla 4.1+) |
| PHP Version | PHP is older than 8.2 |
| Joomla Version | Joomla is older than 5.0. Joomla 4 no longer gets security fixes. |
| Extension Updates | Joomla has found an update for an installed extension |

While the site is offline (System → Global Configuration → Site Offline), Joomla answers every frontend request with the offline page. The health endpoint is no exception.

## How it differs from the WordPress plugin

| | WordPress | Joomla |
|-|-----------|--------|
| Extension type | Plugin | Component `com_ohdear` |
| Settings and caches | `wp_options`, transients | the `#__ohdear_options` table |
| Who sees it | `manage_options` | `core.manage` on `com_ohdear` |
| Broken links are fixed in | posts, templates, template parts, synced patterns | articles and Custom modules |
| Undo | WordPress revisions | article versions, when versions are on. Modules have no versions. |
| Cron check | WP Cron | Scheduled Tasks |
| Updates check | Plugin updates | Extension updates (Joomla's own list) |
| Point at a local Oh Dear | `ohdear_api_base` filter | `OHDEAR_API_BASE` environment variable |

Settings live in their own table, not in the component's params. Saving the component's Options screen replaces all of its params, which would drop the OAuth tokens.

Joomla doesn't say which article or module a page's link comes from. So the extension searches every article and Custom module for the link, and only offers Edit and Unlink when exactly one of them holds it. Links in menus, other modules and templates only get **Ignore**.

## Development

The setup matches the WordPress plugin's: the site runs in Docker behind the Traefik container in the ohdear.app repo, and talks to your local Oh Dear at `https://ohdear.app.test`.

One-time setup:

1. In ohdear.app, create a certificate with mkcert and add it to `docker/traefik/dynamic/tls.yml`:
   ```bash
   cd docker/nginx/certs
   mkcert -cert-file ohdear-joomla.test.pem -key-file ohdear-joomla.test-key.pem \
     ohdear-joomla.test ohdear-joomla4.test ohdear-joomla5.test
   ```
2. Create the network Traefik shares with Joomla, `docker network create ohdear-joomla-shared`, and add it to Traefik's networks in ohdear.app's `compose.yml`. Add the Joomla hosts to the `php` container's `extra_hosts`, so Oh Dear can reach the health endpoint.
3. Copy `mkcert-rootCA.pem` into `certs/` here, so Joomla trusts `ohdear.app.test`.
4. Add the hosts to `/etc/hosts`: `127.0.0.1 ohdear-joomla.test ohdear-joomla4.test ohdear-joomla5.test`.

Then:

```bash
docker compose up -d     # Joomla 6 at https://ohdear-joomla.test
./dev/install.sh         # installs Joomla and the extension; run it again after every code change
```

`docker compose --profile older up -d` also starts Joomla 4 (`ohdear-joomla4.test`) and Joomla 5 (`ohdear-joomla5.test`), each with its own database and files. Log in at `/administrator` with `admin` / `admin-password-123`.

```bash
composer test          # Pest
composer lint-php80    # php -l on PHP 8.0, in Docker
composer lint          # Pint
```

The extension runs on PHP 8.0, but Pest needs PHP 8.2 or newer, so run the tests on a newer PHP. `lint-php80` is what proves the code still parses on 8.0. CI runs both on every pull request: the tests on PHP 8.2 to 8.4, and the lint on PHP 8.0.

## Releasing

1. Set the new version in `extension/ohdear.xml` and add it to `CHANGELOG.md`.
2. Tag the commit with that version, without a `v`: `git tag 1.0.1 && git push origin 1.0.1`.

The release workflow checks the tag matches the manifest, builds the zip, and attaches it to a GitHub release with `updates.xml`. Every installed copy reads that file from the latest release, through the update server in the manifest, and offers the update under System → Update → Extensions. A tag with a hyphen, such as `1.1.0-beta`, becomes a pre-release, which sites never see.

## License

GPL-2.0-or-later, like Joomla itself. The Joomla Extensions Directory lists only GPL extensions.
