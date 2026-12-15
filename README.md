<p align="center"><img src="https://www.giandonatoinverso.it/qrcode/dist/img/DynamicQRCode_Original.png"></p>

**PHP Dynamic Qr code** is a script that allows the generation and saving of dynamic and static QR codes. It has a clean, responsive, and user-friendly design. It is based on [AdminLte](https://adminlte.io/), the "Best open source admin dashboard & control panel theme. Built on top of Bootstrap" and [Core PHP Admin Panel](https://github.com/chetans9/core-php-admin-panel), a simple Admin Panel written in core PHP that contains an implementation of general features you might need in your website admin panel like: record management (CRUD), secure authentication, pagination, filters.

[LIVE DEMO](https://qrcode.giandonatoinverso.dev/)

username: admin

password: admin

[DOCUMENTATION](https://giandonatoinverso.it/qrcode/documentation)

# Features

- **#1 Dynamic Qr code generator on GitHub with a database to store Qr codes**
- Create unlimited Qr codes
- Docker compose support
- Control panel with 2 access levels
- Multi-account 
- Dashboard with advanced statistics on Qr codes created and on scans
- Bulk download, bulk delete
- Dynamic Qr code
    - Create, modify, and delete Qr codes
    - You can download your Qr codes when you want
    - URL shortener with redirect
    - Enable or disable the link redirect
- Static Qr code
    - Text QR Code
    - Email QR Code
    - Phone QR Code
    - Sms QR Code
    - Whatsapp QR Code
    - Skype QR Code
    - Location QR Code
    - Vcard QR Code
    - Event/calendar QR Code
    - Bookmark QR Code
    - Wifi QR Code
    - Paypal QR Code
    - Bitcoin QR Code
- Customization of Qr codes
    - 6 formats for images
    - Foreground color
    - Background color
    - 4 levels of precision
    - 10 sizes
- Responsive bootstrap-based design
- Easy to understand and expand code
- Full OOP with classes and well-documented

## What is included

- PHP files
- .sql file with sample data
- JS files
- CSS files
- Docker compose file

## Setup with docker compose
1. Clone the repository. Set `QRCODE_DB_PASSWORD` and `QRCODE_DB_ROOT_PASSWORD`
   to different, strong values in your environment or a local `.env` file.
   The database is reachable by the app on the Compose network, not on a host port.
   Set `BASE_URL` to the URL that QR scanners will use.
2. Build and start the stack:
```bash
docker compose up -d --build
```
3. Open http://localhost. If the database was initialized with the sample
   `superadmin` account, change its default password before exposing the app.

## Updating an existing installation

Back up the database and QR files before updating. This release has security
and storage changes; read the applicable steps below before recreating the app
container.

### QR image storage migration (Compose or Docker)

QR images are now stored outside the application's web root. The app reads
images from `/var/www/saved_qrcode`; previous images were commonly stored in
`/var/www/html/saved_qrcode`. If a bind mount or Docker volume is still
attached to the old path, it hides the old files from the updated app. The
database records are not affected, so the listing can still show QR codes
while their images return 404.

For a Compose deployment, run the following from the directory containing the
Compose file. The example uses the `php-dynamic-qrcode` service and a Linux
host bind mount. Replace `/path/to/existing/qr-images` with the source path
already in your Compose file. If you use a named volume, keep the same volume
name and change only its destination after backing it up. Run the commands
in the same shell and stop if any backup or copy fails.

1. Set the host storage directory and make a backup directory:

   ```sh
   qr_dir=/path/to/existing/qr-images
   backup=$(mktemp -d "$HOME/qr-image-backup.XXXXXX")
   ```

2. Verify the old files are still in the bind mount:

   ```sh
   find "$qr_dir" -maxdepth 1 -type f -print | head
   ```

   If `find` shows no QR files, stop and locate the original storage or a
   backup. Otherwise, stop only the app so it cannot change files or records
   during backup. Keep the database running:

   ```sh
   container_id=$(docker compose ps --all --quiet php-dynamic-qrcode) &&
   test -n "$container_id" &&
   docker compose stop php-dynamic-qrcode &&
   cp -a -- "$qr_dir" "$backup/old-storage" &&
   docker compose exec -T php-dynamic-qrcode-db \
     sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root "$MYSQL_DATABASE"' \
     > "$backup/qrcode.sql" &&
   test -s "$backup/qrcode.sql"
   ```

3. If QR codes were created after the image update, back up those files too.
   They may currently be in the app container's writable layer, which will be
   discarded when the container is recreated:

   ```sh
   mkdir "$backup/new-storage" &&
   docker cp "$container_id:/var/www/saved_qrcode/." "$backup/new-storage/"
   ```

4. Change only the QR storage destination in the app service's Compose
   `volumes` entry. Keep the same host directory:

   ```yaml
   volumes:
     - /path/to/existing/qr-images:/var/www/saved_qrcode
   ```

5. If you backed up new files in step 3, merge them into the original
   storage without overwriting existing files. Then recreate only the app
   service:

   ```sh
   if [ -d "$backup/new-storage" ]; then
     find "$backup/new-storage" -maxdepth 1 -type f \
       -exec cp -n -t "$qr_dir" -- {} +
   fi &&
   docker compose up -d --no-deps --no-build php-dynamic-qrcode
   ```

   `cp -n` preserves existing files if names happen to match. Do not copy old
   `zip/` archives into active storage. Do not run `docker compose down -v`;
   that can delete Docker-managed data volumes. Leave the database container
   and its data directory unchanged.

6. Confirm an old and a newly created QR image both load in the app. Keep the
   backup until verified. For non-Compose installations, set
   `SAVED_QRCODE_DIRECTORY` to an existing absolute directory outside the web
   root and move the existing files there. Ensure the PHP process has
   read/write access. Remove old public ZIP archives and any web-server aliases
   that expose the old directory.

Existing printed dynamic QR codes continue using their original public scan
URLs; only access to the QR image files has changed.

### Other deployment updates

- **Database credentials:** the supplied Compose file requires separate
  `QRCODE_DB_PASSWORD` and `QRCODE_DB_ROOT_PASSWORD` values and does not
  publish a MySQL host port. Your own Compose overrides may differ. If you
  change credentials for a database that already has a persisted data
  directory, changing environment variables alone does not rotate MySQL
  passwords. Back up the database, rotate the credentials in MySQL, and keep
  both application and database settings in sync. Remove host port mappings
  such as `13306:3306` unless you specifically need remote database access;
  otherwise restrict access with your firewall.
- **Legacy schema upgrade:** if this installation still needs the old schema
  migration, run `php src/upgrade/upgrade.php` from the command line against a
  backup first. The script now refuses HTTP requests.
- **Sensitive QR payloads:** configure
  `QRCODE_GENERATOR=internal-chillerlan.qrcode` to create Wi-Fi and 2FA QR
  codes. The external QR service receives submitted payloads for other QR
  types. Rotate Wi-Fi passwords or 2FA seeds previously submitted to an
  external generator.

### Application security changes

- The session guard now rejects unauthenticated or invalid sessions and stops
  processing the request. QR record edits and deletes are restricted to their
  owner, with super-admin access retained.
- State-changing forms and bulk actions require a session CSRF token. Login
  sessions are regenerated after successful authentication, and logout uses
  POST. Bulk actions validate QR types, IDs, ownership, and selected files.
- QR filtering and sorting use validated columns and directions. QR image names
  are server-generated storage keys; uploaded display names cannot select
  filesystem paths. Image files are served through an authenticated endpoint
  rather than directly from a public directory.
- Static QR content is escaped when displayed. Existing presentation labels
  are retained, but stored content is not interpreted as arbitrary HTML.

Run the security regression checks with `php tests/security.php`.

Docker installs the exact PHP 8.3-compatible QR dependency recorded in
`src/composer.lock` (`chillerlan/php-qrcode` 6.0.1). The Docker build runs
`composer install --no-dev` from this lockfile; it no longer clones the QR
library's moving default branch or installs its development dependencies.
For a local installation using the internal generator, run
`composer install --working-dir=src`.

The AMD64 test image built from the Docker fix commit is
`pjavier/briskly:develop-acdd3b7`:

```sh
docker pull --platform linux/amd64 pjavier/briskly:develop-acdd3b7
```

Its registry digest is
`sha256:632078fa0abd3946295ec5b2ceb9800ba618a17bbe35f845ba6cc6b153a56aa9`.
This is a test image built from commit `acdd3b742869a8122feddd5bb77d514790f48441`
on the `fix/docker-qr-dependency` branch, based on the `develop` security
update. It is not a release tag, does not update `latest`, and is only built
for `linux/amd64`. The branch must be reviewed and merged before using this
change as a production release.

### Docker release tags

Use an annotated Git tag in `vMAJOR.MINOR.PATCH` format on the reviewed commit
after it reaches `master`. Use a major version bump for deployments that
require incompatible configuration or storage changes. Do not tag the review
branch.

Use the same version **without** the `v` for the Docker image tag. For example,
Git tag `v2.0.0` corresponds to `ghcr.io/ubcsauder/php-dynamic-qr-code:2.0.0`
if publishing to GitHub Container Registry. Build the image from the tagged
commit, and deploy using the explicit version tag or image digest, not
`latest`. Pushing a Git tag does not publish an image in this repository.
