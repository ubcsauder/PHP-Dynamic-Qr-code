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

### Upgrading an existing deployment

- Run the legacy schema upgrade, if needed, from the command line with
  `php src/upgrade/upgrade.php`. It is no longer available over HTTP.
- Back up the database and QR images. On an existing Compose database volume,
  changing the environment variables does **not** change existing MySQL
  passwords. Rotate the application and root credentials in MySQL and update
  the environment to match before restarting.
- Compose remounts the existing QR volume outside the web root. For non-Compose
  installations, move existing QR images out of `src/saved_qrcode` to the
  sibling `saved_qrcode` directory, or set `SAVED_QRCODE_DIRECTORY` to an
  existing absolute directory outside the web root. Give PHP read and write
  access. Do not copy the old `zip` directory; remove old public archives and
  any web-server aliases to the previous storage. Existing printed dynamic QR
  codes still use their original public scan URLs.
- Wi-Fi and 2FA QR codes now require `QRCODE_GENERATOR=internal-chillerlan.qrcode`.
  The external generator still sends other QR payloads to its provider.
  Rotate any Wi-Fi passwords or 2FA seeds previously submitted to it.

Run the security regression checks with `php tests/security.php`.

Docker installs the exact PHP 8.3-compatible QR dependency recorded in
`src/composer.lock`. For a local installation using the internal generator,
run `composer install --working-dir=src`.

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
